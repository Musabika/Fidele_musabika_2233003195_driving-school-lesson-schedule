<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_lands_on_the_admin_dashboard_and_every_admin_page_renders(): void
    {
        $instructor = User::factory()->instructor()->create();
        $student = User::factory()->student()->create();
        $lesson = Lesson::factory()->for($instructor, 'instructor')->bookedBy($student)->create();

        $this->actingAs($this->admin);
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Lesson slots')->assertSee($instructor->name);
        $this->get(route('admin.users.index'))->assertOk()->assertSee($student->email);
        $this->get(route('admin.users.index', ['role' => 'instructor', 'status' => 'active', 'search' => $instructor->name]))->assertOk()->assertSee($instructor->name);
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.users.show', $instructor))->assertOk();
        $this->get(route('admin.users.show', $this->admin))->assertOk();
        $this->get(route('admin.users.edit', $student))->assertOk();
        $this->get(route('admin.lessons.index'))->assertOk()->assertSee($student->name);
        $this->get(route('admin.lessons.show', $lesson))->assertOk();
    }

    public function test_other_roles_cannot_use_the_admin_area(): void
    {
        $student = User::factory()->student()->create();
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($student)->get(route('admin.dashboard'))->assertRedirect(route('student.dashboard'));
        $this->actingAs($instructor)->get(route('admin.users.index'))->assertRedirect(route('instructor.dashboard'));
        $this->actingAs($instructor)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_nobody_can_register_as_an_admin(): void
    {
        $payload = ['name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'admin', 'password' => 'password123', 'password_confirmation' => 'password123'];

        $this->post('/register', $payload)->assertSessionHasErrors('role');
        $this->postJson('/api/v1/register', $payload)->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_admin_creates_an_instructor_account(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New Instructor',
            'email' => 'new.instructor@example.com',
            'role' => 'instructor',
            'license_number' => 'INS-99999',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $user = User::firstWhere('email', 'new.instructor@example.com');
        $this->assertSame(UserRole::Instructor, $user->role);
        $this->assertTrue($user->is_active);

        $this->post('/logout');
        $this->post('/login', ['email' => 'new.instructor@example.com', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_deactivated_users_cannot_log_in_and_are_signed_out(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.toggle-active', $student))->assertSessionHas('success');
        $this->assertFalse($student->fresh()->is_active);

        // Already signed in somewhere: kicked out on the next request.
        $this->actingAs($student->fresh())->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Fresh login attempts are refused on the web and the API.
        $this->post('/login', ['email' => $student->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->postJson('/api/v1/login', ['email' => $student->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_api_tokens_of_deactivated_users_stop_working(): void
    {
        $student = User::factory()->student()->create();
        $token = $student->createToken('phone')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();

        $student->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.toggle-active', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');

        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'student',
            'is_active' => '1',
        ]);

        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_users_with_lesson_history_are_deactivated_not_deleted(): void
    {
        $instructor = User::factory()->instructor()->create();
        Lesson::factory()->for($instructor, 'instructor')->create();
        $fresh = User::factory()->student()->create();

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $instructor))->assertSessionHas('error');
        $this->assertModelExists($instructor);

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $fresh))->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($fresh);
    }

    public function test_slots_of_a_deactivated_instructor_cannot_be_booked(): void
    {
        $instructor = User::factory()->instructor()->inactive()->create();
        $lesson = Lesson::factory()->for($instructor, 'instructor')->create(['location' => 'Hidden Place']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('student.book.index'))->assertDontSee('Hidden Place');
        $this->actingAs($student)->post(route('student.book.store', $lesson))->assertSessionHas('error');
        $this->assertNull($lesson->fresh()->student_id);
    }

    public function test_admin_can_cancel_any_upcoming_lesson_with_a_reason(): void
    {
        $lesson = Lesson::factory()->bookedBy(User::factory()->student()->create(), LessonStatus::Confirmed)->create();

        $this->actingAs($this->admin)->patch(route('admin.lessons.cancel', $lesson))->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->patch(route('admin.lessons.cancel', $lesson), ['reason' => 'Public holiday'])->assertSessionHas('success');

        $lesson->refresh();
        $this->assertSame(LessonStatus::Cancelled, $lesson->status);
        $this->assertSame($this->admin->id, $lesson->cancelled_by);
    }

    public function test_admin_api_sees_school_wide_figures(): void
    {
        Lesson::factory()->count(3)->create();
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('overview.instructors', 3)
            ->assertJsonCount(14, 'slots_next_14_days');
        $this->getJson('/api/v1/lessons')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'Office Manager', '--email' => 'office@example.com'])
            ->expectsQuestion('Password (min. 8 characters)', 'password123')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('email', 'office@example.com')->isAdmin());
    }
}
