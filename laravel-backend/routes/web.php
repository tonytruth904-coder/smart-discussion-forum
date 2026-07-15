<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OnboardController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// --- Guest routes: Login / Registration / Forgot Password (SDD 6.2 Figures 6.1-6.2) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordController::class, 'update'])->name('password.update');
});

// --- Authenticated routes ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Onboarding (rules acceptance) - accessible even while account_status = PENDING
    Route::get('/onboard', [OnboardController::class, 'show'])->name('onboard.show');
    Route::post('/onboard', [OnboardController::class, 'decide'])->name('onboard.decide');

    Route::middleware('not.blacklisted')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Discussions (IForumManager - SDD 5.2)
        Route::get('/discussions', [TopicController::class, 'index'])->name('discussions.index');
        Route::post('/discussions', [TopicController::class, 'store'])->name('discussions.store');
        Route::get('/discussions/{topic}', [TopicController::class, 'show'])->name('discussions.show');
        Route::post('/discussions/{topic}/posts', [TopicController::class, 'storePost'])->name('discussions.posts.store');
        Route::post('/discussions/{topic}/exclusions', [TopicController::class, 'updateExclusions'])->name('discussions.exclusions.update');
        Route::get('/discussions/{topic}/export', [TopicController::class, 'exportToPdf'])->name('discussions.export');
        Route::post('/posts/{post}/share', [TopicController::class, 'forwardToSocial'])->name('posts.share');

        // Quizzes (IQuizManager - SDD 5.4)
        Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
        Route::get('/quizzes/{quiz}/attempt', [QuizController::class, 'attempt'])->name('quizzes.attempt');
        Route::post('/quizzes/attempts/{attempt}/submit', [QuizController::class, 'submit'])->name('quizzes.submit');
        Route::get('/quizzes/attempts/{attempt}/results', [QuizController::class, 'results'])->name('quizzes.results');

        Route::middleware('role:lecturer,admin')->group(function () {
            Route::get('/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
            Route::post('/quizzes/generate-questions', [QuizController::class, 'generateQuestions'])->name('quizzes.generate');
            Route::post('/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
            Route::post('/quizzes/{quiz}/publish', [QuizController::class, 'publish'])->name('quizzes.publish');
            Route::get('/quizzes/{quiz}/report', [QuizController::class, 'report'])->name('quizzes.report');
        });

        // Analytics (IAnalyticsEngine - SDD 5.6)
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

        // Student Management System: courses, enrollment, attendance, grades
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::post('/courses/{course}/attendance', [CourseController::class, 'markAttendance'])->name('courses.attendance');
        Route::post('/courses/{course}/grades', [CourseController::class, 'addGrade'])->name('courses.grades');

        // Member management (Administrator only - SDD Table 3)
        Route::middleware('role:admin')->group(function () {
            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::post('/members/{user}/warn', [MemberController::class, 'warn'])->name('members.warn');
            Route::post('/members/{user}/blacklist', [MemberController::class, 'blacklist'])->name('members.blacklist');
            Route::post('/members/{user}/reinstate', [MemberController::class, 'reinstate'])->name('members.reinstate');
            Route::post('/members/sweep-inactivity', [MemberController::class, 'sweepInactivity'])->name('members.sweep');
        });
    });
});
