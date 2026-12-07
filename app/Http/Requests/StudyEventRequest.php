<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudyEventRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'events' => ['required', 'array', 'min:1', 'max:100'],
            'events.*.item' => ['required', 'string', 'regex:/^[cv]\d+$/'],
            // Tests record their answers when they are submitted, so only these come here.
            'events.*.source' => ['required', Rule::in(['flashcards', 'learn'])],
            'events.*.kind' => ['nullable', Rule::in(['true_false', 'multiple_choice', 'matching', 'written'])],
            'events.*.correct' => ['required', 'boolean'],
        ];
    }
}
