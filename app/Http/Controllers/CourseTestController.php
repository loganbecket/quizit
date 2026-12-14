<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArcadeScoreRequest;
use App\Http\Requests\CourseTestRequest;
use App\Http\Requests\CourseTestStartRequest;
use App\Http\Requests\MatchGameRequest;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StudySet;
use App\Models\Unit;
use App\Models\VocabularyWord;
use App\Support\ArcadeGame;
use App\Support\StudyDeck;
use App\Support\StudyPages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CourseTestController extends Controller
{
    public function __construct(private StudyPages $pages) {}

    /**
     * Show the test builder. A unit in the query string, such as from a unit's
     * "Create test" button, is chosen in advance.
     */
    public function create(Request $request, Course $course): Response
    {
        Gate::authorize('update', $course);

        $unit = $course->units()->find($request->integer('unit'));

        return Inertia::render('courses/TestBuilder', [
            ...self::pickerData($course),
            'courseTest' => null,
            'initial' => [
                'name' => $unit === null ? '' : __(':unit test', ['unit' => $unit->name]),
                'selection' => [
                    'all' => false,
                    'units' => $unit === null ? [] : [$unit->id],
                    'sets' => [],
                    'vocabulary_units' => [],
                    'vocabulary_without_unit' => false,
                    'memos' => [],
                    'words' => [],
                ],
            ],
        ]);
    }

    /**
     * Save a new course test.
     */
    public function store(CourseTestRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $courseTest = $course->tests()->create([
            'name' => $request->validated('name'),
            'selection' => $request->selection(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test saved.')]);

        return to_route('course-tests.show', $courseTest);
    }

    /**
     * Show a course test: what it includes, and the results of each time it was taken.
     */
    public function show(CourseTest $courseTest): Response
    {
        Gate::authorize('view', $courseTest->course);

        $deck = StudyDeck::forCourseTest($courseTest);

        return Inertia::render('courseTests/Show', [
            'deck' => $deck->info(),
            'courseTest' => [
                'id' => $courseTest->id,
                'name' => $courseTest->name,
                'course_id' => $courseTest->course_id,
                'summary' => self::describe($courseTest),
                'term_count' => $deck->items->count(),
            ],
            ...$this->pages->resultsData($deck),
        ]);
    }

    /**
     * Show the test builder for an existing test.
     */
    public function edit(CourseTest $courseTest): Response
    {
        Gate::authorize('update', $courseTest->course);

        return Inertia::render('courses/TestBuilder', [
            ...self::pickerData($courseTest->course),
            'courseTest' => ['id' => $courseTest->id],
            'initial' => [
                'name' => $courseTest->name,
                'selection' => $courseTest->normalizedSelection(),
            ],
        ]);
    }

    /**
     * Save changes to a course test. Its past results stay.
     */
    public function update(CourseTestRequest $request, CourseTest $courseTest): RedirectResponse
    {
        Gate::authorize('update', $courseTest->course);

        $courseTest->update([
            'name' => $request->validated('name'),
            'selection' => $request->selection(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test saved.')]);

        return to_route('course-tests.show', $courseTest);
    }

    /**
     * Start a test on what the student picked in the course page's test window. A test with
     * the same picks is reused, so its scores add up in one place. Otherwise it is saved,
     * named after what it covers.
     */
    public function start(CourseTestStartRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $selection = $request->selection();
        $sorted = function (array $selection): array {
            foreach (['units', 'sets', 'vocabulary_units', 'memos', 'words'] as $key) {
                sort($selection[$key]);
            }

            return $selection;
        };

        $courseTest = $course->tests()->get()
            ->first(fn (CourseTest $courseTest): bool => $sorted($courseTest->normalizedSelection()) === $sorted($selection))
            ?? $course->tests()->create([
                'name' => self::nameFor($course, $selection),
                'selection' => $selection,
            ]);

        return to_route('course-tests.test', $courseTest);
    }

    /**
     * Delete a course test and its results. The content that it drew from stays.
     */
    public function destroy(CourseTest $courseTest): RedirectResponse
    {
        Gate::authorize('update', $courseTest->course);

        $course = $courseTest->course;
        $courseTest->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test deleted.')]);

        return to_route('courses.show', $course);
    }

    /**
     * Show flashcards for everything in a course test.
     */
    public function flashcards(CourseTest $courseTest): Response|RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->flashcards(StudyDeck::forCourseTest($courseTest));
    }

    /**
     * Show learn mode for everything in a course test.
     */
    public function learn(CourseTest $courseTest): Response|RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->learn(StudyDeck::forCourseTest($courseTest));
    }

    /**
     * Show the timed matching game.
     */
    public function match(CourseTest $courseTest): Response|RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->match(StudyDeck::forCourseTest($courseTest));
    }

    /**
     * Save a finished matching game.
     */
    public function storeMatch(MatchGameRequest $request, CourseTest $courseTest): JsonResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->storeMatch($request, StudyDeck::forCourseTest($courseTest));
    }

    /**
     * Show the games page: match and the arcade games.
     */
    public function games(CourseTest $courseTest): Response|RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->games(StudyDeck::forCourseTest($courseTest));
    }

    /**
     * Show an arcade game.
     */
    public function game(CourseTest $courseTest, ArcadeGame $game): Response|RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->game(StudyDeck::forCourseTest($courseTest), $game);
    }

    /**
     * Save a finished arcade game.
     */
    public function storeGameScore(ArcadeScoreRequest $request, CourseTest $courseTest, ArcadeGame $game): JsonResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->storeGameScore($request, StudyDeck::forCourseTest($courseTest), $game);
    }

    /**
     * Take a course test.
     */
    public function test(CourseTest $courseTest): Response|RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->test(StudyDeck::forCourseTest($courseTest));
    }

    /**
     * Describe what a course test includes, in short phrases such as "Unit 2" or "Gods".
     *
     * @return list<string>
     */
    public static function describe(CourseTest $courseTest): array
    {
        return self::describeSelection($courseTest->course, $courseTest->normalizedSelection());
    }

    /**
     * Name a test after what it covers, such as "Vocab sheet 1, Vocab sheet 2, and 3 more".
     *
     * @param  array{all: bool, units: list<int>, sets: list<int>, vocabulary_units: list<int>, vocabulary_without_unit: bool, memos: list<string>, words: list<int>}  $selection
     */
    public static function nameFor(Course $course, array $selection): string
    {
        if ($selection['all']) {
            return __('Everything in :course', ['course' => $course->name]);
        }

        $parts = self::describeSelection($course, $selection);

        if (count($parts) > 3) {
            $parts = [...array_slice($parts, 0, 2), __(':count more', ['count' => count($parts) - 2])];
        }

        $name = count($parts) > 1
            ? implode(', ', array_slice($parts, 0, -1)).(count($parts) > 2 ? ',' : '').' '.__('and').' '.end($parts)
            : ($parts[0] ?? __('Practice test'));

        return Str::limit($name, 250);
    }

    /**
     * Describe what a selection includes, in short phrases such as "Unit 2" or "Gods".
     *
     * @param  array{all: bool, units: list<int>, sets: list<int>, vocabulary_units: list<int>, vocabulary_without_unit: bool, memos: list<string>, words: list<int>}  $selection
     * @return list<string>
     */
    public static function describeSelection(Course $course, array $selection): array
    {
        if ($selection['all']) {
            return [__('Everything in the course')];
        }

        $units = $course->units()->get()->keyBy('id');
        $parts = [];

        foreach ($selection['units'] as $unitId) {
            if ($units->has($unitId)) {
                $parts[] = __('All of :unit', ['unit' => $units[$unitId]->name]);
            }
        }

        $sets = $course->studySets()->whereIn('id', $selection['sets'])->orderBy('title')->pluck('title');
        array_push($parts, ...$sets);

        foreach ($selection['vocabulary_units'] as $unitId) {
            if ($units->has($unitId) && ! in_array($unitId, $selection['units'], true)) {
                $parts[] = __(':unit vocabulary', ['unit' => $units[$unitId]->name]);
            }
        }

        if ($selection['vocabulary_without_unit']) {
            $parts[] = __('Vocabulary without a unit');
        }

        $memos = $selection['memos'];
        natsort($memos);
        array_push($parts, ...array_values($memos));

        $words = $course->vocabularyWords()->whereIn('id', $selection['words'])->count();

        if ($words > 0) {
            $parts[] = trans_choice(':count chosen word|:count chosen words', $words, ['count' => $words]);
        }

        return $parts;
    }

    /**
     * Describe a course's content for picking what a test covers: units with their sets, and
     * the vocabulary words with their units and memos.
     *
     * @return array<string, mixed>
     */
    public static function pickerData(Course $course): array
    {
        $sets = $course->studySets()
            ->withCount('cards')
            ->with('vocabularyWords:vocabulary_words.id')
            ->orderBy('title')
            ->get();

        $formatSet = fn (StudySet $studySet): array => [
            'id' => $studySet->id,
            'title' => $studySet->title,
            'cards_count' => (int) $studySet->cards_count,
            'vocabulary_ids' => $studySet->vocabularyWords->pluck('id')->values()->all(),
        ];

        return [
            'course' => ['id' => $course->id, 'name' => $course->name],
            'units' => $course->units()->get()->map(fn (Unit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->name,
                'sets' => $sets->where('unit_id', $unit->id)->values()->map($formatSet),
            ]),
            'setsWithoutUnit' => $sets->whereNull('unit_id')->values()->map($formatSet),
            'words' => $course->vocabularyWords()->get(['id', 'unit_id', 'memo'])->map(fn (VocabularyWord $word): array => [
                'id' => $word->id,
                'unit_id' => $word->unit_id,
                'memo' => $word->memo,
            ]),
        ];
    }
}
