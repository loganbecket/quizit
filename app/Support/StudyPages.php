<?php

namespace App\Support;

use App\Ai\Agents\WrittenAnswerGrader;
use App\Http\Requests\ArcadeScoreRequest;
use App\Http\Requests\GradeWrittenAnswersRequest;
use App\Http\Requests\MatchGameRequest;
use App\Http\Requests\TestAttemptRequest;
use App\Models\ArcadeScore;
use App\Models\MatchGame;
use App\Models\StarredTerm;
use App\Models\StudyEvent;
use App\Models\TestAttempt;
use App\Models\TestAttemptAnswer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;
use UnexpectedValueException;

/**
 * The study pages and actions that every deck shares: flashcards, the practice test,
 * grading typed answers, recording a finished test, the games, and the results dashboard.
 */
class StudyPages
{
    public function flashcards(StudyDeck $deck): Response|RedirectResponse
    {
        if ($deck->items->isEmpty()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('There is nothing to study here yet.')]);

            return redirect($deck->urls['home']);
        }

        return Inertia::render('study/Flashcards', [
            'deck' => $deck->info(),
            'cards' => $deck->cards(request()->user()),
            'focus' => $this->focus($deck),
        ]);
    }

    /**
     * Show learn mode: short rounds of questions on the terms that the student knows
     * least, until each one is answered right by choice and then by typing.
     */
    public function learn(StudyDeck $deck): Response|RedirectResponse
    {
        if ($deck->items->count() < 2) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Add at least two terms before using learn mode.')]);

            return redirect($deck->urls['home']);
        }

        return Inertia::render('study/Learn', [
            'deck' => $deck->info(),
            'cards' => $deck->cards(request()->user()),
            'focus' => $this->focus($deck),
        ]);
    }

    /**
     * Show the timed matching game, with the student's best time on this deck.
     */
    public function match(StudyDeck $deck): Response|RedirectResponse
    {
        if ($deck->items->count() < 2) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Add at least two terms before playing match.')]);

            return redirect($deck->urls['home']);
        }

        $focus = $this->focus($deck);

        // A game on some of the deck's terms, such as the newest words, keeps no best time,
        // so that it never competes with games on the whole deck.
        return Inertia::render('study/Match', [
            'deck' => $deck->info(),
            'cards' => $deck->cards(request()->user()),
            'focus' => $focus,
            'pairCount' => $focus->count() >= 2 ? min(MatchGame::MAX_PAIRS, $focus->count()) : MatchGame::pairCountFor($deck),
            'bestMilliseconds' => $focus->count() >= 2 ? null : MatchGame::bestFor(request()->user(), $deck),
            'penaltyMilliseconds' => MatchGame::PENALTY_MILLISECONDS,
        ]);
    }

    /**
     * Save a finished matching game and say whether it beat the student's best time.
     */
    public function storeMatch(MatchGameRequest $request, StudyDeck $deck): JsonResponse
    {
        // A board can be smaller than usual when cards in the deck share a term or definition.
        $pairCount = $request->integer('pair_count');
        abort_if($pairCount > MatchGame::pairCountFor($deck), 422, 'The game does not fit this deck.');

        $previousBest = MatchGame::bestFor($request->user(), $deck, $pairCount);
        $milliseconds = $request->integer('milliseconds');

        MatchGame::create([
            'user_id' => $request->user()->id,
            'matchable_type' => $deck->testable->getMorphClass(),
            'matchable_id' => $deck->testable->getKey(),
            'pair_count' => $pairCount,
            'milliseconds' => $milliseconds,
            'mistakes' => $request->integer('mistakes'),
        ]);

        return response()->json([
            'best_milliseconds' => min($milliseconds, $previousBest ?? $milliseconds),
            'is_new_best' => $previousBest === null || $milliseconds < $previousBest,
            'previous_best_milliseconds' => $previousBest,
        ]);
    }

    /**
     * Show the games page: match and the arcade games, each with the student's best on
     * this deck. `?items=c1,v2` carries on into each game, and such games keep no best.
     */
    public function games(StudyDeck $deck): Response|RedirectResponse
    {
        if ($deck->items->count() < 2) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Add at least two terms before playing games.')]);

            return redirect($deck->urls['home']);
        }

        $user = request()->user();
        $focus = $this->focus($deck);
        $focused = $focus->count() >= 2;
        $query = $focused ? '?items='.$focus->implode(',') : '';

        $games = [[
            'key' => 'match',
            'title' => __('Match'),
            'description' => __('Pair terms with definitions against the clock.'),
            'href' => $deck->urls['match'].$query,
            'best' => $focused ? null : MatchGame::bestFor($user, $deck),
            'bestKind' => 'time',
        ]];

        foreach (ArcadeGame::cases() as $game) {
            $games[] = [
                'key' => $game->value,
                'title' => $game->title(),
                'description' => $game->description(),
                'href' => $deck->gameUrls($game)['play'].$query,
                'best' => $focused ? null : ArcadeScore::bestFor($user, $deck, $game),
                'bestKind' => 'points',
            ];
        }

        return Inertia::render('study/Games', [
            'deck' => $deck->info(),
            'games' => $games,
            'focusCount' => $focused ? $focus->count() : null,
        ]);
    }

    /**
     * Show an arcade game, with the student's high score on this deck. A game on some of
     * the deck's terms keeps no high score, the same as match.
     */
    public function game(StudyDeck $deck, ArcadeGame $game): Response|RedirectResponse
    {
        if ($deck->items->count() < 2) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Add at least two terms before playing games.')]);

            return redirect($deck->urls['home']);
        }

        $focus = $this->focus($deck);
        $focused = $focus->count() >= 2;
        $urls = $deck->gameUrls($game);

        return Inertia::render($game->page(), [
            'deck' => $deck->info(),
            'cards' => $deck->cards(request()->user()),
            'focus' => $focused ? $focus : [],
            'game' => [
                'key' => $game->value,
                'title' => $game->title(),
                'href' => $urls['play'],
                'scoresUrl' => $urls['scores'],
            ],
            'best' => $focused ? null : ArcadeScore::bestFor(request()->user(), $deck, $game),
        ]);
    }

    /**
     * Save a finished arcade game and say whether it beat the student's high score.
     */
    public function storeGameScore(ArcadeScoreRequest $request, StudyDeck $deck, ArcadeGame $game): JsonResponse
    {
        $previousBest = ArcadeScore::bestFor($request->user(), $deck, $game);
        $score = $request->integer('score');

        ArcadeScore::create([
            'user_id' => $request->user()->id,
            'scorable_type' => $deck->testable->getMorphClass(),
            'scorable_id' => $deck->testable->getKey(),
            'game' => $game,
            'score' => $score,
            'correct' => $request->integer('correct'),
            'missed' => $request->integer('missed'),
        ]);

        return response()->json([
            'best' => max($score, $previousBest ?? $score),
            'is_new_best' => $previousBest === null || $score > $previousBest,
            'previous_best' => $previousBest,
        ]);
    }

    /**
     * Show the practice test. A test needs at least two terms, so a smaller deck
     * goes back to its home page with a message. `?items=c1,v2` narrows the test to those
     * terms, such as the ones missed last time; the rest still supply wrong answers.
     */
    public function test(StudyDeck $deck): Response|RedirectResponse
    {
        if ($deck->items->count() < 2) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Add at least two terms before taking a test.')]);

            return redirect($deck->urls['home']);
        }

        return Inertia::render('study/Test', [
            'deck' => $deck->info(),
            'cards' => $deck->cards(request()->user()),
            'focus' => $this->focus($deck),
        ]);
    }

    /**
     * Get the terms that `?items=c1,v2` picks from the deck, such as the newest words or
     * the ones missed last time. Keys that are not in the deck are dropped.
     *
     * @return Collection<int, string>
     */
    private function focus(StudyDeck $deck): Collection
    {
        return collect(explode(',', (string) request()->query('items', '')))
            ->filter(fn (string $key): bool => $deck->find($key) !== null)
            ->unique()
            ->values();
    }

    /**
     * Show a finished test, question by question, with what was missed first.
     */
    public function review(TestAttempt $testAttempt, StudyDeck $deck): Response
    {
        $answers = $testAttempt->answers()->orderByRaw('position is null, position')->orderBy('id')->get();

        $questions = $answers->map(function (TestAttemptAnswer $answer, int $index) use ($deck): array {
            $key = $answer->card_id !== null ? 'c'.$answer->card_id : ($answer->vocabulary_word_id !== null ? 'v'.$answer->vocabulary_word_id : null);
            $side = $answer->answer_side;

            return [
                'id' => $answer->id,
                'number' => $index + 1,
                'kind' => $answer->question_kind,
                'side' => $side,
                'term' => $answer->term,
                'definition' => $answer->definition,
                'prompt' => $side === null ? null : ($side === 'term' ? $answer->definition : $answer->term),
                'correct_answer' => $side === null ? null : ($side === 'term' ? $answer->term : $answer->definition),
                'given_answer' => $answer->given_answer,
                'dont_know' => $answer->dont_know,
                'shown_answer' => $answer->shown_answer,
                'options' => $answer->options,
                'correct' => $answer->correct,
                'accepted_by_grader' => $answer->accepted_by_grader,
                // The term can be retested only while it is still in the deck.
                'item' => $key !== null && $deck->find($key) !== null ? $key : null,
            ];
        });

        return Inertia::render('study/Review', [
            'deck' => $deck->info(),
            'attempt' => self::formatAttempt($testAttempt),
            'questions' => $questions,
            'detailed' => $answers->contains(fn (TestAttemptAnswer $answer): bool => $answer->answer_side !== null),
        ]);
    }

    public function results(StudyDeck $deck): Response
    {
        return Inertia::render('study/Results', [
            'deck' => $deck->info(),
            ...$this->resultsData($deck),
        ]);
    }

    /**
     * Build the results dashboard: scores over time, accuracy by question type, and the
     * terms that are missed most.
     *
     * @return array<string, mixed>
     */
    public function resultsData(StudyDeck $deck): array
    {
        $attempts = $deck->testAttempts()->with('answers')->get()->reverse()->values();
        $answers = $attempts->flatMap(fn (TestAttempt $attempt) => $attempt->answers);
        $percents = $attempts->map(fn (TestAttempt $attempt): int => self::percent($attempt->correct_count, $attempt->question_count));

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

        return [
            'attempts' => $attempts->map(fn (TestAttempt $attempt): array => [
                ...self::formatAttempt($attempt),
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
        ];
    }

    /**
     * Record a finished test: its score and the result of each question. The student goes
     * straight to the review page, which leads with what they missed.
     */
    public function storeAttempt(TestAttemptRequest $request, StudyDeck $deck): RedirectResponse
    {
        $answers = $request->answers();

        abort_if(
            $answers->contains(fn (array $answer): bool => $deck->find($answer['item']) === null),
            422,
            'An answer does not belong to this test.',
        );

        $testAttempt = DB::transaction(function () use ($request, $deck, $answers): TestAttempt {
            $testAttempt = $deck->testAttempts()->make([
                'question_count' => $answers->count(),
                'correct_count' => $answers->where('correct', true)->count(),
            ]);
            $testAttempt->user()->associate($request->user());
            $testAttempt->save();

            $testAttempt->answers()->createMany($answers->map(function (array $answer, int $index) use ($deck): array {
                /** @var DeckItem $item */
                $item = $deck->find($answer['item']);

                return [
                    'card_id' => $item->cardId,
                    'vocabulary_word_id' => $item->vocabularyWordId,
                    'term' => $item->term,
                    'definition' => $item->definition,
                    'question_kind' => $answer['kind'],
                    'position' => $index,
                    'answer_side' => $answer['side'],
                    'given_answer' => $answer['answer'],
                    'dont_know' => $answer['dont_know'],
                    'shown_answer' => $answer['kind'] === 'true_false' ? $answer['shown'] : null,
                    'options' => in_array($answer['kind'], ['multiple_choice', 'matching'], true) ? $answer['options'] : null,
                    'correct' => $answer['correct'],
                    'accepted_by_grader' => $answer['kind'] === 'written' && $answer['accepted'],
                ];
            })->all());

            // Each answer also counts toward how well the student knows the term.
            foreach ($answers as $answer) {
                /** @var DeckItem $item */
                $item = $deck->find($answer['item']);
                StudyEvent::record($request->user(), $item, 'test', $answer['kind'], $answer['correct']);

                // A term that the student didn't know gets a star, so it is easy to study later.
                if ($answer['dont_know']) {
                    StarredTerm::set($request->user(), $item, true);
                }
            }

            return $testAttempt;
        });

        return to_route('test-attempts.show', $testAttempt);
    }

    /**
     * Check typed answers with the local model, allowing for typos and different wording.
     * The answer key comes from the deck, not from the browser. When the model is
     * unavailable, the response says so and the test falls back to exact matching.
     */
    public function grade(GradeWrittenAnswersRequest $request, StudyDeck $deck): JsonResponse
    {
        if (! config('services.answer_grader.enabled')) {
            return response()->json(['graded' => false]);
        }

        $items = [];

        foreach ($request->validated('answers') as $index => $answer) {
            $item = $deck->find((string) $answer['item']);
            abort_if($item === null, 422, 'An answer does not belong to this test.');
            $answerSide = $answer['side'] ?? $request->validated('answer_side');

            $items[] = [
                'n' => $index + 1,
                'question' => $answerSide === 'term' ? $item->definition : $item->term,
                'answer_key' => $answerSide === 'term' ? $item->term : $item->definition,
                'student_answer' => $answer['answer'],
            ];
        }

        try {
            $response = (new WrittenAnswerGrader)->prompt(
                json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                model: config('services.answer_grader.model'),
            );

            $results = $response['correct'] ?? null;

            if (! is_array($results) || count($results) !== count($items)) {
                throw new UnexpectedValueException('The grader returned '.json_encode($results).' for '.count($items).' answers.');
            }
        } catch (Throwable $exception) {
            Log::warning('Written answer grading failed.', ['message' => $exception->getMessage()]);

            return response()->json(['graded' => false]);
        }

        return response()->json([
            'graded' => true,
            'results' => array_map(fn (mixed $result): bool => $result === true, array_values($results)),
        ]);
    }

    /**
     * Turn a score into a whole percentage.
     */
    public static function percent(int $correct, int $total): int
    {
        return $total === 0 ? 0 : (int) round($correct / $total * 100);
    }

    /**
     * Format a test attempt for the frontend.
     *
     * @return ($testAttempt is null ? null : array{id: int, correct_count: int, question_count: int, taken_at: string|null})
     */
    public static function formatAttempt(?TestAttempt $testAttempt): ?array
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
