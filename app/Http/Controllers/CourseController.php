<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\Unit;
use App\Support\StudyPages;
use App\Support\StudySetSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    /**
     * Create a course.
     */
    public function store(CourseRequest $request): RedirectResponse
    {
        $course = $request->user()->courses()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course created.')]);

        return to_route('courses.show', $course);
    }

    /**
     * Show a course with its units and the sets in each.
     */
    public function show(Course $course): Response
    {
        Gate::authorize('view', $course);

        $sets = StudySetSummary::query($course->studySets())->get();

        return Inertia::render('courses/Show', [
            'course' => [
                'id' => $course->id,
                'name' => $course->name,
                'description' => $course->description,
            ],
            'units' => $course->units()->get()->map(fn (Unit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->name,
                'sets' => $sets->where('unit_id', $unit->id)->values()->map(StudySetSummary::from(...)),
            ]),
            'setsWithoutUnit' => $sets->whereNull('unit_id')->values()->map(StudySetSummary::from(...)),
            'vocabularyCount' => $course->vocabularyWords()->count(),
            'tests' => $course->tests()
                ->with(['testAttempts' => fn ($attempts) => $attempts->limit(1)])
                ->get()
                ->map(fn (CourseTest $courseTest): array => [
                    'id' => $courseTest->id,
                    'name' => $courseTest->name,
                    'summary' => CourseTestController::describe($courseTest),
                    'last_score' => StudyPages::formatAttempt($courseTest->testAttempts->first()),
                ]),
        ]);
    }

    /**
     * Rename a course or change its description.
     */
    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $course->update($request->validated());

        return back();
    }

    /**
     * Delete a course and its units. Its sets stay in the library.
     */
    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('delete', $course);

        $setCount = $course->studySets()->count();
        $course->studySets()->update(['course_id' => null, 'unit_id' => null]);
        $course->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => $setCount === 0
            ? __('Course deleted.')
            : trans_choice('Course deleted. Its :count set is still in your library.|Course deleted. Its :count sets are still in your library.', $setCount, ['count' => $setCount]),
        ]);

        return to_route('dashboard');
    }
}
