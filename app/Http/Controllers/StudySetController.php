<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudySetRequest;
use App\Models\Card;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\TestAttemptAnswer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudySetController extends Controller
{
    /**
     * Show the user's study sets.
     */
    public function index(Request $request): Response
    {
        $studySets = $request->user()
            ->studySets()
            ->withCount('cards')
            ->with(['testAttempts' => fn ($query) => $query->limit(1)])
            ->latest('updated_at')
            ->get()
            ->map(fn (StudySet $studySet): array => [
                'id' => $studySet->id,
                'title' => $studySet->title,
                'description' => $studySet->description,
                'cards_count' => $studySet->cards_count,
                'last_score' => $this->formatAttempt($studySet->testAttempts->first()),
            ]);

        return Inertia::render('sets/Index', [
            'studySets' => $studySets,
        ]);
    }

    /**
     * Show the form for creating a new study set.
     */
    public function create(): Response
    {
        return Inertia::render('sets/Create');
    }

    /**
     * Store a newly created study set.
     */
    public function store(StudySetRequest $request): RedirectResponse
    {
        $studySet = DB::transaction(function () use ($request): StudySet {
            $studySet = $request->user()->studySets()->create($request->safe()->only(['title', 'description']));
            $studySet->replaceCards($request->validated('cards'));

            return $studySet;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set created.')]);

        return to_route('sets.show', $studySet);
    }

    /**
     * Show a study set with its cards and recent test scores.
     */
    public function show(StudySet $studySet): Response
    {
        Gate::authorize('view', $studySet);

        return Inertia::render('sets/Show', [
            'studySet' => $this->formatStudySet($studySet),
            'cards' => $this->formatCards($studySet),
            'testCount' => $studySet->testAttempts()->count(),
            'lastScore' => $this->formatAttempt($studySet->testAttempts()->first()),
        ]);
    }

    /**
     * Show the results dashboard for a study set: scores over time, accuracy by
     * question type, and the cards that are missed most.
     */
    public function results(StudySet $studySet): Response
    {
        Gate::authorize('view', $studySet);

        $attempts = $studySet->testAttempts()->with('answers')->get()->reverse()->values();
        $answers = $attempts->flatMap(fn (TestAttempt $attempt) => $attempt->answers);
        $percents = $attempts->map(fn (TestAttempt $attempt): int => $this->percent($attempt->correct_count, $attempt->question_count));

        $byKind = collect(TestAttemptAnswer::KINDS)
            ->map(fn (string $kind): array => [
                'kind' => $kind,
                'correct' => $answers->where('question_kind', $kind)->where('correct', true)->count(),
                'total' => $answers->where('question_kind', $kind)->count(),
            ])
            ->filter(fn (array $row): bool => $row['total'] > 0)
            ->values();

        // Group by term, not card, because editing a set replaces its cards.
        $cardsToReview = $answers
            ->groupBy(fn (TestAttemptAnswer $answer): string => mb_strtolower(trim($answer->term)))
            ->map(function ($termAnswers): array {
                $latest = $termAnswers->last();

                return [
                    'term' => $latest->term,
                    'definition' => $latest->definition,
                    'asked' => $termAnswers->count(),
                    'missed' => $termAnswers->where('correct', false)->count(),
                    'last_correct' => $latest->correct,
                ];
            })
            ->filter(fn (array $row): bool => $row['missed'] > 0)
            ->sortBy([
                fn (array $a, array $b): int => $b['missed'] / $b['asked'] <=> $a['missed'] / $a['asked'],
                fn (array $a, array $b): int => $b['missed'] <=> $a['missed'],
            ])
            ->take(10)
            ->values();

        return Inertia::render('sets/Results', [
            'studySet' => $this->formatStudySet($studySet),
            'attempts' => $attempts->map(fn (TestAttempt $attempt): array => [
                ...$this->formatAttempt($attempt),
                'kinds' => $attempt->answers->pluck('question_kind')->unique()->values(),
            ]),
            'stats' => [
                'tests_taken' => $attempts->count(),
                'latest' => $percents->last(),
                'best' => $percents->max(),
                'average' => $percents->isEmpty() ? null : (int) round($percents->avg()),
            ],
            'byKind' => $byKind,
            'cardsToReview' => $cardsToReview,
        ]);
    }

    /**
     * Show the form for editing a study set.
     */
    public function edit(StudySet $studySet): Response
    {
        Gate::authorize('update', $studySet);

        return Inertia::render('sets/Edit', [
            'studySet' => $this->formatStudySet($studySet),
            'cards' => $this->formatCards($studySet),
        ]);
    }

    /**
     * Update a study set and replace its cards.
     */
    public function update(StudySetRequest $request, StudySet $studySet): RedirectResponse
    {
        Gate::authorize('update', $studySet);

        DB::transaction(function () use ($request, $studySet): void {
            $studySet->update($request->safe()->only(['title', 'description']));
            $studySet->replaceCards($request->validated('cards'));
            $studySet->touch();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set saved.')]);

        return to_route('sets.show', $studySet);
    }

    /**
     * Delete a study set.
     */
    public function destroy(StudySet $studySet): RedirectResponse
    {
        Gate::authorize('delete', $studySet);

        $studySet->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set deleted.')]);

        return to_route('dashboard');
    }

    /**
     * Show the flashcards for a study set.
     */
    public function flashcards(StudySet $studySet): Response
    {
        Gate::authorize('view', $studySet);

        return Inertia::render('sets/Flashcards', [
            'studySet' => $this->formatStudySet($studySet),
            'cards' => $this->formatCards($studySet),
        ]);
    }

    /**
     * Show a multiple-choice test for a study set.
     */
    public function test(StudySet $studySet): Response
    {
        Gate::authorize('view', $studySet);

        return Inertia::render('sets/Test', [
            'studySet' => $this->formatStudySet($studySet),
            'cards' => $this->formatCards($studySet),
        ]);
    }

    /**
     * Format a study set for the frontend.
     *
     * @return array{id: int, title: string, description: string|null}
     */
    private function formatStudySet(StudySet $studySet): array
    {
        return [
            'id' => $studySet->id,
            'title' => $studySet->title,
            'description' => $studySet->description,
        ];
    }

    /**
     * Format a study set's cards for the frontend.
     *
     * @return array<int, array{id: int, term: string, definition: string}>
     */
    private function formatCards(StudySet $studySet): array
    {
        return $studySet->cards
            ->map(fn (Card $card): array => [
                'id' => $card->id,
                'term' => $card->term,
                'definition' => $card->definition,
            ])
            ->all();
    }

    /**
     * Turn a score into a whole percentage.
     */
    private function percent(int $correct, int $total): int
    {
        return $total === 0 ? 0 : (int) round($correct / $total * 100);
    }

    /**
     * Format a test attempt for the frontend.
     *
     * @return array{id: int, correct_count: int, question_count: int, taken_at: string|null}|null
     */
    private function formatAttempt(?TestAttempt $testAttempt): ?array
    {
        if ($testAttempt === null) {
            return null;
        }

        return [
            'id' => $testAttempt->id,
            'correct_count' => $testAttempt->correct_count,
            'question_count' => $testAttempt->question_count,
            'taken_at' => $testAttempt->created_at?->toIso8601String(),
        ];
    }
}
