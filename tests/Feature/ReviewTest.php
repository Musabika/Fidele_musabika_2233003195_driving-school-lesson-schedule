<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewReceived;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $instructor;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->student()->create(['name' => 'Eric Mugisha']);
        $this->instructor = User::factory()->instructor()->create();
        $this->lesson = Lesson::factory()->for($this->instructor, 'instructor')->at(now()->subDay())
            ->bookedBy($this->student, LessonStatus::Completed)->create();
    }

    public function test_student_reviews_a_completed_lesson_and_the_instructor_is_notified(): void
    {
        Notification::fake();

        $this->actingAs($this->student)
            ->post(route('student.lessons.review', $this->lesson), ['rating' => 5, 'comment' => 'Brilliant'])
            ->assertSessionHas('success');

        $review = Review::sole();
        $this->assertSame(5, $review->rating);
        $this->assertSame($this->instructor->id, $review->instructor_id);
        Notification::assertSentTo($this->instructor, ReviewReceived::class);
    }

    public function test_a_second_submission_updates_the_same_review(): void
    {
        Notification::fake();
        $this->actingAs($this->student)->post(route('student.lessons.review', $this->lesson), ['rating' => 2]);
        $this->actingAs($this->student)->post(route('student.lessons.review', $this->lesson), ['rating' => 4, 'comment' => 'Better than I first thought']);

        $this->assertSame(1, Review::count());
        $this->assertSame(4, Review::sole()->rating);
        Notification::assertSentToTimes($this->instructor, ReviewReceived::class, 1);
    }

    public function test_only_completed_lessons_of_the_student_can_be_reviewed(): void
    {
        $upcoming = Lesson::factory()->for($this->instructor, 'instructor')
            ->bookedBy($this->student, LessonStatus::Confirmed)->create();
        $this->actingAs($this->student)->post(route('student.lessons.review', $upcoming), ['rating' => 5])->assertSessionHas('error');

        $other = User::factory()->student()->create();
        $this->actingAs($other)->post(route('student.lessons.review', $this->lesson), ['rating' => 1])->assertNotFound();

        $this->actingAs($this->student)->post(route('student.lessons.review', $this->lesson), ['rating' => 9])->assertSessionHasErrors('rating');

        $this->assertSame(0, Review::count());
    }

    public function test_instructor_profile_shows_reviews_with_shortened_names(): void
    {
        Review::factory()->forLesson($this->lesson)->create(['rating' => 4, 'comment' => 'Calm and clear']);

        // Viewed by another student: the reviewer's full name must not appear anywhere.
        $this->actingAs(User::factory()->student()->create())->get(route('student.instructors.show', $this->instructor))
            ->assertOk()
            ->assertSee('Calm and clear')
            ->assertSee('Eric M.')
            ->assertDontSee('Eric Mugisha');

        $this->actingAs($this->student)->get(route('student.instructors.show', $this->student))->assertNotFound();
    }

    public function test_titles_are_skipped_in_the_short_author_name(): void
    {
        $this->student->update(['name' => 'Prof. Claudine Uwimana']);

        $review = Review::factory()->forLesson($this->lesson)->create();

        $this->assertSame('Claudine U.', $review->fresh()->authorDisplayName());
    }

    public function test_instructor_sees_their_reviews_and_the_admin_ranking_uses_them(): void
    {
        Review::factory()->forLesson($this->lesson)->create(['rating' => 3, 'comment' => 'Okay lesson']);
        Review::factory()->forLesson(
            Lesson::factory()->for($this->instructor, 'instructor')->at(now()->subDays(2))
                ->bookedBy(User::factory()->student()->create(), LessonStatus::Completed)->create()
        )->create(['rating' => 5]);

        $this->actingAs($this->instructor)->get(route('instructor.reviews.index'))->assertOk()->assertSee('Okay lesson');

        $summary = app(ReviewService::class)->summaryFor($this->instructor);
        $this->assertSame(4.0, $summary['average']);
        $this->assertSame(2, $summary['count']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()->assertSee('4.0');
    }

    public function test_dashboard_prompts_for_a_review_until_it_is_written(): void
    {
        $this->actingAs($this->student)->get(route('student.dashboard'))->assertSee('Leave a review');

        Review::factory()->forLesson($this->lesson)->create();

        $this->actingAs($this->student)->get(route('student.dashboard'))->assertDontSee('Leave a review');
        $this->actingAs($this->student)->get(route('student.lessons.show', $this->lesson))->assertOk()->assertSee('Update review');
    }

    public function test_reviews_over_the_api(): void
    {
        Sanctum::actingAs($this->student);

        $this->postJson("/api/v1/lessons/{$this->lesson->id}/review", ['rating' => 5, 'comment' => 'Top'])
            ->assertOk()
            ->assertJsonPath('data.review.rating', 5);

        $this->getJson("/api/v1/instructors/{$this->instructor->id}/reviews")
            ->assertOk()
            ->assertJsonPath('summary.average', 5)
            ->assertJsonPath('data.0.author', 'Eric M.');

        $this->getJson('/api/v1/instructors')->assertOk()->assertJsonPath('data.0.average_rating', 5);
    }
}
