<?php

namespace App\Providers;

use App\Enums\LessonStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Plain HTML pagination markup (styled in public/css/app.css).
        Paginator::defaultView('pagination::default');
        Paginator::defaultSimpleView('pagination::simple-default');

        // Catch typos in attribute names early during development.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8));

        // Badge counters shown in the sidebar navigation.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with('navCounts', [
                'pending' => $user?->isInstructor()
                    ? $user->teachingLessons()->status(LessonStatus::Pending)->where('starts_at', '>', now())->count()
                    : 0,
                'upcoming' => $user?->isStudent()
                    ? $user->bookedLessons()->status(LessonStatus::active())->where('starts_at', '>', now())->count()
                    : 0,
            ]);
        });
    }
}
