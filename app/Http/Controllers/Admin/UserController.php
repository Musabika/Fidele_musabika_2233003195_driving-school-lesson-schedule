<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Activity;
use App\Support\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = $this->filteredQuery($request)->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'filters' => $request->only(['role', 'status', 'search']),
        ]);
    }

    /** Download the accounts matching the current filters as CSV. */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', User::class);

        return CsvExport::download($this->filteredQuery($request), [
            'User ID' => fn (User $u) => $u->id,
            'Name' => fn (User $u) => $u->name,
            'Email' => fn (User $u) => $u->email,
            'Role' => fn (User $u) => $u->role->label(),
            'Phone' => fn (User $u) => $u->phone,
            'Licence / permit no.' => fn (User $u) => $u->license_number,
            'Active' => fn (User $u) => $u->is_active,
            'Lessons' => fn (User $u) => $u->isInstructor() ? $u->teaching_count : ($u->isStudent() ? $u->booked_count : null),
            'Last login' => fn (User $u) => $u->last_login_at,
            'Created' => fn (User $u) => $u->created_at,
        ], 'users-'.now()->format('Y-m-d').'.csv');
    }

    /** The same filters for the list and the CSV export. */
    private function filteredQuery(Request $request): Builder
    {
        $request->validate([
            'role' => ['nullable', 'in:'.implode(',', array_column(UserRole::cases(), 'value'))],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        return User::query()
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
            ->orderBy('id');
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

        Activity::log('user.created', $request->user()->name." created the {$user->role->value} account of {$user->name}", $user);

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
            // What this person did, plus what was done to their account.
            'activity' => ActivityLog::query()
                ->where(fn ($q) => $q->where('user_id', $user->id)
                    ->orWhere(fn ($q) => $q->where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)))
                ->with(['user', 'subject'])
                ->latest('created_at')->orderByDesc('id')
                ->take(8)->get(),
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

        // Field names only — never the values (passwords, personal data).
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed) {
            Activity::log('user.updated', $request->user()->name." updated {$user->name}'s account (".implode(', ', $changed).')', $user, ['fields' => $changed]);
        }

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

        Activity::log($user->is_active ? 'user.activated' : 'user.deactivated',
            auth()->user()->name.' '.($user->is_active ? 'reactivated' : 'deactivated')." {$user->name}'s account", $user);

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

        Activity::log('user.deleted', auth()->user()->name." deleted the {$user->role->value} account of {$name}", properties: ['email' => $user->email]);

        return redirect()->route('admin.users.index')->with('success', "{$name}'s account was deleted.");
    }
}
