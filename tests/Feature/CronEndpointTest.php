<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_cron_endpoint_requires_the_secret(): void
    {
        config(['services.cron.secret' => 'top-secret']);

        $this->getJson('/api/cron')->assertForbidden();
        $this->withToken('wrong')->getJson('/api/cron')->assertForbidden();
    }

    public function test_the_cron_endpoint_is_closed_when_no_secret_is_configured(): void
    {
        config(['services.cron.secret' => null]);

        $this->withToken('')->getJson('/api/cron')->assertForbidden();
    }

    public function test_the_cron_endpoint_runs_the_scheduled_tasks(): void
    {
        config(['services.cron.secret' => 'top-secret']);

        $lesson = Lesson::factory()->create([
            'status' => LessonStatus::Confirmed,
            'starts_at' => now()->addHours(3),
            'ends_at' => now()->addHours(4),
        ]);

        $this->withToken('top-secret')->getJson('/api/cron')
            ->assertOk()
            ->assertJsonPath('results.lessons:send-reminders.ok', true)
            ->assertJsonPath('results.lessons:expire-requests.ok', true)
            ->assertJsonPath('results.activity:prune.ok', true);

        $this->assertNotNull($lesson->fresh()->reminder_sent_at);

        // Second call the same day does not prune again.
        $this->withToken('top-secret')->getJson('/api/cron')
            ->assertOk()
            ->assertJsonMissingPath('results.activity:prune');
    }
}
