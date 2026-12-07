<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetPlacementRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('user_id', $this->user()->id)],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('course_id', $this->input('course_id'))],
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
            'course_id.required' => 'Choose a course.',
            'course_id.exists' => 'Choose one of your courses.',
            'unit_id.exists' => 'Choose a unit from the chosen course.',
        ];
    }
}
