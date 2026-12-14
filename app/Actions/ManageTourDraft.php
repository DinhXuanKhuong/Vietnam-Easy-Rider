<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PriceUnit;
use App\Models\Tour;
use App\Models\TourDay;
use App\Models\TourDayTranslation;
use App\Models\TourPublicSlug;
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

class ManageTourDraft
{
    private const TRANSLATION_FIELDS = [
        'title', 'slug', 'excerpt', 'body', 'start_location', 'end_location',
        'included', 'excluded', 'highlights', 'extension', 'meta_title', 'meta_description',
    ];

    public const REQUIRED_TRANSLATION_FIELDS = [
        'title' => 'title',
        'slug' => 'slug',
        'excerpt' => 'summary',
        'body' => 'description',
        'start_location' => 'start location',
        'end_location' => 'end location',
    ];

    public function save(User $actor, array $data, ?Tour $existing = null): Tour
    {
        return $this->persist($actor, $data, $existing);
    }

    public function updatePublished(User $actor, Tour $existing, array $data): Tour
    {
        return $this->persist($actor, $data, $existing, published: true);
    }

    private function persist(User $actor, array $data, ?Tour $existing, bool $published = false): Tour
    {
        return DB::transaction(function () use ($actor, $data, $existing, $published): Tour {
            $tour = $existing ? Tour::query()->lockForUpdate()->findOrFail($existing->id) : new Tour;
            Gate::forUser($actor)->authorize($existing ? ($published ? 'updatePublished' : 'saveDraft') : 'create', $existing ? $tour : Tour::class);

            $translationRules = [];
            foreach (Locale::cases() as $locale) {
                $prefix = $locale->value;
                $slugRule = Rule::unique('tour_translations', 'slug')->where('locale', $prefix);
                $saved = $tour->translation($locale);
                if ($saved) {
                    $slugRule->ignore($saved);
                }
                $translationRules[$prefix.'.slug'] = ['nullable', 'string', 'max:160', $slugRule];
                $proposed = data_get($data, $prefix.'.slug');
                if (is_string($proposed) && TourPublicSlug::query()->where('locale', $prefix)->where('slug', $proposed)
                    ->where('tour_id', '!=', $tour->id ?? 0)->exists()) {
                    throw ValidationException::withMessages([$prefix.'.slug' => 'This slug was previously published by another tour.']);
                }
            }

            Validator::make($data, [
                'region_id' => ['required', 'integer', Rule::exists('regions', 'id')],
                'tour_category_id' => ['required', 'integer', Rule::exists('tour_categories', 'id')],
                'price_unit' => ['required', Rule::enum(PriceUnit::class)],
                'days' => ['array', 'max:'.max(1, (int) ($data['duration_days'] ?? 1))],
                'days.*.media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
                'stops' => ['array', 'max:65535'],
                ...$translationRules,
            ])->validate();

            $tour->fill(Arr::only($data, $tour->getFillable()))->save();
            $this->saveTranslations($tour, $data, self::TRANSLATION_FIELDS);
            $this->deleteItinerary($tour);

            foreach (array_values($data['days'] ?? []) as $index => $day) {
                $record = $tour->days()->create(['day_number' => $index + 1, 'media_id' => $day['media_id'] ?? null, ...Arr::only($day, TourDay::DETAIL_FIELDS)]);
                $this->saveTranslations($record, $day, TourDayTranslation::FIELDS, 'days.'.$index.'.');
            }

            foreach (array_values($data['stops'] ?? []) as $index => $stop) {
                $record = $tour->stops()->create([...Arr::only($stop, ['latitude', 'longitude']), 'position' => $index + 1]);
                $this->saveTranslations($record, $stop, ['name'], 'stops.'.$index.'.');
            }

            $gallery = array_values(array_map(fn (array $entry) => $entry['media_id'] ?? null, $data['gallery'] ?? []));
            $cover = filled($data['cover_media_id'] ?? null) ? (int) $data['cover_media_id'] : null;
            app(SaveTourMedia::class)->handle($actor, $tour, $cover, $gallery);

            if ($published) {
                app(TourPublication::class)->recordPublicUpdate($actor, $tour);
            }

            return $tour;
        });
    }

    public function duplicate(User $actor, Tour $original): Tour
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

    public function delete(User $actor, Tour $tour): bool
    {
        return DB::transaction(function () use ($actor, $tour): bool {
            $locked = Tour::query()->lockForUpdate()->findOrFail($tour->id);
            Gate::forUser($actor)->authorize('delete', $locked);
            $this->deleteItinerary($locked);
            $locked->translations()->delete();
            $locked->gallery()->detach();

            return (bool) $locked->delete();
        });
    }

    public function formData(Tour $tour): array
    {
        $tour->loadMissing(['translations', 'days.translations', 'stops.translations', 'gallery']);

        return [
            ...$tour->only($tour->getFillable()),
            'price_unit' => $tour->price_unit->value,
            'cover_media_id' => $tour->cover_media_id,
            ...$this->localizedData($tour, self::TRANSLATION_FIELDS),
            'days' => $tour->days->map(fn (Model $day): array => [
                'media_id' => $day->media_id,
                ...$day->only(TourDay::DETAIL_FIELDS),
                ...$this->localizedData($day, TourDayTranslation::FIELDS),
            ])->all(),
            'stops' => $tour->stops->map(fn (Model $stop): array => [
                ...$stop->only(['latitude', 'longitude']),
                ...$this->localizedData($stop, ['name']),
            ])->all(),
            'gallery' => $tour->gallery->map(fn (Model $image): array => ['media_id' => $image->id])->all(),
        ];
    }

    private function localizedData(Model $parent, array $fields): array
    {
        return $parent->translations->mapWithKeys(fn (Model $translation): array => [
            $translation->locale->value => $translation->only($fields),
        ])->all();
    }

    private function saveTranslations(Model $parent, array $data, array $fields, string $fieldPath = ''): void
    {
        foreach (Locale::cases() as $locale) {
            $values = Arr::only($data[$locale->value] ?? [], $fields);
            if (! collect($values)->contains(fn ($value): bool => filled($value))) {
                $parent->translations()->where('locale', $locale->value)->delete();

                continue;
            }

            $prefix = $fieldPath.$locale->value.'.';
            try {
                $parent->translations()->updateOrCreate(['locale' => $locale->value], $values);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([$prefix.'slug' => 'This slug already exists in this language.']);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $prefix));
            }
        }
    }

    private function deleteItinerary(Tour $tour): void
    {
        foreach ($tour->days as $day) {
            $day->translations()->delete();
            $day->delete();
        }
        foreach ($tour->stops as $stop) {
            $stop->translations()->delete();
            $stop->delete();
        }
    }
}
