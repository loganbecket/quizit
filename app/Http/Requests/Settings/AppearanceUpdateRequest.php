<?php

namespace App\Http\Requests\Settings;

use App\Support\BackgroundDesigns;
use App\Support\Themes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppearanceUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required_without:background_design', 'string', Rule::in(Themes::keys())],
            'background_design' => ['required_without:theme', 'string', Rule::in(BackgroundDesigns::keys())],
        ];
    }
}
