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
            'answer_side' => ['required', Rule::in(['term', 'definition'])],
            'answers' => ['required', 'array', 'min:1', 'max:100'],
            'answers.*.item' => ['required', 'string', 'max:20'],
            'answers.*.answer' => ['required', 'string', 'max:500'],
        ];
    }
}
