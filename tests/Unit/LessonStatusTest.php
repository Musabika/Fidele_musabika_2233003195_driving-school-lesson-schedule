<?php

namespace Tests\Unit;

use App\Enums\LessonStatus;
use App\Enums\LessonType;
use PHPUnit\Framework\TestCase;

class LessonStatusTest extends TestCase
{
    public function test_only_pending_and_confirmed_lessons_are_active(): void
    {
        $this->assertSame([LessonStatus::Pending, LessonStatus::Confirmed], LessonStatus::active());
    }

    public function test_every_status_and_type_has_a_label(): void
    {
        foreach (LessonStatus::cases() as $status) {
            $this->assertNotEmpty($status->label());
            $this->assertNotEmpty($status->color());
        }
        $this->assertCount(count(LessonType::cases()), LessonType::options());
    }
}
