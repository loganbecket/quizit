<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArcadeScoreRequest;
use App\Http\Requests\MatchGameRequest;
use App\Http\Requests\StudySetRequest;
use App\Models\Card;
use App\Models\Course;
use App\Models\StarredTerm;
use App\Models\StudySet;
use App\Models\Unit;
use App\Models\VocabularyWord;
use App\Support\ArcadeGame;
use App\Support\CourseProgress;
use App\Support\DeckItem;
use App\Support\StudyDeck;
use App\Support\StudyPages;
use App\Support\StudyProgress;
use App\Support\StudySetSummary;
use App\Support\TermKnowledge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudySetController extends Controller
{
    public function __construct(private StudyPages $pages) {}

    /**
     * Show the library: the user's courses, then the sets that are not in a course.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $courses = $user
            ->courses()
            ->with(['units', 'vocabularyWords', 'studySets.cards'])
            ->withCount(['units', 'studySets'])
            ->orderBy('name')
            ->get();
        $courseItems = $courses->mapWithKeys(fn (Course $course): array => [$course->id => CourseProgress::items($course)]);
        $knowledge = TermKnowledge::forItems($user, $courseItems->flatten(1));

        $courses = $courses
            ->map(fn (Course $course): array => [
                'id' => $course->id,
                'name' => $course->name,
                'description' => $course->description,
                'units_count' => $course->units_count,
                'sets_count' => $course->study_sets_count,
                'units' => $course->units->map(fn (Unit $unit): array => ['id' => $unit->id, 'name' => $unit->name])->values()->all(),
                'progress' => StudyProgress::counts($knowledge, array_keys($courseItems[$course->id])),
            ]);

        $studySets = StudySetSummary::many(StudySetSummary::query($user->studySets()->whereNull('course_id'))->get(), $user);

        return Inertia::render('sets/Index', [
            'courses' => $courses,
            'studySets' => $studySets,
            'studyHours' => StudyProgress::studyHours($user),
        ]);
    }

    /**
     * Show the form for creating a new study set. A course and unit in the query
     * string, such as from a course page, are chosen in advance.
     */
    public function create(Request $request): Response
    {
        $courses = $this->courseOptions($request);
        $course = $courses->firstWhere('id', $request->integer('course'));
        $unitId = $request->integer('unit');

        return Inertia::render('sets/Create', [
            'courses' => $courses,
            'courseId' => $course['id'] ?? null,
            'unitId' => $course !== null && collect($course['units'])->contains('id', $unitId) ? $unitId : null,
        ]);
    }

    /**
     * Store a newly created study set.
     */
    public function store(StudySetRequest $request): RedirectResponse
    {
        $studySet = DB::transaction(function () use ($request): StudySet {
            $studySet = $request->user()->studySets()->create($request->safe()->only(['title', 'description', 'course_id', 'unit_id']));
            $studySet->vocabularyWords()->sync($request->validated('vocabulary_word_ids') ?? []);
            $studySet->replaceCards($request->validated('cards'));

            return $studySet;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set created.')]);

        return to_route('sets.show', $studySet);
    }

    /**
     * Show a study set with its cards and recent test scores.
     */
    public function show(Request $request, StudySet $studySet): Response
    {
        Gate::authorize('view', $studySet);

        $items = [
            ...$studySet->cards->map(DeckItem::fromCard(...)),
            ...$studySet->vocabularyWords->map(DeckItem::fromWord(...)),
        ];
        $knowledge = TermKnowledge::forItems($request->user(), $items);
        $stars = StarredTerm::keysFor($request->user(), $items);

        return Inertia::render('sets/Show', [
            'studySet' => $this->formatStudySet($studySet),
            'cards' => collect($this->formatCards($studySet))->map(fn (array $card): array => [
                ...$card,
                'level' => $knowledge['c'.$card['id']]['level'],
                'starred' => isset($stars['c'.$card['id']]),
            ]),
            'vocabulary' => $studySet->vocabularyWords->map(fn (VocabularyWord $word): array => [
                'id' => $word->id,
                'term' => $word->term,
                'definition' => $word->definition,
                'level' => $knowledge['v'.$word->id]['level'],
                'starred' => isset($stars['v'.$word->id]),
            ]),
            'testCount' => $studySet->testAttempts()->count(),
            'lastScore' => StudyPages::formatAttempt($studySet->testAttempts()->first()),
        ]);
    }

    /**
     * Show the results dashboard for a study set.
     */
    public function results(StudySet $studySet): Response
    {
        Gate::authorize('view', $studySet);

        return $this->pages->results(StudyDeck::forSet($studySet));
    }

    /**
     * Show the form for editing a study set.
     */
    public function edit(Request $request, StudySet $studySet): Response
    {
        Gate::authorize('update', $studySet);

        return Inertia::render('sets/Edit', [
            'studySet' => $this->formatStudySet($studySet),
            'cards' => $this->formatCards($studySet),
            'vocabularyWordIds' => $studySet->vocabularyWords()->pluck('vocabulary_words.id'),
            'courses' => $this->courseOptions($request),
        ]);
    }

    /**
     * Update a study set and replace its cards.
     */
    public function update(StudySetRequest $request, StudySet $studySet): RedirectResponse
    {
        Gate::authorize('update', $studySet);

        DB::transaction(function () use ($request, $studySet): void {
            $studySet->update($request->safe()->only(['title', 'description', 'course_id', 'unit_id']));
            $studySet->vocabularyWords()->sync($request->validated('vocabulary_word_ids') ?? []);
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
     * Show the flashcards for a study set, with any vocabulary that it includes.
     */
    public function flashcards(StudySet $studySet): Response|RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->flashcards(StudyDeck::forSet($studySet));
    }

    /**
     * Show learn mode for a study set, with any vocabulary that it includes.
     */
    public function learn(StudySet $studySet): Response|RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->learn(StudyDeck::forSet($studySet));
    }

    /**
     * Show the timed matching game.
     */
    public function match(StudySet $studySet): Response|RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->match(StudyDeck::forSet($studySet));
    }

    /**
     * Save a finished matching game.
     */
    public function storeMatch(MatchGameRequest $request, StudySet $studySet): JsonResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->storeMatch($request, StudyDeck::forSet($studySet));
    }

    /**
     * Show the games page: match and the arcade games.
     */
    public function games(StudySet $studySet): Response|RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->games(StudyDeck::forSet($studySet));
    }

    /**
     * Show an arcade game.
     */
    public function game(StudySet $studySet, ArcadeGame $game): Response|RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->game(StudyDeck::forSet($studySet), $game);
    }

    /**
     * Save a finished arcade game.
     */
    public function storeGameScore(ArcadeScoreRequest $request, StudySet $studySet, ArcadeGame $game): JsonResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->storeGameScore($request, StudyDeck::forSet($studySet), $game);
    }

    /**
     * Show a practice test for a study set, with any vocabulary that it includes.
     */
    public function test(StudySet $studySet): Response|RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->test(StudyDeck::forSet($studySet));
    }

    /**
     * Format a study set for the frontend, with the course and unit that it belongs to.
     *
     * @return array{id: int, title: string, description: string|null, course: array{id: int, name: string}|null, unit: array{id: int, name: string}|null}
     */
    private function formatStudySet(StudySet $studySet): array
    {
        $studySet->loadMissing(['course', 'unit']);

        return [
            'id' => $studySet->id,
            'title' => $studySet->title,
            'description' => $studySet->description,
            'course' => $studySet->course === null ? null : ['id' => $studySet->course->id, 'name' => $studySet->course->name],
            'unit' => $studySet->unit === null ? null : ['id' => $studySet->unit->id, 'name' => $studySet->unit->name],
        ];
    }

    /**
     * List the user's courses and their units for the course and unit menus.
     *
     * @return Collection<int, array{id: int, name: string, units: array<int, array{id: int, name: string}>, vocabulary: array<int, array{id: int, term: string, definition: string, unit_id: int|null}>}>
     */
    private function courseOptions(Request $request): Collection
    {
        return $request->user()
            ->courses()
            ->with(['units', 'vocabularyWords'])
            ->orderBy('name')
            ->get()
            ->map(fn (Course $course): array => [
                'id' => $course->id,
                'name' => $course->name,
                'units' => $course->units->map(fn (Unit $unit): array => ['id' => $unit->id, 'name' => $unit->name])->values()->all(),
                'vocabulary' => $course->vocabularyWords->map(fn (VocabularyWord $word): array => [
                    'id' => $word->id,
                    'term' => $word->term,
                    'definition' => $word->definition,
                    'unit_id' => $word->unit_id,
                ])->values()->all(),
            ]);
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
}
