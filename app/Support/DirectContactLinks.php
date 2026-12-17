<?php

namespace App\Support;

use App\Enums\Locale;
use App\Services\SiteSettings;

class DirectContactLinks
{
    public const DEFAULT_PHONE = '+84 772 219 890';

    public const DEFAULT_WHATSAPP = 'https://wa.me/84772219890';

    public const DEFAULT_ZALO = 'https://zalo.me/84772219890';

    public const DEFAULT_INSTAGRAM = 'https://www.instagram.com/vietnam_dalat_easyrider/';

    /** @var list<string> */
    private const WHATSAPP_HOSTS = [
        'wa.me',
        'api.whatsapp.com',
        'chat.whatsapp.com',
    ];

    /** @var list<string> */
    private const ZALO_HOSTS = [
        'zalo.me',
        'oa.zalo.me',
    ];

    public function __construct(private readonly SiteSettings $siteSettings) {}

    public static function isValidWhatsAppUrl(?string $url): bool
    {
        $parts = self::parseStrictHttpsBaseUrl($url);
        if ($parts === null) {
            return false;
        }

        if (! in_array($parts['host'], self::WHATSAPP_HOSTS, true)) {
            return false;
        }

        if ($parts['host'] === 'wa.me') {
            return preg_match('/\A\/[1-9][0-9]{7,15}\z/', $parts['path']) === 1;
        }

        return preg_match('/\A\/[A-Za-z0-9._\/-]{2,120}\z/', $parts['path']) === 1;
    }

    public static function isValidZaloUrl(?string $url): bool
    {
        $parts = self::parseStrictHttpsBaseUrl($url);
        if ($parts === null) {
            return false;
        }

        if (! in_array($parts['host'], self::ZALO_HOSTS, true)) {
            return false;
        }

        return preg_match('/\A\/[A-Za-z0-9._-]{3,64}\z/', $parts['path']) === 1;
    }

    public static function normalizeTelHref(?string $phone): ?string
    {
        if (! is_string($phone)) {
            return null;
        }

        $trimmed = trim($phone);
        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/[^0-9]/', '', $trimmed) ?? '';
        if (strlen($digits) < 7 || strlen($digits) > 18) {
            return null;
        }

        return 'tel:'.($hasPlus ? '+'.$digits : $digits);
    }

    public static function normalizeMailtoHref(?string $email, ?string $subject = null): ?string
    {
        $cleanEmail = NotificationRecipients::sanitizeEmail($email);
        if ($cleanEmail === null) {
            return null;
        }

        $cleanSubject = self::sanitizePlainText($subject);
        if ($cleanSubject === null) {
            return 'mailto:'.$cleanEmail;
        }

        return 'mailto:'.$cleanEmail.'?subject='.rawurlencode($cleanSubject);
    }

