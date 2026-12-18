<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticlePublicSlug;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageArticleDraft
{
    private const TRANSLATION_FIELDS = [
        'title', 'slug', 'excerpt', 'body', 'meta_title', 'meta_description',
    ];

    public const REQUIRED_TRANSLATION_FIELDS = [
        'title' => 'title',
        'slug' => 'slug',
        'excerpt' => 'summary',
        'body' => 'body',
    ];

    public function save(User $actor, array $data, ?Article $existing = null): Article
    {
        return $this->persist($actor, $data, $existing);
    }

    public function updatePublished(User $actor, Article $existing, array $data): Article
    {
        return $this->persist($actor, $data, $existing, published: true);
    }

    private function persist(User $actor, array $data, ?Article $existing, bool $published = false): Article
    {
        return DB::transaction(function () use ($actor, $data, $existing, $published): Article {
            $article = $existing ? Article::query()->lockForUpdate()->findOrFail($existing->id) : new Article;
            Gate::forUser($actor)->authorize($existing ? ($published ? 'updatePublished' : 'saveDraft') : 'create', $existing ? $article : Article::class);

            $translationRules = [];
            foreach (Locale::cases() as $locale) {
                $prefix = $locale->value;
                $slugRule = Rule::unique('article_translations', 'slug')->where('locale', $prefix);
                $saved = $article->translation($locale);
                if ($saved) {
                    $slugRule->ignore($saved);
                }
                $translationRules[$prefix.'.slug'] = ['nullable', 'string', 'max:160', $slugRule];
                $proposed = data_get($data, $prefix.'.slug');
                if (is_string($proposed) && ArticlePublicSlug::query()->where('locale', $prefix)->where('slug', $proposed)
                    ->where('article_id', '!=', $article->id ?? 0)->exists()) {
                    throw ValidationException::withMessages([$prefix.'.slug' => 'This slug was previously published by another article.']);
                }
            }

            $destinationRule = Rule::unique('articles', 'destination_key');
            if ($article->exists) {
                $destinationRule->ignore($article);
            }

            Validator::make($data, [
                'destination_key' => ['nullable', Rule::in(array_keys(__('destinations.names', locale: 'en'))), $destinationRule],
                'article_category_id' => ['required', 'integer', Rule::exists('article_categories', 'id')],
                'author_display_name' => ['nullable', 'string', 'max:120'],
                'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
                'related_tour_ids' => ['array', 'max:12'],
                'related_tour_ids.*' => ['integer', 'distinct', Rule::exists('tours', 'id')],
                'related_rental_ids' => ['array', 'max:12'],
                'related_rental_ids.*' => ['integer', 'distinct', Rule::exists('rentals', 'id')],
                ...$translationRules,
            ])->validate();

            $cover = filled($data['cover_media_id'] ?? null) ? (int) $data['cover_media_id'] : null;
            if ($cover !== $article->cover_media_id) {
                abort_unless($article->status === PublishStatus::Draft || $actor->isOwner(), 403);
            }

            $article->fill(Arr::only($data, $article->getFillable()));
            if (! $article->exists) {
                $article->forceFill(['author_id' => $actor->id]);
            }
            $article->forceFill(['cover_media_id' => $cover])->save();

            $this->saveTranslations($article, $data, self::TRANSLATION_FIELDS);
            $article->relatedTours()->sync(array_values(array_map('intval', $data['related_tour_ids'] ?? [])));
            $article->relatedRentals()->sync(array_values(array_map('intval', $data['related_rental_ids'] ?? [])));

            if ($published) {
                app(ArticlePublication::class)->recordPublicUpdate($actor, $article);
            }

            return $article;
        });
    }

    public function duplicate(User $actor, Article $original): Article
    {
        Gate::forUser($actor)->authorize('replicate', $original);

        $data = $this->formData($original);
        unset($data['destination_key']);
        $suffix = '-copy-'.Str::lower(Str::random(8));
        foreach (Locale::cases() as $locale) {
            $key = $locale->value;
            if (isset($data[$key]['slug'])) {
                $data[$key]['slug'] = rtrim(substr($data[$key]['slug'], 0, 160 - strlen($suffix)), '-').$suffix;
            }
        }

        return $this->save($actor, $data);
    }

    public function delete(User $actor, Article $article): bool
    {
        return DB::transaction(function () use ($actor, $article): bool {
            $locked = Article::query()->lockForUpdate()->findOrFail($article->id);
            Gate::forUser($actor)->authorize('delete', $locked);
            $locked->translations()->delete();
            $locked->relatedTours()->detach();
            $locked->relatedRentals()->detach();

            return (bool) $locked->delete();
        });
    }

    public function formData(Article $article): array
    {
        $article->loadMissing(['translations', 'relatedTours', 'relatedRentals']);

        return [
            ...$article->only($article->getFillable()),
            'cover_media_id' => $article->cover_media_id,
            'related_tour_ids' => $article->relatedTours->pluck('id')->all(),
            'related_rental_ids' => $article->relatedRentals->pluck('id')->all(),
            ...$this->localizedData($article, self::TRANSLATION_FIELDS),
        ];
    }

    private function localizedData(Model $parent, array $fields): array
    {
        return $parent->translations->mapWithKeys(fn (Model $translation): array => [
            $translation->locale->value => $translation->only($fields),
        ])->all();
    }

    private function saveTranslations(Model $parent, array $data, array $fields): void
    {
        foreach (Locale::cases() as $locale) {
            $values = Arr::only($data[$locale->value] ?? [], $fields);
            if (! collect($values)->contains(fn ($value): bool => filled($value))) {
                $parent->translations()->where('locale', $locale->value)->delete();

                continue;
            }

            $prefix = $locale->value.'.';
            try {
                $parent->translations()->updateOrCreate(['locale' => $locale->value], $values);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([$prefix.'slug' => 'This slug already exists in this language.']);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $prefix));
            }
        }
    }
}
