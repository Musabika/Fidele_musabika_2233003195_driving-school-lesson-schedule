<?php

namespace App\Enums;

enum LessonType: string
{
    case Theory = 'theory';
    case Beginner = 'beginner';
    case Parking = 'parking';
    case CityDriving = 'city_driving';
    case Highway = 'highway';
    case NightDriving = 'night_driving';
    case TestPreparation = 'test_preparation';

    public function label(): string
    {
        return match ($this) {
            self::Theory => 'Theory (Highway Code)',
            self::Beginner => 'Beginner Practical',
            self::Parking => 'Parking & Manoeuvres',
            self::CityDriving => 'City Driving',
            self::Highway => 'Highway Driving',
            self::NightDriving => 'Night Driving',
            self::TestPreparation => 'Driving Test Preparation',
        };
    }

    /** Clay palette tone used by the UI for this lesson type. */
    public function color(): string
    {
        return match ($this) {
            self::Theory => 'sky',
            self::Beginner => 'mint',
            self::Parking => 'peach',
            self::CityDriving => 'violet',
            self::Highway => 'pink',
            self::NightDriving => 'slate',
            self::TestPreparation => 'lemon',
        };
    }

    /** Icon name (see resources/views/components/icon.blade.php). */
    public function icon(): string
    {
        return match ($this) {
            self::Theory => 'book',
            self::Beginner => 'steering',
            self::Parking => 'parking',
            self::CityDriving => 'building',
            self::Highway => 'road',
            self::NightDriving => 'moon',
            self::TestPreparation => 'award',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
