<?php

namespace App\Services;

use App\Enums\AdminRole;
use App\Logging\ConfigurePiiRedaction;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class ProductionSecurityAudit
{
    /** @var list<string> */
    private const FORBIDDEN_PUBLIC_FILES = [
        '.env',
        '.env.local',
        '.env.production',
        '.git',
        'composer.json',
        'composer.lock',
        'phpinfo.php',
        'info.php',
        'adminer.php',
    ];

    /**
     * @return array{
     *   blocking: list<string>,
     *   production_requirements: list<string>,
     *   warnings: list<string>,
     *   passed: bool,
     *   strict_passed: bool
     * }
     */
    public function run(?string $publicDirectory = null): array
    {
        $blocking = [];
        $productionRequirements = [];
        $warnings = [];

        $publicDir = $publicDirectory ?? public_path();
        $this->checkPublicRootHygiene($publicDir, $blocking);
        $this->checkAppKeyAndLogging($blocking, $productionRequirements);
        $this->checkEnvironmentAndCookies($productionRequirements, $warnings);
        $this->checkHeadersAndRoutes($blocking);
        $this->checkOwnerMfa($productionRequirements);

        return [
            'blocking' => array_values(array_unique($blocking)),
            'production_requirements' => array_values(array_unique($productionRequirements)),
            'warnings' => array_values(array_unique($warnings)),
            'passed' => $blocking === [],
            'strict_passed' => $blocking === [] && $productionRequirements === [],
        ];
    }

    /** @param list<string> $blocking */
    private function checkPublicRootHygiene(string $publicDir, array &$blocking): void
    {
        foreach (self::FORBIDDEN_PUBLIC_FILES as $file) {
            if (file_exists($publicDir.'/'.$file) || is_link($publicDir.'/'.$file)) {
                $blocking[] = "Forbidden file or directory exposed inside public root: public/{$file}";
            }
        }

        // Private media disk must never be symlinked directly into public/
        $mediaLink = $publicDir.'/media';
        if (is_link($mediaLink)) {
            $blocking[] = 'Private media directory must not be symlinked into public/media.';
        }
    }

    /**
     * @param  list<string>  $blocking
     * @param  list<string>  $productionRequirements
     */
    private function checkAppKeyAndLogging(array &$blocking, array &$productionRequirements): void
    {
        $key = (string) config('app.key', '');
        if ($key === '') {
            $blocking[] = 'APP_KEY is empty.';
        } elseif (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded === false || strlen($decoded) < 32) {
                $blocking[] = 'APP_KEY base64 payload is shorter than 32 bytes.';
            }
        } elseif (strlen($key) < 32) {
            $blocking[] = 'APP_KEY is shorter than 32 characters.';
        }

        foreach (['single', 'daily', 'stderr'] as $channel) {
            $taps = config("logging.channels.{$channel}.tap", []);
            if (! is_array($taps) || ! in_array(ConfigurePiiRedaction::class, $taps, true)) {
                $blocking[] = "Logging channel '{$channel}' is missing ConfigurePiiRedaction tap.";
            }
        }

        if (strtolower((string) config('logging.channels.single.level', 'debug')) === 'debug') {
            $productionRequirements[] = 'LOG_LEVEL is set to debug (set LOG_LEVEL=warning or info in production).';
        }
    }

    /**
     * @param  list<string>  $productionRequirements
     * @param  list<string>  $warnings
     */
    private function checkEnvironmentAndCookies(array &$productionRequirements, array &$warnings): void
    {
        if (config('app.env') !== 'production') {
            $productionRequirements[] = 'APP_ENV is not production (currently '.(string) config('app.env').').';
        }

        if ((bool) config('app.debug', false)) {
            $productionRequirements[] = 'APP_DEBUG must be false in production.';
        }

        $appUrl = (string) config('app.url', '');
        if (! str_starts_with($appUrl, 'https://')) {
            $productionRequirements[] = "APP_URL must use https:// in production (currently {$appUrl}).";
        }

        if (! (bool) config('session.secure', false)) {
            $productionRequirements[] = 'SESSION_SECURE_COOKIE must be true in production.';
        }

        if (! (bool) config('session.http_only', true)) {
            $productionRequirements[] = 'SESSION_HTTP_ONLY must be true.';
        }

        $sameSite = strtolower((string) config('session.same_site', ''));
        if (! in_array($sameSite, ['lax', 'strict'], true)) {
            $productionRequirements[] = "SESSION_SAME_SITE must be 'lax' or 'strict'.";
        }

        if (! (bool) config('session.encrypt', false)) {
            $warnings[] = 'Consider enabling SESSION_ENCRYPT=true in production.';
        }

        if (! (bool) config('seo.allow_indexing', false)) {
            $warnings[] = 'SEO_ALLOW_INDEXING is false (keep false on staging; set true on production go-live).';
        }
    }

    /** @param list<string> $blocking */
    private function checkHeadersAndRoutes(array &$blocking): void
    {
        if (! (bool) config('security.headers.csp_enabled', true)) {
            $blocking[] = 'Content-Security-Policy header is disabled in config/security.php.';
        }

        if (! Route::has('health') && ! collect(Route::getRoutes()->getRoutes())->contains(fn ($r): bool => $r->uri() === 'up')) {
            $blocking[] = 'Health check endpoint /up is not registered.';
        }
    }

    /** @param list<string> $productionRequirements */
    private function checkOwnerMfa(array &$productionRequirements): void
    {
        $owners = User::query()
            ->where(function ($query): void {
                $query->where('admin_role', AdminRole::Owner->value)
                    ->orWhere('is_admin', true);
            })
            ->get();

        if ($owners->isEmpty()) {
            $productionRequirements[] = 'No Owner admin account exists yet.';

            return;
        }

        $withoutMfa = $owners->filter(fn (User $owner): bool => blank($owner->app_authentication_secret))->count();
        if ($withoutMfa > 0) {
            $productionRequirements[] = "{$withoutMfa} Owner account(s) have not completed MFA enrollment yet.";
        }
    }
}
