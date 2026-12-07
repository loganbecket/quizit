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
        ];
    }

    /**
     * Get the validated answers with their values normalized.
     *
     * @return Collection<int, array{item: string, kind: string, correct: bool}>
     */
    public function answers(): Collection
    {
        return $this->safe()->collect('answers')->values()->map(fn (mixed $answer): array => [
            'item' => (string) data_get($answer, 'item'),
            'kind' => (string) data_get($answer, 'kind'),
            'correct' => filter_var(data_get($answer, 'correct'), FILTER_VALIDATE_BOOLEAN),
        ]);
    }
}
