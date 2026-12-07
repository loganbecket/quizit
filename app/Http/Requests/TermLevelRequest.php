<?php

namespace App\Http\Requests;

use App\Support\TermKnowledge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TermLevelRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'item' => ['required', 'string', 'regex:/^[cv]\d+$/'],
            'level' => ['required', Rule::in(TermKnowledge::LEVELS)],
        ];
    }
}
