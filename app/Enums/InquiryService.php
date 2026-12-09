<?php

namespace App\Enums;

enum InquiryService: string
{
    case Tours = 'tours';
    case Hire = 'hire';
    case Lessons = 'lessons';
    case General = 'general';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
