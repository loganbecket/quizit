<?php

namespace App\Http\Controllers;

use App\Http\Requests\TestAttemptRequest;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StudySet;
use App\Support\StudyDeck;
use App\Support\StudyPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TestAttemptController extends Controller
{
    public function __construct(private StudyPages $pages) {}

    /**
     * Record a finished test on a set.
     */
    public function store(TestAttemptRequest $request, StudySet $studySet): RedirectResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->storeAttempt($request, StudyDeck::forSet($studySet));
    }

    /**
     * Record a finished practice test on a course's vocabulary.
     */
    public function storeForVocabulary(TestAttemptRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->storeAttempt($request, StudyDeck::forVocabulary($course));
    }

    /**
     * Record a finished course test.
     */
    public function storeForCourseTest(TestAttemptRequest $request, CourseTest $courseTest): RedirectResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->storeAttempt($request, StudyDeck::forCourseTest($courseTest));
    }
}
