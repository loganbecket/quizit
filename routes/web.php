<?php

use App\Http\Controllers\StudySetController;
use App\Http\Controllers\TestAttemptController;
use App\Http\Controllers\WrittenAnswerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [StudySetController::class, 'index'])->name('dashboard');

    Route::resource('sets', StudySetController::class)
        ->except('index')
        ->parameters(['sets' => 'studySet']);

    Route::get('sets/{studySet}/flashcards', [StudySetController::class, 'flashcards'])->name('sets.flashcards');
    Route::get('sets/{studySet}/test', [StudySetController::class, 'test'])->name('sets.test');
    Route::get('sets/{studySet}/results', [StudySetController::class, 'results'])->name('sets.results');
    Route::post('sets/{studySet}/test-attempts', [TestAttemptController::class, 'store'])->name('sets.test-attempts.store');
    Route::post('sets/{studySet}/written-answers/grade', [WrittenAnswerController::class, 'grade'])
        ->middleware('throttle:20,1')
        ->name('sets.written-answers.grade');
});

require __DIR__.'/settings.php';
