<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Models\Redirect;
use App\Models\User;
use App\Services\RedirectResolver;
use App\Services\SitemapGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageRedirect
{
    /** @var list<string> */
    private const FORBIDDEN_PREFIXES = [
        '/admin',
        '/storage',
        '/media',
        '/up',
        '/sitemap.xml',
        '/robots.txt',
    ];

    public static function normalizeOldPath(string $path): ?string
    {
        $trimmed = trim($path);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }
        if (preg_match('/[\s\r\n?#]/', $trimmed) === 1 || str_contains($trimmed, '://')) {
            return null;
        }

        $collapsed = preg_replace('#/+#', '/', strtolower($trimmed)) ?? '';
        $normalized = rtrim($collapsed, '/');

        return $normalized === '' ? '/' : $normalized;
    }

    public static function normalizeTargetPath(string $path): ?string
    {
        $normalizedKey = self::normalizeOldPath($path);
        if ($normalizedKey === null) {
            return null;
        }

        if ($normalizedKey === '/') {
            return '/';
        }

        // Preserve file-like extensions (.html) without trailing slash; add trailing slash for clean locale paths.
        if (preg_match('/\.[a-z0-9]{2,5}\z/', $normalizedKey) === 1) {
            return $normalizedKey;
        }

        return $normalizedKey.'/';
    }

    public function save(User $actor, array $data, ?Redirect $existing = null): Redirect
    {
        Gate::forUser($actor)->authorize($existing ? 'update' : 'create', $existing ?? Redirect::class);

        $rawOld = is_string($data['old_path'] ?? null) ? $data['old_path'] : '';
        $rawTarget = is_string($data['target_path'] ?? null) ? $data['target_path'] : '';
        $active = (bool) ($data['active'] ?? true);
        $locale = filled($data['locale'] ?? null) ? (string) $data['locale'] : null;

        $oldPath = self::normalizeOldPath($rawOld);
        $targetPath = self::normalizeTargetPath($rawTarget);

        Validator::make([
            'locale' => $locale,
            'old_path' => $oldPath,
            'target_path' => $targetPath,
            'active' => $active,
        ], [
            'locale' => ['nullable', Rule::in(Locale::values())],
            'old_path' => ['required', 'string', 'max:255'],
            'target_path' => ['required', 'string', 'max:255'],
            'active' => ['boolean'],
        ])->validate();

        $errors = [];

        if ($oldPath === '/' || $this->hasForbiddenPrefix($oldPath)) {
            $errors['old_path'] = 'System, root, and admin paths cannot be redirected.';
        }

        if ($this->hasForbiddenPrefix($targetPath)) {
            $errors['target_path'] = 'Redirect targets must be public internal paths.';
        }

        $targetKey = self::normalizeOldPath($targetPath);
        if ($targetKey === $oldPath) {
            $errors['target_path'] = 'Redirect target cannot point to the same path.';
        }

        $duplicate = Redirect::query()
            ->where('old_path', $oldPath)
            ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
            ->exists();
        if ($duplicate) {
            $errors['old_path'] = 'A redirect already exists for this old path.';
        }

        if ($errors === [] && $active) {
            // Prevent redirect loops (A -> B -> A) and multi-hop chains (A -> B -> C or X -> A -> B).
            $targetIsRedirected = Redirect::query()
                ->where('active', true)
                ->where('old_path', $targetKey)
                ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
                ->exists();
            if ($targetIsRedirected) {
                $errors['target_path'] = 'Target path is already an active redirect source (loops and chains are not allowed).';
            }

            $oldIsTargeted = Redirect::query()
                ->where('active', true)
                ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
                ->whereIn('target_path', array_unique([$oldPath, $oldPath.'/']))
                ->exists();
            if ($oldIsTargeted) {
                $errors['old_path'] = 'Another active redirect already targets this path (loops and chains are not allowed).';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $saved = DB::transaction(function () use ($actor, $existing, $locale, $oldPath, $targetPath, $active): Redirect {
            $record = $existing ?? new Redirect;
            $record->fill([
                'locale' => $locale,
                'old_path' => $oldPath,
                'target_path' => $targetPath,
                'active' => $active,
            ])->save();

            DB::table('audit_logs')->insert([
                'actor_id' => $actor->id,
                'action' => $existing ? 'redirect.update' : 'redirect.create',
                'entity_type' => $record->getMorphClass(),
                'entity_id' => $record->id,
                'safe_changes' => json_encode([
                    'old_path' => $record->old_path,
                    'target_path' => $record->target_path,
                    'active' => $record->active,
                ], JSON_THROW_ON_ERROR),
            ]);

            DB::afterCommit(fn () => $this->invalidateCaches());

            return $record;
        });

        $this->invalidateCaches();

        return $saved;
    }

    public function delete(User $actor, Redirect $redirect): void
    {
        Gate::forUser($actor)->authorize('delete', $redirect);

        DB::transaction(function () use ($actor, $redirect): void {
            $id = $redirect->id;
            $oldPath = $redirect->old_path;
            $redirect->delete();

            DB::table('audit_logs')->insert([
                'actor_id' => $actor->id,
                'action' => 'redirect.delete',
                'entity_type' => $redirect->getMorphClass(),
                'entity_id' => $id,
                'safe_changes' => json_encode(['old_path' => $oldPath], JSON_THROW_ON_ERROR),
            ]);

            DB::afterCommit(fn () => $this->invalidateCaches());
        });

        $this->invalidateCaches();
    }

    private function hasForbiddenPrefix(string $path): bool
    {
        foreach (self::FORBIDDEN_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    private function invalidateCaches(): void
    {
        app(RedirectResolver::class)->invalidate();
        app(SitemapGenerator::class)->invalidate();
    }
}
