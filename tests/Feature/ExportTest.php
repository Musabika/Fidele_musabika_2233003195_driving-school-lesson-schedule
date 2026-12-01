<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_exports_filtered_lessons_as_csv(): void
    {
        $instructor = User::factory()->instructor()->create(['name' => 'Kept Instructor']);
        Lesson::factory()->for($instructor, 'instructor')->create(['location' => 'Kept Place']);
        Lesson::factory()->create(['location' => 'Filtered Out Place']);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.lessons.export', ['instructor_id' => $instructor->id]));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=lessons-', $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('"Lesson ID",Date,Start,End', $csv);
        $this->assertStringContainsString('Kept Place', $csv);
        $this->assertStringNotContainsString('Filtered Out Place', $csv);
    }

    public function test_csv_cells_cannot_inject_spreadsheet_formulas(): void
    {
        Lesson::factory()->create(['location' => '=HYPERLINK("http://evil.example","click")']);

        $csv = $this->actingAs(User::factory()->admin()->create())->get(route('admin.lessons.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_instructor_exports_only_their_own_lessons(): void
    {
        $instructor = User::factory()->instructor()->create();
        Lesson::factory()->for($instructor, 'instructor')->create(['location' => 'Mine']);
        Lesson::factory()->create(['location' => 'Someone Else']);

        $csv = $this->actingAs($instructor)->get(route('instructor.lessons.export', ['when' => 'all']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Mine', $csv);
        $this->assertStringNotContainsString('Someone Else', $csv);
    }

    public function test_admin_exports_users_and_others_cannot(): void
    {
        User::factory()->student()->create(['email' => 'csv.student@example.com']);

        $csv = $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.export', ['role' => 'student']))->streamedContent();
        $this->assertStringContainsString('csv.student@example.com', $csv);

        $this->actingAs(User::factory()->instructor()->create())->get(route('admin.users.export'))->assertRedirect();
    }

    public function test_lesson_ics_download_is_valid_and_private(): void
    {
        $student = User::factory()->student()->create();
        $lesson = Lesson::factory()->bookedBy($student, LessonStatus::Confirmed)->create(['location' => 'Remera, Kigali']);

        $response = $this->actingAs($student)->get(route('calendar.lesson', $lesson));
        $response->assertOk()->assertHeader('content-type', 'text/calendar; charset=utf-8');

        $ics = $response->getContent();
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString("UID:lesson-{$lesson->id}@", $ics);
        $this->assertStringContainsString('DTSTART:'.$lesson->starts_at->utc()->format('Ymd\THis\Z'), $ics);
        $this->assertStringContainsString('LOCATION:Remera\, Kigali', $ics);
        $this->assertStringContainsString('STATUS:CONFIRMED', $ics);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $ics);
        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line), "Line too long: {$line}");
        }

        $this->actingAs(User::factory()->student()->create())->get(route('calendar.lesson', $lesson))->assertNotFound();
    }

    public function test_personal_feed_works_with_the_token_only_and_can_be_reset(): void
    {
        $student = User::factory()->student()->create();
        Lesson::factory()->bookedBy($student, LessonStatus::Confirmed)->create();
        Lesson::factory()->bookedBy(User::factory()->student()->create(), LessonStatus::Confirmed)->create();

        $this->actingAs($student)->post(route('calendar.reset-token'))->assertSessionHas('success');
        $token = $student->fresh()->calendar_token;
        $this->assertSame(48, strlen($token));

        auth()->logout();
        $ics = $this->get(route('calendar.feed', $token))->assertOk()->getContent();
        $this->assertSame(1, substr_count($ics, 'BEGIN:VEVENT'));

        // Resetting invalidates the old link.
        $this->actingAs($student)->post(route('calendar.reset-token'));
        auth()->logout();
        $this->get(route('calendar.feed', $token))->assertNotFound();
        $this->get('/calendar/feed/'.str_repeat('x', 48).'.ics')->assertNotFound();
    }

    public function test_feed_of_a_deactivated_user_stops_working(): void
    {
        $student = User::factory()->student()->create();
        $student->forceFill(['calendar_token' => str_repeat('a', 48), 'is_active' => false])->save();

        $this->get(route('calendar.feed', str_repeat('a', 48)))->assertNotFound();
    }

    public function test_pages_show_the_export_buttons(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('student.lessons.index'))->assertSee('Add to calendar');
        $this->actingAs($student)->get(route('profile.edit'))->assertSee('Calendar sync');
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.lessons.index'))->assertSee('Export CSV');
    }
}
