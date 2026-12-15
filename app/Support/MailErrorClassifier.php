<?php

namespace App\Support;

use App\Exceptions\OutboxDeliveryException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class MailErrorClassifier
{
    public static function classify(Throwable $error): string
    {
        if ($error instanceof OutboxDeliveryException) {
            return self::sanitizeCode($error->safeCode);
        }

        $transport = self::findTransportException($error);
        if ($transport !== null) {
            return self::classifyTransportMessage(strtolower($transport->getMessage()));
        }

        return 'MAIL_DELIVERY_ERROR';
    }

    private static function findTransportException(Throwable $error): ?TransportExceptionInterface
    {
        $cursor = $error;
        while ($cursor !== null) {
            if ($cursor instanceof TransportExceptionInterface) {
                return $cursor;
            }
            $cursor = $cursor->getPrevious();
        }

        return null;
    }

    private static function classifyTransportMessage(string $message): string
    {
        return match (true) {
            str_contains($message, 'auth'),
            str_contains($message, '535'),
            str_contains($message, '530'),
            str_contains($message, 'credentials') => 'SMTP_AUTH_FAILED',

            str_contains($message, 'timed out'),
            str_contains($message, 'timeout') => 'SMTP_TIMEOUT',

            str_contains($message, 'connection refused'),
            str_contains($message, 'could not connect'),
            str_contains($message, 'connection could not be established'),
            str_contains($message, 'getaddrinfo'),
            str_contains($message, 'network'),
            str_contains($message, 'stream_socket_client') => 'SMTP_CONNECTION_FAILED',

            str_contains($message, '421'),
            str_contains($message, '450'),
            str_contains($message, '451'),
            str_contains($message, '452'),
            str_contains($message, 'rate'),
            str_contains($message, 'quota'),
            str_contains($message, 'throttl') => 'SMTP_RATE_LIMITED',

            str_contains($message, '550'),
            str_contains($message, '551'),
            str_contains($message, '552'),
            str_contains($message, '553'),
            str_contains($message, '554'),
            str_contains($message, 'rejected'),
            str_contains($message, 'recipient') => 'SMTP_REJECTED',

            default => 'SMTP_TRANSPORT_ERROR',
        };
    }

    private static function sanitizeCode(string $code): string
    {
        $normalized = strtoupper(trim($code));

        return preg_match('/\A[A-Z0-9_]{1,80}\z/', $normalized) === 1
            ? $normalized
            : 'MAIL_DELIVERY_ERROR';
    }
}
