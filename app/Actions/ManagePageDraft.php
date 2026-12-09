<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PageKey;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManagePageDraft
{
    private const TRANSLATION_FIELDS = [
        'title', 'summary', 'body', 'meta_title', 'meta_description',
    ];

    public const REQUIRED_TRANSLATION_FIELDS = [
        'title' => 'title',
        'body' => 'body',
    ];

    public function save(User $actor, array $data, ?Page $existing = null): Page
    {
        return $this->persist($actor, $data, $existing);
    }

    public function updatePublished(User $actor, Page $existing, array $data): Page
    {
        return $this->persist($actor, $data, $existing, published: true);
    }

    public function formData(Page $page): array
    {
        $page->loadMissing('translations');

        $localized = $page->translations->mapWithKeys(fn ($translation): array => [
            $translation->locale->value => $translation->only(self::TRANSLATION_FIELDS),
        ])->all();

        return [
            'page_key' => $page->page_key->value,
            ...$localized,
        ];
    }

    private function persist(User $actor, array $data, ?Page $existing, bool $published = false): Page
    {
        return DB::transaction(function () use ($actor, $data, $existing, $published): Page {
            $page = $existing ? Page::query()->lockForUpdate()->findOrFail($existing->id) : new Page;
            Gate::forUser($actor)->authorize($existing ? ($published ? 'updatePublished' : 'saveDraft') : 'create', $existing ? $page : Page::class);

            if (! $existing) {
                Validator::make($data, [
                    'page_key' => ['required', 'in:'.implode(',', PageKey::values()), Rule::unique('pages', 'page_key')],
                ])->validate();

                $page->fill(['page_key' => $data['page_key']]);
                $page->save();
            }

            $this->saveTranslations($page, $data);

            if ($published) {
                app(PagePublication::class)->recordPublicUpdate($actor, $page);
            }

            return $page;
        });
    }

    private function saveTranslations(Page $page, array $data): void
    {
        foreach (Locale::cases() as $locale) {
            $values = Arr::only($data[$locale->value] ?? [], self::TRANSLATION_FIELDS);
            if (! collect($values)->contains(fn ($value): bool => filled($value))) {
                $page->translations()->where('locale', $locale->value)->delete();

                continue;
            }

            try {
                $page->translations()->updateOrCreate(['locale' => $locale->value], $values);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $locale->value.'.'));
            }
        }
    }
}
