<?php

namespace App\Http\Controllers;

use App\Ai\Agents\WrittenAnswerGrader;
use App\Http\Requests\GradeWrittenAnswersRequest;
use App\Models\StudySet;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class WrittenAnswerController extends Controller
{
    /**
     * Check typed answers with the local model, allowing for typos and different wording.
     * The answer key comes from the set's cards, not from the browser.
     * When the model is unavailable, the response says so and the test falls back to
     * exact matching.
     */
    public function grade(GradeWrittenAnswersRequest $request, StudySet $studySet): JsonResponse
    {
        Gate::authorize('view', $studySet);

        if (! config('services.answer_grader.enabled')) {
            return response()->json(['graded' => false]);
        }

        $cards = $studySet->cards()->get()->keyBy('id');
        $answerSide = $request->validated('answer_side');
        $items = [];

        foreach ($request->validated('answers') as $index => $answer) {
            $card = $cards->get($answer['card_id']);
            abort_if($card === null, 422, 'An answer does not belong to this set.');

            $items[] = [
                'n' => $index + 1,
                'question' => $answerSide === 'term' ? $card->definition : $card->term,
                'answer_key' => $answerSide === 'term' ? $card->term : $card->definition,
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
                throw new \UnexpectedValueException('The grader returned '.json_encode($results).' for '.count($items).' answers.');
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
}
