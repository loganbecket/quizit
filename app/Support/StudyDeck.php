<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StarredTerm;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/**
 * Something that you can study and test yourself on: a set, a course's vocabulary, or a
 * saved course test. It knows its terms, where its test history goes, and the pages
 * that belong to it.
 */
final class StudyDeck
{
    /**
     * @param  Collection<string, DeckItem>  $items
     * @param  list<array{title: string, href: string}>  $breadcrumbs
     * @param  array{home: string, flashcards: string, learn: string, match: string, matchGames: string, games: string, test: string, results: string, attempts: string, grade: string}  $urls
     */
    private function __construct(
        public readonly StudySet|Course|CourseTest $testable,
        public readonly string $kind,
        public readonly string $title,
        public readonly Collection $items,
        public readonly array $breadcrumbs,
        public readonly array $urls,
    ) {}

    /**
     * The deck that a test attempt was taken on.
     */
    public static function forTestable(StudySet|Course|CourseTest $testable): self
    {
        return match (true) {
            $testable instanceof StudySet => self::forSet($testable),
            $testable instanceof Course => self::forVocabulary($testable),
            $testable instanceof CourseTest => self::forCourseTest($testable),
        };
    }

    public static function forSet(StudySet $studySet): self
    {
        $studySet->loadMissing(['course', 'cards', 'vocabularyWords']);

        $breadcrumbs = [self::libraryCrumb()];

        if ($studySet->course !== null) {
            $breadcrumbs[] = ['title' => $studySet->course->name, 'href' => route('courses.show', $studySet->course, false)];
        }

        $breadcrumbs[] = ['title' => $studySet->title, 'href' => route('sets.show', $studySet, false)];

        return new self(
            $studySet,
            'set',
            $studySet->title,
            self::keyed([...$studySet->cards->map(DeckItem::fromCard(...)), ...$studySet->vocabularyWords->map(DeckItem::fromWord(...))]),
            $breadcrumbs,
            [
                'home' => route('sets.show', $studySet, false),
                'flashcards' => route('sets.flashcards', $studySet, false),
                'learn' => route('sets.learn', $studySet, false),
                'match' => route('sets.match', $studySet, false),
                'matchGames' => route('sets.match-games.store', $studySet, false),
                'games' => route('sets.games', $studySet, false),
                'test' => route('sets.test', $studySet, false),
                'results' => route('sets.results', $studySet, false),
                'attempts' => route('sets.test-attempts.store', $studySet, false),
                'grade' => route('sets.written-answers.grade', $studySet, false),
            ],
        );
    }

    public static function forVocabulary(Course $course): self
    {
        return new self(
            $course,
            'vocabulary',
            __(':course vocabulary', ['course' => $course->name]),
            self::keyed($course->vocabularyWords()->get()->map(DeckItem::fromWord(...))->all()),
            [
                self::libraryCrumb(),
                ['title' => $course->name, 'href' => route('courses.show', $course, false)],
                ['title' => __('Vocabulary'), 'href' => route('vocabulary.index', $course, false)],
            ],
            [
                'home' => route('vocabulary.index', $course, false),
                'flashcards' => route('vocabulary.flashcards', $course, false),
                'learn' => route('vocabulary.learn', $course, false),
                'match' => route('vocabulary.match', $course, false),
                'matchGames' => route('vocabulary.match-games.store', $course, false),
                'games' => route('vocabulary.games', $course, false),
                'test' => route('vocabulary.test', $course, false),
                'results' => route('vocabulary.results', $course, false),
                'attempts' => route('vocabulary.test-attempts.store', $course, false),
                'grade' => route('vocabulary.written-answers.grade', $course, false),
            ],
        );
    }

    public static function forCourseTest(CourseTest $courseTest): self
    {
        $course = $courseTest->course;

        return new self(
            $courseTest,
            'course_test',
            $courseTest->name,
            self::keyed(self::resolveSelection($course, $courseTest->normalizedSelection())),
            [
                self::libraryCrumb(),
                ['title' => $course->name, 'href' => route('courses.show', $course, false)],
                ['title' => $courseTest->name, 'href' => route('course-tests.show', $courseTest, false)],
            ],
            [
                'home' => route('course-tests.show', $courseTest, false),
                'flashcards' => route('course-tests.flashcards', $courseTest, false),
                'learn' => route('course-tests.learn', $courseTest, false),
                'match' => route('course-tests.match', $courseTest, false),
                'matchGames' => route('course-tests.match-games.store', $courseTest, false),
                'games' => route('course-tests.games', $courseTest, false),
                'test' => route('course-tests.test', $courseTest, false),
                'results' => route('course-tests.show', $courseTest, false),
                'attempts' => route('course-tests.test-attempts.store', $courseTest, false),
                'grade' => route('course-tests.written-answers.grade', $courseTest, false),
            ],
        );
    }

