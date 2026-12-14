<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseTestController;
use App\Http\Controllers\FeatureRequestController;
use App\Http\Controllers\SetPlacementController;
use App\Http\Controllers\StarController;
use App\Http\Controllers\StudyEventController;
use App\Http\Controllers\StudySetController;
use App\Http\Controllers\TestAttemptController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\VocabularyController;
use App\Http\Controllers\WrittenAnswerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [StudySetController::class, 'index'])->name('dashboard');

    Route::post('requests', [FeatureRequestController::class, 'store'])
        ->middleware('throttle:5,60')
        ->name('requests.store');

    Route::resource('courses', CourseController::class)->only(['store', 'show', 'update', 'destroy']);
    Route::post('courses/{course}/units', [UnitController::class, 'store'])->name('units.store');
    Route::patch('units/{unit}', [UnitController::class, 'update'])->name('units.update');
    Route::patch('units/{unit}/move', [UnitController::class, 'move'])->name('units.move');
    Route::delete('units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');

    Route::get('courses/{course}/vocabulary', [VocabularyController::class, 'index'])->name('vocabulary.index');
    Route::post('courses/{course}/vocabulary', [VocabularyController::class, 'store'])->name('vocabulary.store');
    Route::patch('vocabulary/{vocabularyWord}', [VocabularyController::class, 'update'])->name('vocabulary.update');
    Route::delete('vocabulary/{vocabularyWord}', [VocabularyController::class, 'destroy'])->name('vocabulary.destroy');
    Route::get('courses/{course}/vocabulary/flashcards', [VocabularyController::class, 'flashcards'])->name('vocabulary.flashcards');
    Route::get('courses/{course}/vocabulary/learn', [VocabularyController::class, 'learn'])->name('vocabulary.learn');
    Route::get('courses/{course}/vocabulary/recent', [VocabularyController::class, 'recent'])->name('vocabulary.recent');
    Route::get('courses/{course}/vocabulary/match', [VocabularyController::class, 'match'])->name('vocabulary.match');
    Route::post('courses/{course}/vocabulary/match-games', [VocabularyController::class, 'storeMatch'])->name('vocabulary.match-games.store');
    Route::get('courses/{course}/vocabulary/games', [VocabularyController::class, 'games'])->name('vocabulary.games');
    Route::get('courses/{course}/vocabulary/games/{game}', [VocabularyController::class, 'game'])->name('vocabulary.games.show');
    Route::post('courses/{course}/vocabulary/games/{game}/scores', [VocabularyController::class, 'storeGameScore'])->name('vocabulary.game-scores.store');
    Route::get('courses/{course}/vocabulary/test', [VocabularyController::class, 'test'])->name('vocabulary.test');
    Route::get('courses/{course}/vocabulary/results', [VocabularyController::class, 'results'])->name('vocabulary.results');
    Route::post('courses/{course}/vocabulary/test-attempts', [TestAttemptController::class, 'storeForVocabulary'])->name('vocabulary.test-attempts.store');
    Route::post('courses/{course}/vocabulary/written-answers/grade', [WrittenAnswerController::class, 'gradeForVocabulary'])
        ->middleware('throttle:20,1')
        ->name('vocabulary.written-answers.grade');

    Route::get('courses/{course}/tests/create', [CourseTestController::class, 'create'])->name('course-tests.create');
    Route::post('courses/{course}/tests', [CourseTestController::class, 'store'])->name('course-tests.store');
    Route::post('courses/{course}/tests/start', [CourseTestController::class, 'start'])->name('course-tests.start');
    Route::get('course-tests/{courseTest}', [CourseTestController::class, 'show'])->name('course-tests.show');
    Route::get('course-tests/{courseTest}/edit', [CourseTestController::class, 'edit'])->name('course-tests.edit');
    Route::put('course-tests/{courseTest}', [CourseTestController::class, 'update'])->name('course-tests.update');
    Route::delete('course-tests/{courseTest}', [CourseTestController::class, 'destroy'])->name('course-tests.destroy');
    Route::get('course-tests/{courseTest}/flashcards', [CourseTestController::class, 'flashcards'])->name('course-tests.flashcards');
    Route::get('course-tests/{courseTest}/learn', [CourseTestController::class, 'learn'])->name('course-tests.learn');
    Route::get('course-tests/{courseTest}/match', [CourseTestController::class, 'match'])->name('course-tests.match');
    Route::post('course-tests/{courseTest}/match-games', [CourseTestController::class, 'storeMatch'])->name('course-tests.match-games.store');
    Route::get('course-tests/{courseTest}/games', [CourseTestController::class, 'games'])->name('course-tests.games');
    Route::get('course-tests/{courseTest}/games/{game}', [CourseTestController::class, 'game'])->name('course-tests.games.show');
    Route::post('course-tests/{courseTest}/games/{game}/scores', [CourseTestController::class, 'storeGameScore'])->name('course-tests.game-scores.store');
    Route::get('course-tests/{courseTest}/take', [CourseTestController::class, 'test'])->name('course-tests.test');
    Route::post('course-tests/{courseTest}/test-attempts', [TestAttemptController::class, 'storeForCourseTest'])->name('course-tests.test-attempts.store');
    Route::post('course-tests/{courseTest}/written-answers/grade', [WrittenAnswerController::class, 'gradeForCourseTest'])
        ->middleware('throttle:20,1')
        ->name('course-tests.written-answers.grade');

    Route::resource('sets', StudySetController::class)
        ->except('index')
        ->parameters(['sets' => 'studySet']);

    Route::patch('sets/{studySet}/placement', [SetPlacementController::class, 'update'])->name('sets.placement.update');
    Route::get('sets/{studySet}/flashcards', [StudySetController::class, 'flashcards'])->name('sets.flashcards');
    Route::get('sets/{studySet}/learn', [StudySetController::class, 'learn'])->name('sets.learn');
    Route::get('sets/{studySet}/match', [StudySetController::class, 'match'])->name('sets.match');
    Route::post('sets/{studySet}/match-games', [StudySetController::class, 'storeMatch'])->name('sets.match-games.store');
    Route::get('sets/{studySet}/games', [StudySetController::class, 'games'])->name('sets.games');
    Route::get('sets/{studySet}/games/{game}', [StudySetController::class, 'game'])->name('sets.games.show');
    Route::post('sets/{studySet}/games/{game}/scores', [StudySetController::class, 'storeGameScore'])->name('sets.game-scores.store');
    Route::get('sets/{studySet}/test', [StudySetController::class, 'test'])->name('sets.test');
    Route::get('sets/{studySet}/results', [StudySetController::class, 'results'])->name('sets.results');
    Route::post('sets/{studySet}/test-attempts', [TestAttemptController::class, 'store'])->name('sets.test-attempts.store');
    Route::get('test-attempts/{testAttempt}', [TestAttemptController::class, 'show'])->name('test-attempts.show');
    Route::post('study-events', [StudyEventController::class, 'store'])->name('study-events.store');
    Route::post('study-events/level', [StudyEventController::class, 'level'])->name('study-events.level');
    Route::post('stars', [StarController::class, 'store'])->name('stars.store');
    Route::post('sets/{studySet}/written-answers/grade', [WrittenAnswerController::class, 'grade'])
        ->middleware('throttle:20,1')
        ->name('sets.written-answers.grade');
});

require __DIR__.'/settings.php';
