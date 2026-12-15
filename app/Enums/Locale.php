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

    public function alternate(): self
    {
        return $this === self::English ? self::Vietnamese : self::English;
    }

    public function contactPage(): string
    {
        return $this === self::English ? 'contact' : 'lien-he';
    }
}
