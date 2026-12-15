<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class RedactPiiProcessor implements ProcessorInterface
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
        'authorization',
        'cookie',
        'set-cookie',
        'email',
        'guest_email',
        'phone',
        'guest_phone',
        'guest_name',
        'ip',
        'ip_address',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redactString($record->message),
            context: $this->redactArray($record->context),
            extra: $this->redactArray($record->extra),
        );
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function redactArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $sanitized[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->redactArray($value);
            } elseif (is_string($value)) {
                $sanitized[$key] = $this->redactString($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(trim($key));
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalized === $sensitive || str_contains($normalized, $sensitive)) {
                return true;
            }
        }

        return false;
    }

    public function redactString(string $value): string
    {
        // Redact email addresses
        $value = (string) preg_replace(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            '[redacted-email]',
            $value,
        );

        // Redact international phone numbers (+CC ...) and Vietnamese mobile numbers (03/05/07/08/09...)
        $value = (string) preg_replace(
            '/(?<!\d)(?:\+\d{1,3}[\s.\-]?(?:\(?\d{2,4}\)?[\s.\-]?){2,4}\d{2,4}|0(?:3|5|7|8|9)\d(?:[\s.\-]?\d){7})(?!\d)/',
            '[redacted-phone]',
            $value,
        );

        // Redact Bearer / Basic authorization headers if accidentally logged
        $value = (string) preg_replace(
            '/\b(Bearer|Basic)\s+[A-Za-z0-9\-._~+\/=]+/i',
            '$1 [redacted]',
            $value,
        );

        return $value;
    }
}
