<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Models\Review;
use App\Models\User;
use App\Support\PublicCache;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageReview
{
    public const CACHE_KEY = 'site.reviews';

    private const TRANSLATION_FIELDS = ['quote', 'route_context'];

    public function save(User $actor, array $data, ?Review $existing = null): Review
    {
        $review = DB::transaction(function () use ($actor, $data, $existing): Review {
            $review = $existing ? Review::query()->lockForUpdate()->findOrFail($existing->id) : new Review;
            Gate::forUser($actor)->authorize($existing ? 'update' : 'create', $existing ? $review : Review::class);

            $wantsVisible = array_key_exists('is_visible', $data)
                ? (bool) $data['is_visible']
                : ($existing ? (bool) $review->is_visible : false);

            if ($wantsVisible && ! $actor->isOwner()) {
                abort(403, 'Only the owner can publish reviews.');
            }

            Validator::make($data, [
                'display_name' => ['required', 'string', 'max:120'],
                'rating' => ['nullable', 'integer', 'between:1,5'],
                'source_label' => ['nullable', 'string', 'max:80'],
                'source_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
                'consent_reference' => ['nullable', 'string', 'max:255'],
                'reviewed_on' => ['nullable', 'date'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'is_featured' => ['boolean'],
                'is_visible' => ['boolean'],
                'branch' => ['nullable', Rule::in(Review::BRANCHES)],
                'tour_id' => ['nullable', 'integer', 'exists:tours,id'],
            ])->validate();

            $wasVisible = (bool) $review->is_visible;

            $review->fill(Arr::only($data, $review->getFillable()));
            if ($review->source_url === Review::DA_LAT_MAP) {
                $review->branch = 'da_lat';
            }
            if ($review->branch !== 'buon_ma_thuot' && $review->tour_id !== null) {
                throw ValidationException::withMessages(['tour_id' => 'Only assign a tour when the guest reviewed that exact Buon Ma Thuot departure.']);
            }
            $review->forceFill(['is_visible' => $wantsVisible])->save();

            $this->saveTranslations($review, $data);

            if ($wantsVisible) {
                $review->load('translations');
                $errors = [];

                if ($review->tour_id !== null && ! $review->tour()->published()->exists()) {
                    $errors['tour_id'] = 'Choose a published tour.';
                }

                if (! $review->hasEvidence()) {
                    $errors['source_url'] = 'Add a verified source URL or a guest consent reference before publishing.';
                    $errors['consent_reference'] = 'Add a guest consent reference or a verified source URL before publishing.';
                }

                foreach (Locale::cases() as $locale) {
                    $language = strtoupper($locale->value);
                    if (blank($review->translation($locale)?->quote)) {
                        $errors[$locale->value.'.quote'] = "Add the $language review quote before publishing.";
                    }
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }
            }

            $this->audit($actor, $review, $existing ? 'review.update' : 'review.create', [
                'from_visible' => $wasVisible,
                'to_visible' => $wantsVisible,
                'is_featured' => (bool) $review->is_featured,
                'branch' => $review->branch,
                'tour_id' => $review->tour_id,
                'has_evidence' => $review->hasEvidence(),
            ]);

            return $review;
        });

        $this->invalidateCache();

        return $review;
    }

    public function delete(User $actor, Review $review): bool
    {
        $deleted = DB::transaction(function () use ($actor, $review): bool {
            $locked = Review::query()->lockForUpdate()->findOrFail($review->id);
            Gate::forUser($actor)->authorize('delete', $locked);

            $this->audit($actor, $locked, 'review.delete', [
                'was_visible' => (bool) $locked->is_visible,
            ]);

            return (bool) $locked->delete();
        });

        $this->invalidateCache();

        return $deleted;
    }

    public function formData(Review $review): array
    {
        $review->loadMissing('translations');

        $localized = $review->translations->mapWithKeys(fn ($translation): array => [
            $translation->locale->value => $translation->only(self::TRANSLATION_FIELDS),
        ])->all();

        return [
            ...$review->only($review->getFillable()),
            'reviewed_on' => $review->reviewed_on?->toDateString(),
            'is_visible' => $review->is_visible,
            ...$localized,
        ];
    }

    private function saveTranslations(Review $review, array $data): void
    {
        foreach (Locale::cases() as $locale) {
            $values = Arr::only($data[$locale->value] ?? [], self::TRANSLATION_FIELDS);
            if (! collect($values)->contains(fn ($value): bool => filled($value))) {
                $review->translations()->where('locale', $locale->value)->delete();

                continue;
            }

            try {
                $review->translations()->updateOrCreate(['locale' => $locale->value], $values);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $locale->value.'.'));
            }
        }
    }

    private function audit(User $actor, Review $review, string $action, array $safeChanges): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $review->getMorphClass(),
            'entity_id' => $review->id,
            'safe_changes' => json_encode($safeChanges, JSON_THROW_ON_ERROR),
        ]);

        DB::afterCommit(fn () => $this->invalidateCache());
    }

    private function invalidateCache(): void
    {
        app(PublicCache::class)->bump('reviews');
    }
}
