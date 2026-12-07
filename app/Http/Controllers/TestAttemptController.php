<?php

namespace App\Http\Controllers;

use App\Http\Requests\TestAttemptRequest;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Support\StudyDeck;
use App\Support\StudyPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

class TestAttemptController extends Controller
{
    public function __construct(private StudyPages $pages) {}

    /**
     * Review a finished test: each question, the answer given, and the right answer.
     */
    public function show(Request $request, TestAttempt $testAttempt): Response
    {
        abort_unless($testAttempt->user_id === $request->user()?->id, 403);

        $testable = $testAttempt->testable;
        abort_unless($testable instanceof StudySet || $testable instanceof Course || $testable instanceof CourseTest, 404);
        Gate::authorize('view', $testable instanceof CourseTest ? $testable->course : $testable);

        return $this->pages->review($testAttempt, StudyDeck::forTestable($testable));
    }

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
