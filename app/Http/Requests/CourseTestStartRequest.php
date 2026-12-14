<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The picks from the course page's test window. They work like a saved test's picks, but
 * the test gets its name from what it covers.
 */
class CourseTestStartRequest extends CourseTestRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return collect(parent::rules())->except('name')->all();
    }
}
