<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'cards' => ['required', 'array', 'min:2', 'max:1000'],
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
            'cards.min' => 'A set needs at least two cards.',
            'cards.*.term.required' => 'Every card needs a term.',
            'cards.*.definition.required' => 'Every card needs a definition.',
        ];
    }
}
