<?php

namespace App\Support;

use App\Enums\AdminRole;
use App\Models\User;
use App\Services\SiteSettings;

class NotificationRecipients
{
    public function __construct(private readonly SiteSettings $siteSettings) {}

    /** @return list<string> */
    public function adminRecipients(): array
    {
        $candidates = config('notifications.admin_recipients', []);

        if ($candidates === []) {
            $contactEmail = $this->siteSettings->group('contact')['email'] ?? null;
            if (is_string($contactEmail) && trim($contactEmail) !== '') {
                $candidates = [$contactEmail];
            }
        }

        if ($candidates === []) {
            $candidates = User::query()
                ->where('is_active', true)
                ->where('admin_role', AdminRole::Owner->value)
                ->pluck('email')
                ->all();
        }

        $validated = [];
        foreach ($candidates as $candidate) {
            $clean = self::sanitizeEmail(is_string($candidate) ? $candidate : null);
            if ($clean !== null) {
                $validated[] = $clean;
            }
        }

        return array_values(array_unique($validated));
    }

    public function siteReplyTo(): ?string
    {
        $contactEmail = $this->siteSettings->group('contact')['email'] ?? null;
        $cleanContact = self::sanitizeEmail(is_string($contactEmail) ? $contactEmail : null);
        if ($cleanContact !== null) {
            return $cleanContact;
        }

        $fromAddress = config('mail.from.address');

        return self::sanitizeEmail(is_string($fromAddress) ? $fromAddress : null);
    }

    public static function sanitizeEmail(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        if (str_contains($value, "\r") || str_contains($value, "\n")) {
            return null;
        }

        $trimmed = strtolower(trim($value));
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $trimmed;
    }

    public static function sanitizeHeaderName(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $clean = trim(str_replace(["\r", "\n"], ' ', strip_tags($value)));

        return $clean !== '' ? $clean : null;
    }
}
