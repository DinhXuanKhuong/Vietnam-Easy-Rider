<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\ArticleCategory;
use App\Models\User;
use App\Services\PublicArticles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageArticleCategory
{
    private const TRANSLATION_FIELDS = [
        'name', 'slug', 'description', 'meta_title', 'meta_description',
    ];

    public function save(User $actor, array $data, ?ArticleCategory $existing = null): ArticleCategory
    {
        return DB::transaction(function () use ($actor, $data, $existing): ArticleCategory {
            $category = $existing ? ArticleCategory::query()->lockForUpdate()->findOrFail($existing->id) : new ArticleCategory;
            Gate::forUser($actor)->authorize($existing ? 'update' : 'create', $existing ? $category : ArticleCategory::class);

            $rules = [
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
                'status' => ['nullable', Rule::enum(PublishStatus::class)],
            ];

            foreach (Locale::cases() as $locale) {
                $prefix = $locale->value;
                $slugRule = Rule::unique('article_category_translations', 'slug')->where('locale', $prefix);
                $saved = $category->translation($locale);
                if ($saved) {
                    $slugRule->ignore($saved);
                }
                $rules[$prefix.'.name'] = ['required', 'string', 'max:255'];
                $rules[$prefix.'.slug'] = ['required', 'string', 'max:160', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slugRule];
            }

            Validator::make($data, $rules)->validate();

            $category->fill(['sort_order' => (int) ($data['sort_order'] ?? 0)]);
            if ($actor->isOwner() && isset($data['status'])) {
                $status = $data['status'] instanceof PublishStatus ? $data['status'] : PublishStatus::from((string) $data['status']);
                $category->forceFill(['status' => $status]);
            }
            $category->save();

            foreach (Locale::cases() as $locale) {
                $values = Arr::only($data[$locale->value] ?? [], self::TRANSLATION_FIELDS);
                $prefix = $locale->value.'.';
                try {
                    $category->translations()->updateOrCreate(['locale' => $locale->value], $values);
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages([$prefix.'slug' => 'This category slug already exists in this language.']);
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $prefix));
                }
            }

            DB::afterCommit(fn () => app(PublicArticles::class)->invalidate());

            return $category;
        });
    }

    public function delete(User $actor, ArticleCategory $category): bool
    {
        return DB::transaction(function () use ($actor, $category): bool {
            $locked = ArticleCategory::query()->lockForUpdate()->findOrFail($category->id);
            Gate::forUser($actor)->authorize('delete', $locked);
            $locked->translations()->delete();
            DB::afterCommit(fn () => app(PublicArticles::class)->invalidate());

            return (bool) $locked->delete();
        });
    }

    public function formData(ArticleCategory $category): array
    {
        $category->loadMissing('translations');

        return [
            'sort_order' => $category->sort_order,
            'status' => $category->status->value,
            ...$category->translations->mapWithKeys(fn (Model $translation): array => [
                $translation->locale->value => $translation->only(self::TRANSLATION_FIELDS),
            ])->all(),
        ];
    }
}
