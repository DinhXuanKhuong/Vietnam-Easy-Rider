<?php

namespace App\Services;

use App\Actions\ManageRedirect;
use App\Models\Redirect;
use Illuminate\Support\Facades\Cache;
use Throwable;

class RedirectResolver
{
    public const CACHE_KEY = 'seo.redirects.map';

    public function resolve(string $requestPath): ?string
    {
        $normalized = ManageRedirect::normalizeOldPath($requestPath);
        if ($normalized === null || $normalized === '/') {
            return null;
        }

        $map = $this->activeMap();
        $target = $map[$normalized] ?? null;
        if (! is_string($target) || $target === '') {
            return null;
        }

        $targetKey = ManageRedirect::normalizeOldPath($target);
        if ($targetKey === null || $targetKey === $normalized || isset($map[$targetKey])) {
            return null;
        }

        return $target;
    }

    /** @return list<string> */
    public function activeOldPaths(): array
    {
        return array_keys($this->activeMap());
    }

    public function invalidate(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $error) {
            report($error);
        }
    }

    /** @return array<string, string> */
    private function activeMap(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 30, fn (): array => $this->loadFromDatabase());
        } catch (Throwable $error) {
            report($error);

            return $this->loadFromDatabase();
        }
    }

    /** @return array<string, string> */
    private function loadFromDatabase(): array
    {
        try {
            return Redirect::query()
                ->where('active', true)
                ->pluck('target_path', 'old_path')
                ->all();
        } catch (Throwable) {
            return [];
        }
    }
}
