<?php

namespace App\Http\Requests;

use App\Models\MatchGame;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MatchGameRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pair_count' => ['required', 'integer', 'min:2', 'max:'.MatchGame::MAX_PAIRS],
            // Under half a second is not a real game; an hour is long enough for anyone.
            'milliseconds' => ['required', 'integer', 'min:500', 'max:3600000'],
            'mistakes' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
