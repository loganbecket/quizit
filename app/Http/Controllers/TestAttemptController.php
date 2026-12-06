<?php

namespace App\Http\Controllers;

use App\Http\Requests\TestAttemptRequest;
use App\Models\StudySet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TestAttemptController extends Controller
{
    /**
     * Record the score of a finished test.
     */
    public function store(TestAttemptRequest $request, StudySet $studySet): RedirectResponse
    {
        Gate::authorize('view', $studySet);

        $testAttempt = $studySet->testAttempts()->make($request->validated());
        $testAttempt->user()->associate($request->user());
        $testAttempt->save();

        return back();
    }
}
