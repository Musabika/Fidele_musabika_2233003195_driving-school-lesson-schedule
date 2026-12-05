<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CalendarExportController;
use App\Http\Controllers\Instructor;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/* ---------------------------------------------------------------------- */
/* Guests */
/* ---------------------------------------------------------------------- */
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

// Personal calendar feed for Google Calendar / Outlook: the secret token is the credential.
Route::get('calendar/feed/{token}.ics', [CalendarExportController::class, 'feed'])
    ->where('token', '[A-Za-z0-9]{40,64}')
    ->middleware('throttle:60,1')
    ->name('calendar.feed');

/* ---------------------------------------------------------------------- */
/* Authenticated users */
/* ---------------------------------------------------------------------- */
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Sends each user to the dashboard of their role.
    Route::get('dashboard', fn () => redirect()->route(auth()->user()->role->dashboardRoute()))->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('read-all', 'readAll')->name('read-all');
        Route::delete('read', 'destroyRead')->name('destroy-read');
        Route::get('{id}', 'open')->whereUuid('id')->name('open');
    });

    // Payments: recorded by the lesson's instructor or the office; receipts for the student.
    Route::post('lessons/{lesson}/payment', [PaymentController::class, 'store'])->name('payments.store');
    Route::delete('lessons/{lesson}/payment', [PaymentController::class, 'destroy'])->name('payments.destroy');
    Route::get('receipts/{lesson}', [PaymentController::class, 'receipt'])->name('payments.receipt');

    // Calendar (.ics) downloads and the personal subscription link.
    Route::controller(CalendarExportController::class)->prefix('calendar')->name('calendar.')->group(function () {
        Route::get('my-lessons.ics', 'mine')->name('mine');
        Route::get('lessons/{lesson}.ics', 'lesson')->name('lesson');
        Route::post('token', 'resetToken')->name('reset-token');
    });

    /* ---------------- Instructor area ---------------- */
    Route::middleware('role:instructor')->prefix('instructor')->name('instructor.')->group(function () {
        Route::get('dashboard', Instructor\DashboardController::class)->name('dashboard');
        Route::get('calendar', Instructor\CalendarController::class)->name('calendar');
        Route::get('export/lessons.csv', [Instructor\LessonController::class, 'export'])->name('lessons.export');
        Route::get('slots/bulk', [Instructor\BulkLessonController::class, 'create'])->name('lessons.bulk');
        Route::post('slots/bulk', [Instructor\BulkLessonController::class, 'store'])->name('lessons.bulk.store');

        Route::resource('lessons', Instructor\LessonController::class);
        Route::controller(Instructor\LessonController::class)->prefix('lessons/{lesson}')->name('lessons.')->group(function () {
            Route::patch('confirm', 'confirm')->name('confirm');
            Route::patch('reject', 'reject')->name('reject');
            Route::patch('cancel', 'cancel')->name('cancel');
            Route::patch('complete', 'complete')->name('complete');
        });

        Route::get('students', [Instructor\StudentController::class, 'index'])->name('students.index');
        Route::get('students/{student}', [Instructor\StudentController::class, 'show'])->name('students.show');
        Route::get('reviews', [Instructor\ReviewController::class, 'index'])->name('reviews.index');
    });

    /* ---------------- Student area ---------------- */
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('dashboard', Student\DashboardController::class)->name('dashboard');

        Route::get('book', [Student\BookingController::class, 'index'])->name('book.index');
        Route::post('book/{lesson}', [Student\BookingController::class, 'store'])->name('book.store');

        Route::get('lessons', [Student\LessonController::class, 'index'])->name('lessons.index');
        Route::get('lessons/{lesson}', [Student\LessonController::class, 'show'])->name('lessons.show');
        Route::patch('lessons/{lesson}/cancel', [Student\LessonController::class, 'cancel'])->name('lessons.cancel');
        Route::post('lessons/{lesson}/review', [Student\ReviewController::class, 'store'])->name('lessons.review');
        Route::get('lessons/{lesson}/reschedule', [Student\RescheduleController::class, 'create'])->name('lessons.reschedule');
        Route::post('lessons/{lesson}/reschedule/{slot}', [Student\RescheduleController::class, 'store'])->name('lessons.reschedule.store');

        Route::get('instructors/{instructor}', [Student\InstructorController::class, 'show'])->name('instructors.show');
        Route::get('payments', [PaymentController::class, 'index'])->name('payments');
    });

    /* ---------------- Admin area ---------------- */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::get('export/lessons.csv', [Admin\LessonController::class, 'export'])->name('lessons.export');
        Route::get('export/users.csv', [Admin\UserController::class, 'export'])->name('users.export');
        Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity.index');
        Route::get('export/activity.csv', [Admin\ActivityController::class, 'export'])->name('activity.export');

        Route::resource('users', Admin\UserController::class);
        Route::patch('users/{user}/toggle-active', [Admin\UserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('lessons', [Admin\LessonController::class, 'index'])->name('lessons.index');
        Route::get('lessons/{lesson}', [Admin\LessonController::class, 'show'])->name('lessons.show');
        Route::patch('lessons/{lesson}/cancel', [Admin\LessonController::class, 'cancel'])->name('lessons.cancel');
    });
});
