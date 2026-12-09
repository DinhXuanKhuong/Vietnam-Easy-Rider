<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticlePublicSlug;
use App\Models\Media;
use App\Models\User;
use App\Services\PublicArticles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ArticlePublication
{
    public function publish(User $actor, Article $article): void
    {
        DB::transaction(function () use ($actor, $article): void {
            $record = $this->lock($article);
            Gate::forUser($actor)->authorize('publish', $record);
            $this->validateAndReserve($record);
            $record->forceFill(['status' => PublishStatus::Published, 'published_at' => now()])->save();
            $this->audit($actor, $record, 'article.publish', PublishStatus::Draft);
        });
    }

    public function archive(User $actor, Article $article): void
    {
        $this->transition($actor, $article, 'archive', PublishStatus::Archived);
    }

    public function reopen(User $actor, Article $article): void
    {
        $this->transition($actor, $article, 'reopen', PublishStatus::Draft);
    }

    public function recordPublicUpdate(User $actor, Article $article): void
    {
        Gate::forUser($actor)->authorize('updatePublished', $article);
        $this->validateAndReserve($article);
        $this->audit($actor, $article, 'article.update_published', PublishStatus::Published);
    }

    private function transition(User $actor, Article $article, string $ability, PublishStatus $status): void
    {
        DB::transaction(function () use ($actor, $article, $ability, $status): void {
            $record = $this->lock($article);
            Gate::forUser($actor)->authorize($ability, $record);
            $before = $record->status;
            $record->forceFill(['status' => $status])->save();
            $this->audit($actor, $record, 'article.'.$ability, $before);
        });
    }

    private function lock(Article $article): Article
    {
        return Article::query()->lockForUpdate()->findOrFail($article->id);
    }

    private function validateAndReserve(Article $article): void
    {
        $article->load(['translations', 'cover.translations', 'category.translations']);

        $errors = [];
        if (! $article->cover) {
            $errors['cover_media_id'] = 'Choose a cover image.';
        }

        foreach (Locale::cases() as $locale) {
            $language = strtoupper($locale->value);
            $translation = $article->translation($locale);
            foreach (ManageArticleDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                $value = $translation?->{$field};
                if ($field === 'body' && is_string($value)) {
                    $value = trim(strip_tags($value));
                }
                if (blank($value)) {
                    $errors[$locale->value.'.'.$field] = "Add the $language $label.";
                }
            }
            if ($translation && PublicArticles::isReservedSlug($locale, $translation->slug)) {
                $errors[$locale->value.'.slug'] = "The $language slug is reserved by an existing blog route.";
            }
            $category = $article->category;
            if (! $category || $category->status === PublishStatus::Archived || ! $category->translations->contains('locale', '===', $locale)) {
                $errors['article_category_id.'.$locale->value] = "Choose an active category with a $language name.";
            }
        }

        if ($article->cover) {
            $this->validateImage($article->cover, $errors);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($article->translations as $translation) {
            $claim = ArticlePublicSlug::query()->firstOrCreate([
                'locale' => $translation->locale->value,
                'slug' => $translation->slug,
            ], ['article_id' => $article->id]);
            if ((int) $claim->article_id !== $article->id) {
                throw ValidationException::withMessages([
                    $translation->locale->value.'.slug' => 'This slug was previously published by another article.',
                ]);
            }
        }
    }

    private function validateImage(Media $image, array &$errors): void
    {
        $field = 'media.'.$image->id;
        $disk = Storage::disk($image->disk);
        if ($image->variants === [] || collect(array_keys($image->variants))->contains(
            fn (int $size): bool => ! $disk->exists($image->path.'/'.$size.'.webp'),
        )) {
            $errors[$field] = "Image #{$image->id} is missing a generated file.";
        }
        foreach (Locale::cases() as $locale) {
            if (blank($image->altText($locale))) {
                $errors[$field.'.'.$locale->value] = 'Add '.strtoupper($locale->value)." alt text for image #{$image->id}.";
            }
        }
    }

    private function audit(User $actor, Article $article, string $action, PublishStatus $before): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $article->getMorphClass(),
            'entity_id' => $article->id,
            'safe_changes' => json_encode(['from' => $before->value, 'to' => $article->status->value], JSON_THROW_ON_ERROR),
        ]);
        DB::afterCommit(fn () => app(PublicArticles::class)->invalidate());
    }
}
