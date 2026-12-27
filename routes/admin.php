<?php

use App\Http\Controllers\Admin\Academic\ChapterController;
use App\Http\Controllers\Admin\Academic\ExaminationController;
use App\Http\Controllers\Admin\Academic\ExamLevelController;
use App\Http\Controllers\Admin\Academic\OverviewController;
use App\Http\Controllers\Admin\Academic\SubjectController;
use App\Http\Controllers\Admin\Academic\TopicController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningMaterialArchiveController;
use App\Http\Controllers\Admin\LearningMaterialController;
use App\Http\Controllers\Admin\LearningMaterialPublicationController;
use App\Http\Controllers\Admin\MockExamArchiveController;
use App\Http\Controllers\Admin\MockExamAutoFillController;
use App\Http\Controllers\Admin\MockExamController;
use App\Http\Controllers\Admin\MockExamDuplicateController;
use App\Http\Controllers\Admin\MockExamPreviewController;
use App\Http\Controllers\Admin\MockExamPublicationController;
use App\Http\Controllers\Admin\MockExamQuestionController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\QuestionArchiveController;
use App\Http\Controllers\Admin\QuestionBankController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuestionMediaController;
use App\Http\Controllers\Admin\QuestionReviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Models\LearningMaterial;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'permission:dashboard.view'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Read-only question bank. One controller method serves the three listings.
    Route::get('questions', [QuestionBankController::class, 'index'])
        ->can('viewAny', Question::class)->name('questions.index');
    Route::get('questions/published', [QuestionBankController::class, 'published'])
        ->can('viewAny', Question::class)->name('questions.published');
    Route::get('questions/reviews', [QuestionBankController::class, 'reviews'])
        ->middleware('permission:questions.review')->name('questions.reviews');
    Route::get('questions/archived', [QuestionBankController::class, 'archived'])
        ->middleware('permission:questions.delete')->name('questions.archived');
    Route::get('questions/{question}', [QuestionBankController::class, 'show'])
        ->whereNumber('question')->can('view', 'question')->name('questions.show');

    Route::get('questions/create', [QuestionController::class, 'create'])
        ->can('create', Question::class)->name('questions.create');
    Route::get('questions/{question}/edit', [QuestionController::class, 'edit'])
        ->can('update', 'question')->name('questions.edit');
    Route::post('questions', [QuestionController::class, 'store'])->name('questions.store');
    Route::put('questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::post('questions/{question}/review', [QuestionController::class, 'submit'])
        ->can('submit', 'question')->name('questions.submit');
    Route::get('questions/{question}/review', [QuestionReviewController::class, 'show'])
        ->can('review', 'question')->name('questions.review');
    Route::post('questions/{question}/publish', [QuestionReviewController::class, 'approve'])
        ->can('publish', 'question')->name('questions.publish');
    Route::post('questions/{question}/send-back', [QuestionReviewController::class, 'sendBack'])
        ->can('review', 'question')->name('questions.send-back');
    Route::post('questions/{question}/reject', [QuestionReviewController::class, 'reject'])
        ->can('review', 'question')->name('questions.reject');
    Route::post('questions/{question}/archive', [QuestionArchiveController::class, 'store'])
        ->can('delete', 'question')->name('questions.archive');
    Route::post('questions/{question}/restore', [QuestionArchiveController::class, 'destroy'])
        ->can('delete', 'question')->name('questions.restore');

    Route::post('question-media', [QuestionMediaController::class, 'store'])
        ->middleware('throttle:60,1')->name('question-media.store');
    Route::get('question-media/{media}', [QuestionMediaController::class, 'show'])
        ->whereNumber('media')->name('question-media.show');

    Route::get('mock-exams', [MockExamController::class, 'index'])
        ->can('viewAny', MockExam::class)->name('mock-exams.index');
    Route::get('mock-exams/archived', [MockExamController::class, 'archived'])
        ->middleware('permission:mock_exams.delete')->name('mock-exams.archived');
    Route::get('mock-exams/create', [MockExamController::class, 'create'])
        ->can('create', MockExam::class)->name('mock-exams.create');
    Route::post('mock-exams', [MockExamController::class, 'store'])->name('mock-exams.store');
    Route::get('mock-exams/{mockExam}', [MockExamController::class, 'show'])
        ->whereNumber('mockExam')->can('view', 'mockExam')->name('mock-exams.show');
    Route::get('mock-exams/{mockExam}/edit', [MockExamController::class, 'edit'])
        ->whereNumber('mockExam')->can('update', 'mockExam')->name('mock-exams.edit');
    Route::put('mock-exams/{mockExam}', [MockExamController::class, 'update'])
        ->whereNumber('mockExam')->name('mock-exams.update');
    Route::controller(MockExamQuestionController::class)
        ->prefix('mock-exams/{mockExam}/questions')->name('mock-exams.questions.')
        ->middleware('can:update,mockExam')->whereNumber(['mockExam', 'entry'])
        ->group(function () {
            Route::get('add', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::put('/', 'update')->name('update');
            Route::post('{entry}/move', 'move')->name('move');
            Route::post('{entry}/version', 'upgrade')->name('version');
            Route::delete('{entry}', 'destroy')->name('destroy');
        });
    Route::controller(MockExamAutoFillController::class)
        ->prefix('mock-exams/{mockExam}/auto-fill')->name('mock-exams.auto-fill.')
        ->middleware('can:update,mockExam')->whereNumber('mockExam')
        ->group(function () {
            Route::get('/', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });
    Route::get('mock-exams/{mockExam}/preview', MockExamPreviewController::class)
        ->whereNumber('mockExam')->can('view', 'mockExam')->name('mock-exams.preview');
    Route::post('mock-exams/{mockExam}/publish', [MockExamPublicationController::class, 'store'])
        ->whereNumber('mockExam')->can('publish', 'mockExam')->name('mock-exams.publish');
    Route::post('mock-exams/{mockExam}/unpublish', [MockExamPublicationController::class, 'destroy'])
        ->whereNumber('mockExam')->can('publish', 'mockExam')->name('mock-exams.unpublish');
    Route::post('mock-exams/{mockExam}/duplicate', MockExamDuplicateController::class)
        ->whereNumber('mockExam')->can('view', 'mockExam')->can('create', MockExam::class)->name('mock-exams.duplicate');
    Route::post('mock-exams/{mockExam}/archive', [MockExamArchiveController::class, 'store'])
        ->whereNumber('mockExam')->can('delete', 'mockExam')->name('mock-exams.archive');
    Route::post('mock-exams/{mockExam}/restore', [MockExamArchiveController::class, 'destroy'])
        ->whereNumber('mockExam')->can('delete', 'mockExam')->name('mock-exams.restore');

    Route::get('users', [UserController::class, 'index'])->can('viewAny', User::class)->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->can('view', 'user')->name('users.show');
    Route::post('users/{user}/roles', [UserRoleController::class, 'store'])
        ->can('assignRoles', 'user')->name('users.roles.store');
    Route::delete('users/{user}/roles/{role}', [UserRoleController::class, 'destroy'])
        ->can('assignRoles', 'user')->name('users.roles.destroy');
    Route::get('permissions', PermissionController::class)
        ->middleware('permission:permissions.view')->name('permissions.index');

    Route::get('academic', OverviewController::class)
        ->middleware('permission:examinations.view')->name('academic.index');

    // Each controller authorizes its own actions against the model policy.
    foreach ([
        'examinations' => ExaminationController::class,
        'exam-levels' => ExamLevelController::class,
        'subjects' => SubjectController::class,
        'chapters' => ChapterController::class,
        'topics' => TopicController::class,
    ] as $uri => $controller) {
        Route::resource($uri, $controller)->except('show')->parameters([$uri => 'id'])->whereNumber('id');
        Route::patch("{$uri}/{id}/move", [$controller, 'move'])->whereNumber('id')->name("{$uri}.move");
    }

    // Component reference page, never registered in production.
    if (app()->environment('local', 'testing')) {
        Route::view('ui', 'admin.ui')->name('ui');
    }

    // Sections not built yet that have no model of their own to authorize.
    $pages = [
        'results' => ['results.index', 'Results', 'analytics.view'],
        'website' => ['website.index', 'Website / CMS', 'settings.view'],
        'announcements' => ['announcements.index', 'Announcements', 'settings.view'],
        'settings' => ['settings.index', 'Settings', 'settings.view'],
    ];

    foreach ($pages as $uri => [$name, $title, $permission]) {
        Route::view($uri, 'admin.placeholder', ['title' => $title])
            ->middleware("permission:{$permission}")
            ->name($name);
    }

    Route::prefix('learning-materials')->name('learning-materials.')->whereNumber('material')->group(function () {
        Route::get('/', [LearningMaterialController::class, 'index'])->can('viewAny', LearningMaterial::class)->name('index');
        Route::get('create', [LearningMaterialController::class, 'create'])->can('create', LearningMaterial::class)->name('create');
        Route::post('/', [LearningMaterialController::class, 'store'])->name('store');
        Route::get('{material}', [LearningMaterialController::class, 'show'])->withTrashed()->can('view', 'material')->name('show');
        Route::get('{material}/edit', [LearningMaterialController::class, 'edit'])->can('update', 'material')->name('edit');
        Route::put('{material}', [LearningMaterialController::class, 'update'])->name('update');
        Route::get('{material}/file', [LearningMaterialController::class, 'file'])->can('view', 'material')->name('file');
        Route::post('{material}/publication', [LearningMaterialPublicationController::class, 'store'])->can('publish', 'material')->name('publish');
        Route::delete('{material}/publication', [LearningMaterialPublicationController::class, 'destroy'])->can('publish', 'material')->name('unpublish');
        Route::post('{material}/archive', [LearningMaterialArchiveController::class, 'store'])->can('delete', 'material')->name('archive');
        Route::delete('{material}/archive', [LearningMaterialArchiveController::class, 'destroy'])->withTrashed()->can('delete', 'material')->name('restore');
    });
});
