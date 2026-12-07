<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\VocabularyWord;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adds words to a course's vocabulary, one at a time or many from an import.
 */
class VocabularyRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('course_id', $this->course()->id)],
            'words' => ['required', 'array', 'min:1', 'max:1000'],
            'words.*.term' => ['required', 'string', 'max:500'],
            'words.*.definition' => ['required', 'string', 'max:2000'],
            'words.*.memo' => ['nullable', 'string', 'max:2000'],
            'date' => ['nullable', 'date'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'words.required' => 'Add at least one word.',
            'words.*.term.required' => 'Each word needs a term.',
            'words.*.definition.required' => 'Each word needs a definition.',
            'unit_id.exists' => 'Choose a unit from this course.',
        ];
    }

    /**
     * Get the course from the route: the one that gets the words, or the word's course.
     */
    public function course(): Course
    {
        $course = $this->route('course');
        $word = $this->word();

        return $course instanceof Course ? $course : ($word !== null ? $word->course : abort(404));
    }

    /**
     * Get the vocabulary word being edited, if any.
     */
    public function word(): ?VocabularyWord
    {
        $word = $this->route('vocabularyWord');

        return $word instanceof VocabularyWord ? $word : null;
    }
}
