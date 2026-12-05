<?php

namespace Database\Seeders;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data. Every account uses the password "password".
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'School Administrator',
            'email' => 'admin@school.test',
        ]);

        $instructor = User::factory()->instructor()->create([
            'name' => 'Jean Claude Habimana',
            'email' => 'instructor@school.test',
        ]);
        $instructor2 = User::factory()->instructor()->create([
            'name' => 'Aline Uwase',
            'email' => 'aline@school.test',
        ]);

        $student = User::factory()->student()->create([
            'name' => 'Eric Mugisha',
            'email' => 'student@school.test',
        ]);
        $otherStudents = User::factory()->student()->count(4)->create();

        foreach ([$instructor, $instructor2] as $teacher) {
            // Two weeks of open slots: weekdays at 08:00, 10:00 and 14:00.
            for ($day = 1; $day <= 14; $day++) {
                $date = now()->addDays($day);
                if ($date->isWeekend()) {
                    continue;
                }
                foreach ([8, 10, 14] as $hour) {
                    Lesson::factory()->for($teacher, 'instructor')
                        ->at($date->copy()->setTime($hour, 0), 60)
                        ->create();
                }
            }
        }

        // The demo student's history and upcoming bookings.
        $history = [
            [LessonType::Theory, 5, 4, 'Good understanding of road signs. Review roundabout priority rules.'],
            [LessonType::Beginner, 3, 3, 'Clutch control improving. Keep practising hill starts.'],
            [LessonType::Parking, 1, 4, 'Reverse parking was excellent; parallel parking needs work.'],
        ];
        $ericLessons = [];
        foreach ($history as [$type, $daysAgo, $rating, $feedback]) {
            $lesson = Lesson::factory()->for($instructor, 'instructor')
                ->at(now()->subDays($daysAgo)->setTime(9, 0), 60)
                ->bookedBy($student, LessonStatus::Completed)
                ->create(['type' => $type]);
            $lesson->forceFill([
                'instructor_feedback' => $feedback, 'rating' => $rating, 'completed_at' => $lesson->ends_at,
                // Eric paid his first two lessons; the latest one is still unpaid.
                'paid_at' => count($ericLessons) < 2 ? $lesson->ends_at : null,
                'payment_method' => count($ericLessons) < 2 ? ['cash', 'mobile_money'][count($ericLessons)] : null,
                'payment_recorded_by' => count($ericLessons) < 2 ? $instructor->id : null,
            ])->save();
            $ericLessons[] = $lesson;
        }

        // Eric reviewed his two oldest lessons; the latest one is still waiting
        // for a review (shows the "leave a review" prompt on his dashboard).
        Review::factory()->forLesson($ericLessons[0])->create(['rating' => 5, 'comment' => 'Jean Claude explains the Highway Code in a really simple way.']);
        Review::factory()->forLesson($ericLessons[1])->create(['rating' => 4, 'comment' => 'Patient with my clutch control. Very calm instructor.']);

        // Past lessons of other students with reviews, so both instructors have a profile.
        foreach ([$instructor, $instructor2] as $teacher) {
            foreach ([6, 8, 10] as $daysAgo) {
                $lesson = Lesson::factory()->for($teacher, 'instructor')
                    ->at(now()->subDays($daysAgo)->setTime(14, 0), 60)
                    ->bookedBy($otherStudents->random(), LessonStatus::Completed)
                    ->create();
                $lesson->forceFill([
                    'instructor_feedback' => 'Good session, keep practising.', 'rating' => 4, 'completed_at' => $lesson->ends_at,
                    'paid_at' => $lesson->ends_at, 'payment_method' => 'mobile_money', 'payment_recorded_by' => $teacher->id,
                ])->save();
                Review::factory()->forLesson($lesson)->create();
            }
        }

        // A booking waiting for confirmation + one already confirmed.
        $instructor->teachingLessons()->bookable()->orderBy('starts_at')->take(2)->get()
            ->each(function (Lesson $lesson, int $i) use ($student) {
                $lesson->forceFill([
                    'student_id' => $student->id,
                    'status' => $i === 0 ? LessonStatus::Confirmed : LessonStatus::Pending,
                    'booked_at' => now(),
                    'confirmed_at' => $i === 0 ? now() : null,
                    'student_notes' => $i === 0 ? null : 'I would like to practise roundabouts please.',
                ])->save();
            });

        // A few requests from other students so the instructor has work to do.
        $instructor->teachingLessons()->bookable()->inRandomOrder()->take(3)->get()
            ->each(fn (Lesson $lesson) => $lesson->forceFill([
                'student_id' => $otherStudents->random()->id,
                'status' => LessonStatus::Pending,
                'booked_at' => now(),
            ])->save());
    }
}
