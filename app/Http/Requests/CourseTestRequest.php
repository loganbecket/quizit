<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\CourseTest;
use App\Support\StudyDeck;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CourseTestRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $courseId = $this->course()->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'selection' => ['required', 'array'],
            'selection.all' => ['boolean'],
            'selection.units' => ['array'],
            'selection.units.*' => ['integer', Rule::exists('units', 'id')->where('course_id', $courseId)],
            'selection.sets' => ['array'],
            'selection.sets.*' => ['integer', Rule::exists('study_sets', 'id')->where('course_id', $courseId)],
            'selection.vocabulary_units' => ['array'],
            'selection.vocabulary_units.*' => ['integer', Rule::exists('units', 'id')->where('course_id', $courseId)],
            'selection.vocabulary_without_unit' => ['boolean'],
            // Vocabulary words that share a memo, such as "Vocab sheet 3".
            'selection.memos' => ['array'],
            'selection.memos.*' => ['string', 'max:2000', Rule::exists('vocabulary_words', 'memo')->where('course_id', $courseId)],
            'selection.words' => ['array'],
            'selection.words.*' => ['integer', Rule::exists('vocabulary_words', 'id')->where('course_id', $courseId)],
        ];
    }

    /**
     * Check that the selection holds enough terms to make a test.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $terms = collect(StudyDeck::resolveSelection($this->course(), $this->selection()))->unique('key')->count();

                if ($terms < 2) {
                    $validator->errors()->add('selection', __('Choose content with at least two terms.'));
                }
            },
        ];
    }

    /**
     * Get the validated selection with every key present.
     *
     * @return array{all: bool, units: list<int>, sets: list<int>, vocabulary_units: list<int>, vocabulary_without_unit: bool, memos: list<string>, words: list<int>}
     */
    public function selection(): array
    {
        $test = new CourseTest(['selection' => (array) $this->input('selection', [])]);

        return $test->normalizedSelection();
    }

    /**
     * Get the course from the route: the one that gets the test, or the test's course.
     */
    public function course(): Course
    {
        $course = $this->route('course');
        $courseTest = $this->route('courseTest');

        return $course instanceof Course ? $course : ($courseTest instanceof CourseTest ? $courseTest->course : abort(404));
    }
}
