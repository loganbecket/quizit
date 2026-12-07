<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeWrittenAnswersRequest;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StudySet;
use App\Support\StudyDeck;
use App\Support\StudyPages;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class WrittenAnswerController extends Controller
{
    public function __construct(private StudyPages $pages) {}

    /**
     * Grade typed answers on a set's test.
     */
    public function grade(GradeWrittenAnswersRequest $request, StudySet $studySet): JsonResponse
    {
        Gate::authorize('view', $studySet);

        return $this->pages->grade($request, StudyDeck::forSet($studySet));
    }

    /**
     * Grade typed answers on a vocabulary practice test.
     */
    public function gradeForVocabulary(GradeWrittenAnswersRequest $request, Course $course): JsonResponse
    {
        Gate::authorize('view', $course);

        return $this->pages->grade($request, StudyDeck::forVocabulary($course));
    }

    /**
     * Grade typed answers on a course test.
     */
    public function gradeForCourseTest(GradeWrittenAnswersRequest $request, CourseTest $courseTest): JsonResponse
    {
        Gate::authorize('view', $courseTest->course);

        return $this->pages->grade($request, StudyDeck::forCourseTest($courseTest));
    }
}
