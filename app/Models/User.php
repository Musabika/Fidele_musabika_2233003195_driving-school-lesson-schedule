<?php

namespace App\Models;

use App\Enums\LessonStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Note: "role" is intentionally NOT mass assignable, so it can never be
     * changed through a profile update request.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'license_number',
        'bio',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'is_active' => true,
    ];

    /* ----------------------------------------------------------------- */
    /* Roles */
    /* ----------------------------------------------------------------- */

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function isInstructor(): bool
    {
        return $this->role === UserRole::Instructor;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function hasRole(UserRole|string $role): bool
    {
        $role = $role instanceof UserRole ? $role : UserRole::from($role);

        return $this->role === $role;
    }

    public function scopeInstructors(Builder $query): Builder
    {
        return $query->where('role', UserRole::Instructor);
    }

    public function scopeStudents(Builder $query): Builder
    {
        return $query->where('role', UserRole::Student);
    }

    /* ----------------------------------------------------------------- */
    /* Relationships */
    /* ----------------------------------------------------------------- */

    /** Lessons this user teaches (instructor). */
    public function teachingLessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'instructor_id');
    }

    /** Lessons this user has booked (student). */
    public function bookedLessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'student_id');
    }

    /** Reviews students wrote about this instructor. */
    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'instructor_id');
    }

    /** Reviews this student wrote. */
    public function writtenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'student_id');
    }

    /* ----------------------------------------------------------------- */
    /* Student progress */
    /* ----------------------------------------------------------------- */

    /**
     * @return array{completed:int, upcoming:int, hours:float, average_rating:float|null}
     */
    public function progressSummary(): array
    {
        $completed = $this->bookedLessons()->where('status', LessonStatus::Completed)->get();

        return [
            'completed' => $completed->count(),
            'upcoming' => $this->bookedLessons()->upcoming()->whereIn('status', LessonStatus::active())->count(),
            'hours' => round($completed->sum(fn (Lesson $l) => $l->durationInMinutes()) / 60, 1),
            'average_rating' => $completed->whereNotNull('rating')->avg('rating')
                ? round($completed->whereNotNull('rating')->avg('rating'), 1)
                : null,
        ];
    }
}
