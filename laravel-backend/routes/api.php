<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OnboardController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Core REST API Endpoint Specifications - SDD Appendix B
|--------------------------------------------------------------------------
| Consumed by the Java Desktop Client (ApiClient.java) via JWT/Sanctum
| bearer tokens, per Appendix C's authentication protocol flow.
*/

Route::post('/register', [RegisterController::class, 'apiRegister']);
Route::post('/login', [LoginController::class, 'apiLogin']);
Route::post('/password/forgot', [ForgotPasswordController::class, 'apiForgot']);
Route::post('/password/reset', [ForgotPasswordController::class, 'apiReset']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/onboard', [OnboardController::class, 'apiDecide']);
    Route::post('/logout', [LoginController::class, 'apiLogout']);

    Route::middleware('not.blacklisted')->group(function () {
        Route::get('/dashboard/summary', [DashboardController::class, 'apiSummary']);

        Route::post('/topics/create', [TopicController::class, 'store']);
        Route::get('/topics/{topic}/filter', [TopicController::class, 'apiFilter']);
        Route::get('/topics/{topic}/export', [TopicController::class, 'exportToPdf']);
        Route::post('/topics/{topic}/posts', [TopicController::class, 'storePost']);
        Route::post('/posts/{post}/share', [TopicController::class, 'forwardToSocial']);

        Route::post('/quizzes', [QuizController::class, 'store']);
        Route::post('/quizzes/{quiz}/publish', [QuizController::class, 'publish']);
        Route::post('/quizzes/attempts/{attempt}/submit', [QuizController::class, 'submit']);
        Route::get('/quizzes/{quiz}/report', [QuizController::class, 'report']);

        Route::get('/groups/{group}/stats', [AnalyticsController::class, 'apiGroupStats']);

        Route::post('/sync/reconnect', [SyncController::class, 'reconnect']);
        Route::post('/sync/save-offline', [SyncController::class, 'saveOffline']);
    });
});

Route::middleware('auth:sanctum')->get('/user', fn (\Illuminate\Http\Request $r) => $r->user());
