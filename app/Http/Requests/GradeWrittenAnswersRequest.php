<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GradeWrittenAnswersRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Each answer names its side. A test page opened before that change sends one side for all.
            'answer_side' => ['nullable', Rule::in(['term', 'definition'])],
            'answers' => ['required', 'array', 'min:1', 'max:100'],
            'answers.*.item' => ['required', 'string', 'max:20'],
            'answers.*.side' => ['required_without:answer_side', Rule::in(['term', 'definition'])],
            'answers.*.answer' => ['required', 'string', 'max:500'],
        ];
    }
}
