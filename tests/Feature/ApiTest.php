<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_login_return_a_bearer_token(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Api Student',
            'email' => 'api@example.com',
            'role' => 'student',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'role']]);

        $token = $this->postJson('/api/v1/login', ['email' => 'api@example.com', 'password' => 'password123'])
            ->assertOk()
            ->json('token');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'api@example.com')
            ->assertJsonPath('data.role', 'student');
    }

    public function test_protected_endpoints_require_a_token(): void
    {
        $this->getJson('/api/v1/lessons')->assertUnauthorized();
    }

    public function test_full_booking_flow_over_the_api(): void
    {
        $instructor = User::factory()->instructor()->create();
        $student = User::factory()->student()->create();

        // 1. Instructor publishes a slot.
        Sanctum::actingAs($instructor);
        $lessonId = $this->postJson('/api/v1/lessons', [
            'type' => 'highway',
            'starts_at' => now()->addDays(5)->setTime(14, 0)->toDateTimeString(),
            'duration_minutes' => 90,
            'location' => 'Kigali Convention Centre',
        ])->assertCreated()->json('data.0.id');

        // 2. Student finds and books it.
        Sanctum::actingAs($student);
        $this->getJson('/api/v1/lessons/available')->assertOk()->assertJsonPath('data.0.id', $lessonId);
        $this->postJson("/api/v1/lessons/{$lessonId}/book", ['notes' => 'First highway lesson'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        // 3. A student cannot confirm their own booking.
        $this->postJson("/api/v1/lessons/{$lessonId}/confirm")->assertForbidden();

        // 4. Instructor confirms.
        Sanctum::actingAs($instructor);
        $this->postJson("/api/v1/lessons/{$lessonId}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.student.id', $student->id);

        // 5. Student sees it in their lessons.
        Sanctum::actingAs($student);
        $this->getJson('/api/v1/lessons')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('progress.upcoming', 1);
    }

    public function test_scheduling_conflicts_return_422(): void
    {
        $instructor = User::factory()->instructor()->create();
        $start = now()->addDays(2)->setTime(9, 0);
        Lesson::factory()->for($instructor, 'instructor')->at($start)->create();

        Sanctum::actingAs($instructor);
        $this->postJson('/api/v1/lessons', [
            'type' => 'theory',
            'starts_at' => $start->toDateTimeString(),
            'duration_minutes' => 60,
            'location' => 'Office',
        ])->assertUnprocessable()->assertJsonStructure(['message']);
    }

    public function test_validation_errors_are_returned_as_json(): void
    {
        Sanctum::actingAs(User::factory()->instructor()->create());

        $this->postJson('/api/v1/lessons', ['type' => 'flying'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'starts_at', 'duration_minutes', 'location']);
    }

    public function test_students_cannot_create_lessons(): void
    {
        Sanctum::actingAs(User::factory()->student()->create());

        $this->postJson('/api/v1/lessons', [])->assertForbidden();
    }

    public function test_instructor_completes_a_past_lesson(): void
    {
        $instructor = User::factory()->instructor()->create();
        $lesson = Lesson::factory()->for($instructor, 'instructor')->at(now()->subHour())
            ->bookedBy(User::factory()->student()->create(), LessonStatus::Confirmed)->create();

        Sanctum::actingAs($instructor);
        $this->postJson("/api/v1/lessons/{$lesson->id}/complete", ['feedback' => 'Smooth lane changes', 'rating' => 5])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.rating', 5);
    }
}
