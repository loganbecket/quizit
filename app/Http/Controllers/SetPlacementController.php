<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetPlacementRequest;
use App\Models\StudySet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SetPlacementController extends Controller
{
    /**
     * Put a set in a course, and in one of the course's units or in no unit.
     */
    public function update(SetPlacementRequest $request, StudySet $studySet): RedirectResponse
    {
        Gate::authorize('update', $studySet);

        // Moving a set is not an edit, so it keeps its place in the "recently changed" order.
        $studySet->timestamps = false;
        $studySet->update($request->safe()->only(['course_id', 'unit_id']));
        $studySet->vocabularyWords()->detach(
            $studySet->vocabularyWords()->where('vocabulary_words.course_id', '!=', $studySet->course_id)->pluck('vocabulary_words.id'),
        );
        $studySet->load(['course', 'unit']);

        Inertia::flash('toast', ['type' => 'success', 'message' => $studySet->unit === null
            ? __('Moved ":set" to :course, with no unit.', ['set' => $studySet->title, 'course' => $studySet->course?->name])
            : __('Moved ":set" to :unit.', ['set' => $studySet->title, 'unit' => $studySet->unit->name]),
        ]);

        return back();
    }
}
