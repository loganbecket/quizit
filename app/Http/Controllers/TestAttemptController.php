<?php

namespace App\Http\Controllers;

use App\Http\Requests\TestAttemptRequest;
use App\Models\StudySet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TestAttemptController extends Controller
{
    /**
     * Record a finished test: its score and the result of each question.
     */
    public function store(TestAttemptRequest $request, StudySet $studySet): RedirectResponse
    {
        Gate::authorize('view', $studySet);

        $answers = $request->answers();
        $cards = $studySet->cards()->get()->keyBy('id');

        abort_if(
            $answers->contains(fn (array $answer): bool => ! $cards->has($answer['card_id'])),
            422,
            'An answer does not belong to this set.',
        );

        DB::transaction(function () use ($request, $studySet, $answers, $cards): void {
            $testAttempt = $studySet->testAttempts()->make([
                'question_count' => $answers->count(),
                'correct_count' => $answers->where('correct', true)->count(),
            ]);
            $testAttempt->user()->associate($request->user());
            $testAttempt->save();

            $testAttempt->answers()->createMany($answers->map(fn (array $answer): array => [
                'card_id' => $answer['card_id'],
                'term' => $cards[$answer['card_id']]->term,
                'definition' => $cards[$answer['card_id']]->definition,
                'question_kind' => $answer['kind'],
                'correct' => $answer['correct'],
            ])->all());
        });

        return back();
    }
}
