<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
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

class ManageRentalDraft
{
    private const TRANSLATION_FIELDS = [
        'title', 'slug', 'excerpt', 'body', 'specifications', 'experience', 'luggage', 'terrain', 'accessories', 'meta_title', 'meta_description',
    ];

    public const REQUIRED_TRANSLATION_FIELDS = [
        'title' => 'title',
        'slug' => 'slug',
        'excerpt' => 'summary',
        'body' => 'description',
    ];

    public function save(User $actor, array $data, ?Rental $existing = null): Rental
    {
        return $this->persist($actor, $data, $existing);
    }

    public function updatePublished(User $actor, Rental $existing, array $data): Rental
    {
        return $this->persist($actor, $data, $existing, published: true);
    }

    private function persist(User $actor, array $data, ?Rental $existing, bool $published = false): Rental
    {
        return DB::transaction(function () use ($actor, $data, $existing, $published): Rental {
            $rental = $existing ? Rental::query()->lockForUpdate()->findOrFail($existing->id) : new Rental;
            Gate::forUser($actor)->authorize($existing ? ($published ? 'updatePublished' : 'saveDraft') : 'create', $existing ? $rental : Rental::class);

            $translationRules = [];
            foreach (Locale::cases() as $locale) {
                $prefix = $locale->value;
                $slugRule = Rule::unique('rental_translations', 'slug')->where('locale', $prefix);
                $saved = $rental->translation($locale);
                if ($saved) {
                    $slugRule->ignore($saved);
                }
                $translationRules[$prefix.'.slug'] = ['nullable', 'string', 'max:160', $slugRule];
                $proposed = data_get($data, $prefix.'.slug');
                if (is_string($proposed) && RentalPublicSlug::query()->where('locale', $prefix)->where('slug', $proposed)
                    ->where('rental_id', '!=', $rental->id ?? 0)->exists()) {
                    throw ValidationException::withMessages([$prefix.'.slug' => 'This slug was previously published by another rental.']);
                }
            }

            Validator::make($data, $translationRules)->validate();

            $rental->fill(Arr::only($data, $rental->getFillable()));
            if ($rental->price_usd === null) {
                $rental->price_vnd_estimated = false;
            }
            $rental->save();
            $this->saveTranslations($rental, $data, self::TRANSLATION_FIELDS);

            $gallery = array_values(array_map(fn (array $entry) => $entry['media_id'] ?? null, $data['gallery'] ?? []));
            $cover = filled($data['cover_media_id'] ?? null) ? (int) $data['cover_media_id'] : null;
            app(SaveRentalMedia::class)->handle($actor, $rental, $cover, $gallery);

            if ($published) {
                app(RentalPublication::class)->recordPublicUpdate($actor, $rental);
            }

            return $rental;
        });
    }

    public function duplicate(User $actor, Rental $original): Rental
    {
        Gate::forUser($actor)->authorize('replicate', $original);

        $data = $this->formData($original);
        $suffix = '-copy-'.Str::lower(Str::random(8));
        foreach (Locale::cases() as $locale) {
            $key = $locale->value;
            if (isset($data[$key]['slug'])) {
                $data[$key]['slug'] = rtrim(substr($data[$key]['slug'], 0, 160 - strlen($suffix)), '-').$suffix;
            }
        }

        return $this->save($actor, $data);
    }

    public function delete(User $actor, Rental $rental): bool
    {
        return DB::transaction(function () use ($actor, $rental): bool {
            $locked = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            Gate::forUser($actor)->authorize('delete', $locked);
            $locked->translations()->delete();
            $locked->gallery()->detach();

            return (bool) $locked->delete();
        });
    }

    public function formData(Rental $rental): array
    {
        $rental->loadMissing(['translations', 'gallery']);

        return [
            ...$rental->only($rental->getFillable()),
            'cover_media_id' => $rental->cover_media_id,
            ...$this->localizedData($rental, self::TRANSLATION_FIELDS),
            'gallery' => $rental->gallery->map(fn (Model $image): array => ['media_id' => $image->id])->all(),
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
