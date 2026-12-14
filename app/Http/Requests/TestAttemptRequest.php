<?php

namespace App\Http\Requests;

use App\Models\TestAttemptAnswer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class TestAttemptRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1', 'max:1000'],
            'answers.*.item' => ['required', 'string', 'max:20'],
            'answers.*.kind' => ['required', Rule::in(TestAttemptAnswer::KINDS)],
            'answers.*.correct' => ['required', 'boolean'],
            // What the question asked and showed, and the answer given, for reviewing the test later.
            'answers.*.side' => ['nullable', Rule::in(['term', 'definition'])],
            'answers.*.answer' => ['nullable', 'string', 'max:2000'],
            'answers.*.shown' => ['nullable', 'string', 'max:2000'],
            'answers.*.options' => ['nullable', 'array', 'max:20'],
            'answers.*.options.*' => ['string', 'max:2000'],
            'answers.*.accepted' => ['boolean'],
            // The student chose "I don't know". The answer counts as wrong, and the term gets a star.
            'answers.*.dont_know' => ['boolean'],
        ];
    }

    /**
     * Get the validated answers with their values normalized.
     *
     * @return Collection<int, array{item: string, kind: string, correct: bool, side: string|null, answer: string|null, shown: string|null, options: list<string>|null, accepted: bool, dont_know: bool}>
     */
    public function answers(): Collection
    {
        $text = fn (mixed $value): ?string => is_string($value) && $value !== '' ? $value : null;

        $flag = fn (mixed $answer, string $key): bool => filter_var(data_get($answer, $key, false), FILTER_VALIDATE_BOOLEAN);

        return $this->safe()->collect('answers')->values()->map(fn (mixed $answer): array => [
            'item' => (string) data_get($answer, 'item'),
            'kind' => (string) data_get($answer, 'kind'),
            'correct' => $flag($answer, 'correct') && ! $flag($answer, 'dont_know'),
            'side' => $text(data_get($answer, 'side')),
            'answer' => $flag($answer, 'dont_know') ? null : $text(data_get($answer, 'answer')),
            'shown' => $text(data_get($answer, 'shown')),
            'options' => is_array(data_get($answer, 'options')) ? array_values(array_map(strval(...), data_get($answer, 'options'))) : null,
            'accepted' => $flag($answer, 'accepted'),
            'dont_know' => $flag($answer, 'dont_know'),
        ]);
    }
}
