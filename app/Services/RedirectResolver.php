<?php

namespace App\Services;

use App\Actions\ManageRedirect;
use App\Models\Redirect;
use App\Support\PublicCache;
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

        return $targetKey;
    }

    /** @return list<string> */
    public function activeOldPaths(): array
    {
        return array_keys($this->activeMap());
    }

    public function invalidate(): void
    {
        app(PublicCache::class)->bump('redirects');
    }

    /** @return array<string, string> */
    private function activeMap(): array
    {
        return app(PublicCache::class)->remember('redirects', 'map', fn (): array => $this->loadFromDatabase());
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
