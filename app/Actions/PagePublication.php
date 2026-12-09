<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Page;
use App\Models\User;
use App\Services\SitemapGenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class PagePublication
{
    public const CACHE_KEY = 'site.pages';

    public function publish(User $actor, Page $page): void
    {
        DB::transaction(function () use ($actor, $page): void {
            $record = $this->lock($page);
            Gate::forUser($actor)->authorize('publish', $record);
            $this->validateForPublish($record);
            $record->forceFill(['status' => PublishStatus::Published, 'published_at' => now()])->save();
            $this->audit($actor, $record, 'page.publish', PublishStatus::Draft);
        });

        $this->invalidateCache();
    }

    public function archive(User $actor, Page $page): void
    {
        $this->transition($actor, $page, 'archive', PublishStatus::Archived);
    }

    public function reopen(User $actor, Page $page): void
    {
        $this->transition($actor, $page, 'reopen', PublishStatus::Draft);
    }

    public function recordPublicUpdate(User $actor, Page $page): void
    {
        Gate::forUser($actor)->authorize('updatePublished', $page);
        $this->validateForPublish($page);
        $this->audit($actor, $page, 'page.update_published', PublishStatus::Published);
        $this->invalidateCache();
    }

    private function transition(User $actor, Page $page, string $ability, PublishStatus $status): void
    {
        DB::transaction(function () use ($actor, $page, $ability, $status): void {
            $record = $this->lock($page);
            Gate::forUser($actor)->authorize($ability, $record);
            $before = $record->status;
            $record->forceFill(['status' => $status])->save();
            $this->audit($actor, $record, 'page.'.$ability, $before);
        });

        $this->invalidateCache();
    }

    private function lock(Page $page): Page
    {
        return Page::query()->lockForUpdate()->findOrFail($page->id);
    }

    private function validateForPublish(Page $page): void
    {
        $page->load('translations');
        $errors = [];

        foreach (Locale::cases() as $locale) {
            $language = strtoupper($locale->value);
            $translation = $page->translation($locale);
            foreach (ManagePageDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                $value = $translation?->{$field};
                if ($field === 'body' && is_string($value)) {
                    $value = trim(strip_tags($value));
                }
                if (blank($value)) {
                    $errors[$locale->value.'.'.$field] = "Add the $language $label.";
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function audit(User $actor, Page $page, string $action, PublishStatus $before): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $page->getMorphClass(),
            'entity_id' => $page->id,
            'safe_changes' => json_encode([
                'page_key' => $page->page_key->value,
                'from' => $before->value,
                'to' => $page->status->value,
            ], JSON_THROW_ON_ERROR),
        ]);

        DB::afterCommit(fn () => $this->invalidateCache());
    }

    private function invalidateCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $error) {
            report($error);
        }

        app(SitemapGenerator::class)->invalidate();
    }
}