    /**
     * Find the terms that a course test's selection covers. Whole units and "everything"
     * are read now, so they include content that was added after the test was saved.
     *
     * @param  array{all: bool, units: list<int>, sets: list<int>, vocabulary_units: list<int>, vocabulary_without_unit: bool, memos: list<string>, words: list<int>}  $selection
     * @return list<DeckItem>
     */
    public static function resolveSelection(Course $course, array $selection): array
    {
        $sets = $course->studySets()
            ->with(['cards', 'vocabularyWords'])
            ->unless($selection['all'], fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereIn('unit_id', $selection['units'])
                ->orWhereIn('id', $selection['sets'])))
            ->orderBy('id')
            ->get();

        $words = $course->vocabularyWords()
            ->unless($selection['all'], fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereIn('unit_id', [...$selection['units'], ...$selection['vocabulary_units']])
                ->when($selection['vocabulary_without_unit'], fn (Builder $query) => $query->orWhereNull('unit_id'))
                ->orWhereIn('memo', $selection['memos'])
                ->orWhereIn('id', $selection['words'])))
            ->get();

        $items = [];

        foreach ($sets as $studySet) {
            array_push($items, ...$studySet->cards->map(DeckItem::fromCard(...)), ...$studySet->vocabularyWords->map(DeckItem::fromWord(...)));
        }

        array_push($items, ...$words->map(DeckItem::fromWord(...)));

        return $items;
    }

    /**
     * Get where the deck's test history is stored.
     *
     * @return MorphMany<TestAttempt, StudySet>|MorphMany<TestAttempt, Course>|MorphMany<TestAttempt, CourseTest>
     */
    public function testAttempts(): MorphMany
    {
        return $this->testable->testAttempts();
    }

    /**
     * Get the address of an arcade game on this deck, and where its scores go.
     *
     * @return array{play: string, scores: string}
     */
    public function gameUrls(ArcadeGame $game): array
    {
        $prefix = match (true) {
            $this->testable instanceof StudySet => 'sets',
            $this->testable instanceof Course => 'vocabulary',
            $this->testable instanceof CourseTest => 'course-tests',
        };

        return [
            'play' => route($prefix.'.games.show', [$this->testable, $game->value], false),
            'scores' => route($prefix.'.game-scores.store', [$this->testable, $game->value], false),
        ];
    }

    public function find(string $key): ?DeckItem
    {
        return $this->items->get($key);
    }

    /**
     * Describe the deck for the frontend.
     *
     * @return array{kind: string, title: string, breadcrumbs: list<array{title: string, href: string}>, urls: array<string, string>}
     */
    public function info(): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'breadcrumbs' => $this->breadcrumbs,
            'urls' => $this->urls,
        ];
    }

    /**
     * Get the deck's terms for the frontend, each with how well the student knows it and
     * whether they starred it.
     *
     * @return list<array{id: string, term: string, definition: string, knowledge: array{score: float, level: string}, starred: bool}>
     */
    public function cards(User $user): array
    {
        $knowledge = TermKnowledge::forItems($user, $this->items);
        $stars = StarredTerm::keysFor($user, $this->items);

        return array_values($this->items->map(fn (DeckItem $item): array => [
            ...$item->toArray(),
            'knowledge' => [
                'score' => $knowledge[$item->key]['score'],
                'level' => $knowledge[$item->key]['level'],
            ],
            'starred' => isset($stars[$item->key]),
        ])->all());
    }

    /**
     * Key the items and drop repeats, such as a word that a set includes and that the
     * test also selects on its own.
     *
     * @param  iterable<DeckItem>  $items
     * @return Collection<string, DeckItem>
     */
    private static function keyed(iterable $items): Collection
    {
        return collect($items)->keyBy(fn (DeckItem $item): string => $item->key);
    }

    /**
     * @return array{title: string, href: string}
     */
    private static function libraryCrumb(): array
    {
        return ['title' => __('Library'), 'href' => route('dashboard', absolute: false)];
    }
}
