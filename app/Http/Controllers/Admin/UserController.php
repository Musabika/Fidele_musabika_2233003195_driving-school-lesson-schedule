<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $request->validate([
            'role' => ['nullable', 'in:'.implode(',', array_column(UserRole::cases(), 'value'))],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $users = User::query()
            ->when($request->query('role'), fn ($q, $role) => $q->where('role', $role))
            ->when($request->query('status'), fn ($q, $s) => $q->where('is_active', $s === 'active'))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$s}%")
                ->orWhere('email', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")))
            ->withCount([
                'teachingLessons as teaching_count',
                'bookedLessons as booked_count',
            ])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'filters' => $request->only(['role', 'status', 'search']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        $user = new User;
        $user->role = UserRole::tryFrom((string) $request->query('role')) ?? UserRole::Student;

        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User(collect($data)->only(['name', 'email', 'password', 'phone', 'license_number', 'bio'])->all());
        $user->role = UserRole::from($data['role']);
        $user->is_active = $data['is_active'];
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('admin.users.show', $user)->with('success', "{$user->role->label()} account for {$user->name} created.");
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $lessons = ($user->isInstructor() ? $user->teachingLessons()->with('student') : $user->bookedLessons()->with('instructor'))
            ->orderByDesc('starts_at')
            ->paginate(10);

        $base = $user->isInstructor() ? $user->teachingLessons() : $user->bookedLessons();

        return view('admin.users.show', [
            'user' => $user,
            'lessons' => $lessons,
            'stats' => [
                'completed' => (clone $base)->status(LessonStatus::Completed)->count(),
                'upcoming' => (clone $base)->status(LessonStatus::active())->where('starts_at', '>', now())->count(),
                'cancelled' => (clone $base)->status(LessonStatus::Cancelled)->count(),
                // Instructors: average student review. Students: average skill rating from instructors.
                'rating' => $user->isInstructor()
                    ? $user->receivedReviews()->avg('rating')
                    : (clone $base)->whereNotNull('rating')->avg('rating'),
            ],
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $newRole = UserRole::from($data['role']);

        if ($newRole !== $user->role) {
            Gate::authorize('changeRole', $user);
            $user->role = $newRole;
        }

        if ($data['is_active'] !== $user->is_active) {
            Gate::authorize('toggleActive', $user);
            $user->is_active = $data['is_active'];
        }

        $user->fill(collect($data)->except(['role', 'is_active', 'password'])->all());

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('admin.users.show', $user)->with('success', 'Account updated.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete(); // sign the user out of every API client
        }

        return back()->with('success', $user->is_active
            ? "{$user->name} can log in again."
            : "{$user->name} has been deactivated and can no longer log in.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "{$name}'s account was deleted.");
    }
}
