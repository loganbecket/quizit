<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArcadeScoreRequest;
use App\Http\Requests\MatchGameRequest;
use App\Http\Requests\VocabularyRequest;
use App\Http\Requests\VocabularyWordRequest;
use App\Models\Course;
use App\Models\StarredTerm;
use App\Models\Unit;
use App\Models\VocabularyWord;
use App\Support\ArcadeGame;
use App\Support\DeckItem;
use App\Support\StudyDeck;
use App\Support\StudyPages;
use App\Support\TermKnowledge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VocabularyController extends Controller
{
    /** How many of the newest words the "Last 15" page shows. */
    public const RECENT_COUNT = 15;

    public function __construct(private StudyPages $pages) {}

    /**
     * Show a course's vocabulary list, where words are added, edited, and reviewed.
     */
    public function index(Request $request, Course $course): Response
    {
        Gate::authorize('view', $course);

        $words = $course->vocabularyWords()->withCount('studySets')->get();
        $items = $words->map(DeckItem::fromWord(...));
        $knowledge = TermKnowledge::forItems($request->user(), $items);
        $stars = StarredTerm::keysFor($request->user(), $items);

        return Inertia::render('courses/Vocabulary', [
            'course' => ['id' => $course->id, 'name' => $course->name],
            'units' => $course->units()->get()->map(fn (Unit $unit): array => ['id' => $unit->id, 'name' => $unit->name]),
            'words' => $words->map(fn (VocabularyWord $word): array => [
                'id' => $word->id,
                'term' => $word->term,
                'definition' => $word->definition,
                'date' => $word->date?->toDateString(),
                'memo' => $word->memo,
                'unit_id' => $word->unit_id,
                'sets_count' => (int) $word->study_sets_count,
                'level' => $knowledge['v'.$word->id]['level'],
                'starred' => isset($stars['v'.$word->id]),
            ]),
            'testCount' => $course->testAttempts()->count(),
            'lastScore' => StudyPages::formatAttempt($course->testAttempts()->first()),
        ]);
    }

    /**
     * Show the newest words in a course's vocabulary, with ways to study just those.
     */
    public function recent(Request $request, Course $course): Response
    {
        Gate::authorize('view', $course);

        $words = $course->vocabularyWords()->reorder()->latest()->latest('id')->limit(self::RECENT_COUNT)->get();
        $items = $words->map(DeckItem::fromWord(...));
        $knowledge = TermKnowledge::forItems($request->user(), $items);
        $stars = StarredTerm::keysFor($request->user(), $items);

        return Inertia::render('courses/RecentVocabulary', [
            'course' => ['id' => $course->id, 'name' => $course->name],
            'recentCount' => self::RECENT_COUNT,
            'words' => $words->map(fn (VocabularyWord $word): array => [
                'id' => $word->id,
                'term' => $word->term,
                'definition' => $word->definition,
                'date' => $word->date?->toDateString(),
                'memo' => $word->memo,
                'level' => $knowledge['v'.$word->id]['level'],
                'starred' => isset($stars['v'.$word->id]),
            ]),
        ]);
    }

    /**
     * Add one or more words to a course's vocabulary.
     */
    public function store(VocabularyRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $unitId = $request->validated('unit_id');
        $date = $request->validated('date');
        /** @var list<array{term: string, definition: string, memo?: string|null}> $validated */
        $validated = $request->validated('words');
        $words = collect($validated)->map(fn (array $word): array => [
            'term' => trim($word['term']),
            'definition' => trim($word['definition']),
            'memo' => filled($word['memo'] ?? null) ? trim((string) $word['memo']) : null,
            'date' => $date,
            'unit_id' => $unitId,
        ]);

        $course->vocabularyWords()->createMany($words->all());

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('Added :count word.|Added :count words.', $words->count(), ['count' => $words->count()])]);

        return back();
    }

    /**
     * Change a vocabulary word or the unit that it belongs to.
     */
    public function update(VocabularyWordRequest $request, VocabularyWord $vocabularyWord): RedirectResponse
    {
        Gate::authorize('update', $vocabularyWord->course);

        $vocabularyWord->update($request->validated());

        return back();
    }

    /**
     * Delete a vocabulary word. Sets that included it no longer do.
     */
    public function destroy(VocabularyWord $vocabularyWord): RedirectResponse
    {
        Gate::authorize('update', $vocabularyWord->course);

        $vocabularyWord->delete();

        return back();
    }

    /**
     * Show flashcards for a course's vocabulary.
     */
    public function flashcards(Course $course): Response|RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->flashcards(StudyDeck::forVocabulary($course));
    }

    /**
     * Show learn mode for a course's vocabulary.
     */
    public function learn(Course $course): Response|RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->learn(StudyDeck::forVocabulary($course));
    }

    /**
     * Show the timed matching game.
     */
    public function match(Course $course): Response|RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->match(StudyDeck::forVocabulary($course));
    }

    /**
     * Save a finished matching game.
     */
    public function storeMatch(MatchGameRequest $request, Course $course): JsonResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->storeMatch($request, StudyDeck::forVocabulary($course));
    }

    /**
     * Show the games page: match and the arcade games.
     */
    public function games(Course $course): Response|RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->games(StudyDeck::forVocabulary($course));
    }

    /**
     * Show an arcade game.
     */
    public function game(Course $course, ArcadeGame $game): Response|RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->game(StudyDeck::forVocabulary($course), $game);
    }

    /**
     * Save a finished arcade game.
     */
    public function storeGameScore(ArcadeScoreRequest $request, Course $course, ArcadeGame $game): JsonResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->storeGameScore($request, StudyDeck::forVocabulary($course), $game);
    }

    /**
     * Show a practice test on a course's vocabulary.
     */
    public function test(Course $course): Response|RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->test(StudyDeck::forVocabulary($course));
    }

    /**
     * Show the results of the practice tests on a course's vocabulary.
     */
    public function results(Course $course): Response
    {
        Gate::authorize('view', $course);

        return $this->pages->results(StudyDeck::forVocabulary($course));
    }
}
