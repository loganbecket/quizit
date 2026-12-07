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
            'answers.*.card_id' => ['required', 'integer'],
            'answers.*.kind' => ['required', Rule::in(TestAttemptAnswer::KINDS)],
            'answers.*.correct' => ['required', 'boolean'],
        ];
    }

    /**
     * Get the validated answers with their values normalized.
     *
     * @return Collection<int, array{card_id: int, kind: string, correct: bool}>
     */
    public function answers(): Collection
    {
        return $this->safe()->collect('answers')->values()->map(fn (mixed $answer): array => [
            'card_id' => (int) data_get($answer, 'card_id'),
            'kind' => (string) data_get($answer, 'kind'),
            'correct' => filter_var(data_get($answer, 'correct'), FILTER_VALIDATE_BOOLEAN),
        ]);
    }
}
