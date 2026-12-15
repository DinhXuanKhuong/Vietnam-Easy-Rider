<?php

namespace App\Enums;

enum PageKey: string
{
    case Home = 'home';
    case About = 'about';
    case Contact = 'contact';
    case Terms = 'terms';
    case Privacy = 'privacy';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Home',
            self::About => 'About Us',
            self::Contact => 'Contact',
            self::Terms => 'Terms & Conditions',
            self::Privacy => 'Privacy Policy',
        };
    }
}
