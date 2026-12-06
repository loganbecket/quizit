<?php

use App\Http\Controllers\StudySetController;
use App\Http\Controllers\TestAttemptController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [StudySetController::class, 'index'])->name('dashboard');

    Route::resource('sets', StudySetController::class)
        ->except('index')
        ->parameters(['sets' => 'studySet']);

    Route::get('sets/{studySet}/flashcards', [StudySetController::class, 'flashcards'])->name('sets.flashcards');
    Route::get('sets/{studySet}/test', [StudySetController::class, 'test'])->name('sets.test');
    Route::post('sets/{studySet}/test-attempts', [TestAttemptController::class, 'store'])->name('sets.test-attempts.store');
});

require __DIR__.'/settings.php';
