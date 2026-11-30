<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_can_register_and_lands_on_the_student_dashboard(): void
    {
        $this->post('/register', [
            'name' => 'Alice Student',
            'email' => 'alice@example.com',
            'role' => 'student',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame(UserRole::Student, User::firstWhere('email', 'alice@example.com')->role);

        $this->get(route('dashboard'))->assertRedirect(route('student.dashboard'));
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Lessons completed');
    }

    public function test_an_instructor_must_provide_a_licence_number(): void
    {
        $this->post('/register', [
            'name' => 'Bob Instructor',
            'email' => 'bob@example.com',
            'role' => 'instructor',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('license_number');

        $this->assertGuest();
    }

    public function test_the_role_cannot_be_an_arbitrary_value(): void
    {
        $this->post('/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');
    }

    public function test_users_can_log_in_and_out(): void
    {
        $user = User::factory()->instructor()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_each_role_is_kept_out_of_the_other_roles_area(): void
    {
        $student = User::factory()->student()->create();
        $instructor = User::factory()->instructor()->create();

        // Pages: sent back to their own dashboard.
        $this->actingAs($student)->get(route('instructor.dashboard'))->assertRedirect(route('student.dashboard'));
        $this->actingAs($student)->get(route('instructor.lessons.create'))->assertRedirect(route('student.dashboard'));
        $this->actingAs($instructor)->get(route('student.book.index'))->assertRedirect(route('instructor.dashboard'));

        // Actions: refused outright.
        $lesson = Lesson::factory()->create();
        $this->actingAs($instructor)->post(route('student.book.store', $lesson))->assertForbidden();
        $this->actingAs($student)->post(route('instructor.lessons.store'), [])->assertForbidden();
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Book driving lessons');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
    }

    public function test_profile_update_cannot_change_the_role(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->put(route('profile.update'), [
            'name' => 'New Name',
            'email' => $student->email,
            'role' => 'instructor',
        ])->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('New Name', $student->name);
        $this->assertTrue($student->isStudent());
    }
}