    public static function sanitizePublicUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || str_contains($trimmed, "\r") || str_contains($trimmed, "\n")) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = (string) ($parts['path'] ?? '/');

        // Always strip query parameters and fragments so no request query PII can propagate.
        return $scheme.'://'.$host.$port.$path;
    }

    /**
     * Build validated direct-contact channels for a public page context.
     * Only accepts public catalog title/URL; never reads guest PII, form input, or session state.
     *
     * @return array{
     *     phone: string,
     *     tel_href: ?string,
     *     email: ?string,
     *     mailto_href: ?string,
     *     whatsapp_base: string,
     *     whatsapp_url: string,
     *     zalo_url: string,
     *     instagram_url: string,
     *     facebook_url: ?string,
     *     address: ?string,
     *     directions_url: ?string
     * }
     */
    public function forContext(Locale $locale, ?string $serviceTitle = null, ?string $publicUrl = null): array
    {
        $contact = $this->siteSettings->group('contact');

        $rawPhone = is_string($contact['phone'] ?? null) ? trim($contact['phone']) : '';
        $phone = $rawPhone !== '' ? $rawPhone : self::DEFAULT_PHONE;
        $telHref = self::normalizeTelHref($phone) ?? self::normalizeTelHref(self::DEFAULT_PHONE);

        $email = NotificationRecipients::sanitizeEmail(is_string($contact['email'] ?? null) ? $contact['email'] : null);
        $address = self::sanitizePlainText(is_string($contact['address_'.$locale->value] ?? null) ? $contact['address_'.$locale->value] : null);

        $rawWhatsApp = is_string($contact['whatsapp_url'] ?? null) ? trim($contact['whatsapp_url']) : null;
        $whatsappBase = self::isValidWhatsAppUrl($rawWhatsApp) ? (string) $rawWhatsApp : self::DEFAULT_WHATSAPP;

        $rawZalo = is_string($contact['zalo_url'] ?? null) ? trim($contact['zalo_url']) : null;
        $zaloUrl = self::isValidZaloUrl($rawZalo) ? (string) $rawZalo : self::DEFAULT_ZALO;

        $rawInstagram = is_string($contact['instagram_url'] ?? null) ? trim($contact['instagram_url']) : null;
        $instagramUrl = self::isValidHttpsUrl($rawInstagram) ? (string) $rawInstagram : self::DEFAULT_INSTAGRAM;

        $rawFacebook = is_string($contact['facebook_url'] ?? null) ? trim($contact['facebook_url']) : null;
        $facebookUrl = self::isValidHttpsUrl($rawFacebook) ? (string) $rawFacebook : null;

        $cleanTitle = self::sanitizePlainText($serviceTitle);
        $cleanPublicUrl = self::sanitizePublicUrl($publicUrl);

        $whatsappUrl = $whatsappBase;
        $whatsappHost = strtolower((string) parse_url($whatsappBase, PHP_URL_HOST));
        if ($cleanTitle !== null && in_array($whatsappHost, ['wa.me', 'api.whatsapp.com'], true)) {
            $message = $cleanPublicUrl !== null
                ? __('site.direct_contact.whatsapp_message_with_url', ['item' => $cleanTitle, 'url' => $cleanPublicUrl], $locale->value)
                : __('site.direct_contact.whatsapp_message', ['item' => $cleanTitle], $locale->value);

            $whatsappUrl = $whatsappBase.'?text='.rawurlencode($message);
        }

        $subject = $cleanTitle !== null
            ? __('site.direct_contact.email_subject', ['item' => $cleanTitle], $locale->value)
            : null;
        $mailtoHref = self::normalizeMailtoHref($email, $subject);

        return [
            'phone' => $phone,
            'tel_href' => $telHref,
            'email' => $email,
            'mailto_href' => $mailtoHref,
            'whatsapp_base' => $whatsappBase,
            'whatsapp_url' => $whatsappUrl,
            'zalo_url' => $zaloUrl,
            'instagram_url' => $instagramUrl,
            'facebook_url' => $facebookUrl,
            'address' => $address,
            'directions_url' => $address === null ? null : 'https://www.google.com/maps/dir/?'.http_build_query([
                'api' => 1,
                'destination' => $address,
            ], '', '&', PHP_QUERY_RFC3986),
        ];
    }

    /** @return array{host: string, path: string}|null */
    private static function parseStrictHttpsBaseUrl(?string $url): ?array
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || str_contains($trimmed, "\r") || str_contains($trimmed, "\n")) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return null;
        }

        if (isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        if ($host === '' || $path === '' || $path === '/') {
            return null;
        }

        return ['host' => $host, 'path' => $path];
    }

    private static function isValidHttpsUrl(?string $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || str_contains($trimmed, "\r") || str_contains($trimmed, "\n")) {
            return false;
        }

        return filter_var($trimmed, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($trimmed, PHP_URL_SCHEME)) === 'https';
    }

    private static function sanitizePlainText(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', strip_tags($value))) ?? '');

        return $clean !== '' ? $clean : null;
    }
}
