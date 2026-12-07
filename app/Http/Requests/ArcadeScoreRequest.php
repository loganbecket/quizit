<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ArcadeScoreRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:0', 'max:10000000'],
            'correct' => ['required', 'integer', 'min:0', 'max:10000'],
            'missed' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
