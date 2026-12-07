<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Edits one vocabulary word.
 */
class VocabularyWordRequest extends VocabularyRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'term' => ['required', 'string', 'max:500'],
            'definition' => ['required', 'string', 'max:2000'],
            'date' => ['nullable', 'date'],
            'memo' => ['nullable', 'string', 'max:2000'],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('course_id', $this->course()->id)],
        ];
    }
}
