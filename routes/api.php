<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\LessonController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\CronController;
use Illuminate\Support\Facades\Route;

/*
| REST API (token based, Laravel Sanctum). All routes are prefixed with /api/v1.
| Send the token as:  Authorization: Bearer <token>   and   Accept: application/json
*/
Route::prefix('v1')->name('api.')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('instructors', [DashboardController::class, 'instructors'])->name('instructors');
        Route::get('instructors/{instructor}/reviews', [DashboardController::class, 'reviews'])->name('instructors.reviews');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');

        // Shared by both roles (results are scoped to the current user).
        Route::get('lessons', [LessonController::class, 'index'])->name('lessons.index');
        Route::get('lessons/available', [LessonController::class, 'available'])->name('lessons.available');
        Route::get('lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
        Route::post('lessons/{lesson}/cancel', [LessonController::class, 'cancel'])->name('lessons.cancel');

        Route::middleware('role:instructor')->group(function () {
            Route::post('lessons', [LessonController::class, 'store'])->name('lessons.store');
            Route::put('lessons/{lesson}', [LessonController::class, 'update'])->name('lessons.update');
            Route::delete('lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');
            Route::post('lessons/{lesson}/confirm', [LessonController::class, 'confirm'])->name('lessons.confirm');
            Route::post('lessons/{lesson}/reject', [LessonController::class, 'reject'])->name('lessons.reject');
            Route::post('lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');
        });

        Route::middleware('role:student')->group(function () {
            Route::post('lessons/{lesson}/book', [LessonController::class, 'book'])->name('lessons.book');
            Route::post('lessons/{lesson}/review', [LessonController::class, 'review'])->name('lessons.review');
            Route::post('lessons/{lesson}/reschedule', [LessonController::class, 'reschedule'])->name('lessons.reschedule');
        });
    });
});

/*
| Scheduled tasks for hosts without a cron daemon (e.g. Vercel).
| GET /api/cron with  Authorization: Bearer <CRON_SECRET>
*/
Route::get('cron', CronController::class)->middleware('throttle:30,1')->name('cron');
