<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\ActivityLog;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_ins_and_failed_attempts_are_logged_with_the_ip(): void
    {
        $user = User::factory()->student()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $this->assertSame(['auth.failed', 'auth.login', 'auth.logout'], ActivityLog::orderBy('id')->pluck('action')->all());
        $failed = ActivityLog::firstWhere('action', 'auth.failed');
        $this->assertNull($failed->user_id);
        $this->assertStringContainsString($user->email, $failed->description);
        $this->assertSame('127.0.0.1', $failed->ip_address);
    }

    public function test_every_step_of_a_lesson_is_logged_with_who_did_it(): void
    {
        $instructor = User::factory()->instructor()->create();
        $student = User::factory()->student()->create();
        $lesson = Lesson::factory()->for($instructor, 'instructor')->create();

        $this->actingAs($student)->post(route('student.book.store', $lesson));
        $this->actingAs($instructor)->patch(route('instructor.lessons.confirm', $lesson));
        $this->actingAs($instructor)->post(route('payments.store', $lesson), ['payment_method' => 'cash']);
        $this->actingAs($instructor)->patch(route('instructor.lessons.cancel', $lesson), ['reason' => 'Flat tyre']);

        $log = ActivityLog::orderBy('id')->get();
        $this->assertSame(['lesson.booked', 'lesson.confirmed', 'payment.recorded', 'lesson.cancelled'], $log->pluck('action')->all());
        $this->assertSame([$student->id, $instructor->id, $instructor->id, $instructor->id], $log->pluck('user_id')->all());
        $this->assertTrue($log->every(fn ($e) => $e->subject_id === $lesson->id));
        $this->assertSame('Flat tyre', $log->last()->properties['reason']);
    }

    public function test_account_changes_are_logged_without_secret_values(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $student), [
            'name' => 'Renamed Student', 'email' => $student->email, 'role' => 'student',
            'is_active' => '1', 'password' => 'new-secret-pass', 'password_confirmation' => 'new-secret-pass',
        ]);
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $student));

        $update = ActivityLog::firstWhere('action', 'user.updated');
        $this->assertSame(['name', 'password'], $update->properties['fields']);
        $this->assertStringNotContainsString('new-secret-pass', ActivityLog::all()->toJson());
        $this->assertTrue(ActivityLog::where('action', 'user.deactivated')->where('subject_id', $student->id)->exists());
    }

    public function test_admin_can_browse_filter_and_export_the_log(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Logged Student']);
        $lesson = Lesson::factory()->create();
        $this->actingAs($student)->post(route('student.book.store', $lesson));
        $this->post('/logout');

        $this->actingAs($admin)->get(route('admin.activity.index'))
            ->assertOk()->assertSee('Logged Student requested');
        $this->actingAs($admin)->get(route('admin.activity.index', ['group' => 'payment']))
            ->assertOk()->assertDontSee('Logged Student requested');
        $this->actingAs($admin)->get(route('admin.users.show', $student))
            ->assertOk()->assertSee('Recent activity')->assertSee('Logged Student requested');

        $csv = $this->actingAs($admin)->get(route('admin.activity.export', ['user_id' => $student->id]))->streamedContent();
        $this->assertStringContainsString('lesson.booked', $csv);

        $this->actingAs($student)->get(route('admin.activity.index'))->assertRedirect(route('student.dashboard'));
    }

    public function test_old_entries_are_pruned(): void
    {
        ActivityLog::create(['action' => 'auth.login', 'description' => 'old'])->forceFill(['created_at' => now()->subDays(200)])->save();
        ActivityLog::create(['action' => 'auth.login', 'description' => 'recent']);

        $this->artisan('activity:prune')->assertSuccessful();

        $this->assertSame(['recent'], ActivityLog::pluck('description')->all());
    }

    public function test_a_broken_log_never_breaks_the_action(): void
    {
        Schema::drop('activity_logs');
        $lesson = Lesson::factory()->create();

        $this->actingAs(User::factory()->student()->create())
            ->post(route('student.book.store', $lesson))
            ->assertSessionHas('success');

        $this->assertSame(LessonStatus::Pending, $lesson->fresh()->status);
    }
}
