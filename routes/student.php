<?php

use App\Http\Controllers\Student\AttemptImageController;
use App\Http\Controllers\Student\BookmarkController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\ExaminationController;
use App\Http\Controllers\Student\MaterialController;
use App\Http\Controllers\Student\MockExamController;
use App\Http\Controllers\Student\PasswordController;
use App\Http\Controllers\Student\PracticeController;
use App\Http\Controllers\Student\PracticeImageController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\ProgressController;
use App\Http\Controllers\Student\SyllabusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'auth.session', 'verified', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    $sections = [
        'results' => ['Results', 'results.view', 'results.index'],
    ];

    foreach ($sections as $uri => [$title, $permission, $name]) {
        Route::view($uri, 'student.placeholder', ['title' => $title])
            ->middleware("permission:{$permission}")
            ->name($name);
    }

    Route::controller(ExaminationController::class)->middleware('permission:learning.view')->group(function () {
        Route::get('examination', 'edit')->name('examination');
        Route::put('examination', 'update')->name('examination.update');
        Route::get('examinations', 'index')->name('examinations.index');
        Route::get('examinations/{examination}', 'show')->whereNumber('examination')->name('examinations.show');
    });

    Route::controller(SyllabusController::class)->middleware('permission:learning.view')->group(function () {
        Route::get('subjects', 'index')->name('subjects.index');
        Route::get('subjects/{subject}', 'subject')->whereNumber('subject')->name('subjects.show');
        Route::get('topics/{topic}', 'topic')->whereNumber('topic')->name('topics.show');
    });

    Route::controller(MockExamController::class)->middleware('permission:exams.attempt')->group(function () {
        Route::get('mock-exams', 'index')->name('mock-exams.index');
        Route::get('mock-exams/{mockExam}', 'show')->whereNumber('mockExam')->name('mock-exams.show');
    });

    Route::middleware('permission:practice.attempt')->prefix('practice')->name('practice.')->whereNumber(['question', 'media'])->group(function () {
        Route::get('/', [PracticeController::class, 'index'])->name('index');
        Route::get('questions/{question}', [PracticeController::class, 'show'])->name('show');
        Route::post('questions/{question}', [PracticeController::class, 'answer'])->middleware('throttle:60,1')->name('answer');
        Route::get('questions/{question}/images/{media}', PracticeImageController::class)->name('image');
    });

    Route::controller(BookmarkController::class)->middleware('permission:bookmarks.manage')->prefix('bookmarks')->name('bookmarks.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('questions/{question}', 'store')->whereNumber('question')->name('store');
        Route::delete('questions/{question}', 'destroy')->whereNumber('question')->name('destroy');
        Route::post('materials/{material}', 'storeMaterial')->whereNumber('material')->name('materials.store');
        Route::delete('materials/{material}', 'destroyMaterial')->whereNumber('material')->name('materials.destroy');
    });

    Route::controller(ProgressController::class)->middleware('permission:learning.view')->group(function () {
        Route::get('progress', 'index')->name('progress.index');
        Route::post('topics/{topic}/studied', 'store')->whereNumber('topic')->name('topics.studied');
        Route::delete('topics/{topic}/studied', 'destroy')->whereNumber('topic')->name('topics.unstudied');
    });

    Route::controller(MaterialController::class)->middleware('permission:learning.view')->prefix('learning-materials')->name('learning-materials.')->whereNumber('material')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{material}', 'show')->name('show');
        Route::get('{material}/file', 'file')->name('file');
    });

    Route::get('attempts/{attempt}/images/{media}', AttemptImageController::class)
        ->whereNumber(['attempt', 'media'])->name('attempts.image');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', PasswordController::class)
        ->middleware('throttle:6,1')->name('profile.password');
});
