<?php

namespace App\Enums;

enum FaqGroup: string
{
    case General = 'general';
    case Tours = 'tours';
    case Rentals = 'rentals';
    case Lessons = 'lessons';
    case Booking = 'booking';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::General => 'General',
            self::Tours => 'Tours',
            self::Rentals => 'Motorbike Rentals',
            self::Lessons => 'Riding Lessons',
            self::Booking => 'Booking & Safety',
        };
    }
}
