<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StudySetRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->where('user_id', $this->user()->id)],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('course_id', $this->input('course_id'))],
            'vocabulary_word_ids' => ['nullable', 'array', 'max:2000'],
            'vocabulary_word_ids.*' => ['integer', 'distinct', Rule::exists('vocabulary_words', 'id')->where('course_id', $this->input('course_id'))],
            'cards' => ['present', 'array', 'max:1000'],
            'cards.*.term' => ['required', 'string', 'max:1000'],
            'cards.*.definition' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * Get the custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_id.exists' => 'Choose one of your courses.',
            'unit_id.exists' => 'Choose a unit from the chosen course.',
            'vocabulary_word_ids.*.exists' => 'Vocabulary must come from the chosen course.',
            'cards.*.term.required' => 'Every card needs a term.',
            'cards.*.definition.required' => 'Every card needs a definition.',
        ];
    }

    /**
     * Check that the set has at least two terms, counting cards and vocabulary together.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $terms = count((array) $this->input('cards', [])) + count((array) $this->input('vocabulary_word_ids', []));

                if ($terms < 2 && ! $validator->errors()->has('cards')) {
                    $validator->errors()->add('cards', __('A set needs at least two terms: cards, vocabulary words, or both.'));
                }
            },
        ];
    }
}
