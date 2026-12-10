<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Confirmed, self::Declined, self::Cancelled], true);
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::New => in_array($target, [self::Contacted, self::Declined, self::Cancelled], true),
            self::Contacted => in_array($target, [self::Confirmed, self::Declined, self::Cancelled], true),
            self::Confirmed, self::Declined, self::Cancelled => $target === self::Contacted,
        };
    }

    public function requiresReasonTo(self $target): bool
    {
        return $this->isTerminal() && $target === self::Contacted;
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Confirmed => 'Confirmed',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'warning',
            self::Confirmed => 'success',
            self::Declined => 'danger',
            self::Cancelled => 'gray',
        };
    }
}
