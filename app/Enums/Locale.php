<?php

namespace App\Enums;

enum Locale: string
{
    case English = 'en';
    case Vietnamese = 'vi';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
