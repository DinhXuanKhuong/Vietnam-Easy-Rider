<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Media;
use App\Models\Tour;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Services\PublicTours;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TourPublication
{
    public function publish(User $actor, Tour $tour): void
    {
        DB::transaction(function () use ($actor, $tour): void {
            $record = $this->lock($tour);
            Gate::forUser($actor)->authorize('publish', $record);
            $this->validateAndReserve($record);
            $record->forceFill(['status' => PublishStatus::Published, 'published_at' => now()])->save();
            $this->audit($actor, $record, 'tour.publish', PublishStatus::Draft);
        });

        app(PublicTours::class)->invalidate();
    }

    public function archive(User $actor, Tour $tour): void
    {
        $this->transition($actor, $tour, 'archive', PublishStatus::Archived);
    }

    public function reopen(User $actor, Tour $tour): void
    {
        $this->transition($actor, $tour, 'reopen', PublishStatus::Draft);
    }

    public function recordPublicUpdate(User $actor, Tour $tour): void
    {
        Gate::forUser($actor)->authorize('updatePublished', $tour);
        $this->validateAndReserve($tour);
        $this->audit($actor, $tour, 'tour.update_published', PublishStatus::Published);
    }

    private function transition(User $actor, Tour $tour, string $ability, PublishStatus $status): void
    {
        DB::transaction(function () use ($actor, $tour, $ability, $status): void {
            $record = $this->lock($tour);
            Gate::forUser($actor)->authorize($ability, $record);
            $before = $record->status;
            $record->forceFill(['status' => $status])->save();
            $this->audit($actor, $record, 'tour.'.$ability, $before);
        });

        app(PublicTours::class)->invalidate();
    }

    private function lock(Tour $tour): Tour
    {
        return Tour::query()->lockForUpdate()->findOrFail($tour->id);
    }

    private function validateAndReserve(Tour $tour): void
    {
        $tour->load(['translations', 'days.translations', 'days.media.translations', 'stops.translations',
            'cover.translations', 'gallery.translations', 'region.translations', 'category.translations']);

        $errors = [];
        if ($tour->price_vnd === null && ! $tour->quote_only) {
            $errors['price_vnd'] = 'Set the daily VND price or enable pricing by request.';
        }
        if (! $tour->easy_rider && ! $tour->self_riding) {
            $errors['easy_rider'] = 'Enable at least one riding format.';
        }
        if (! $tour->cover) {
            $errors['cover_media_id'] = 'Choose a cover image.';
        }
        if ($tour->days->pluck('day_number')->all() !== range(1, $tour->duration_days)) {
            $errors['days'] = 'Add an itinerary entry for every day in order.';
        }

        foreach (Locale::cases() as $locale) {
            $language = strtoupper($locale->value);
            $translation = $tour->translation($locale);
            foreach (ManageTourDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                if (blank($translation?->{$field})) {
                    $errors[$locale->value.'.'.$field] = "Add the $language $label.";
                }
            }
            if ($tour->max_duration_days !== null && blank($translation?->extension)) {
                $errors[$locale->value.'.extension'] = "Describe the longer itinerary in $language.";
            }
            if ($translation && PublicTours::isLegacyPage($locale, $translation->slug)) {
                $errors[$locale->value.'.slug'] = "The $language slug is already used by a tour page.";
            }
            foreach (['region' => 'region_id', 'category' => 'tour_category_id'] as $relation => $field) {
                $term = $tour->{$relation};
                if (! $term || $term->status === PublishStatus::Archived || ! $term->translations->contains('locale', '===', $locale)) {
                    $errors[$field.'.'.$locale->value] = "Choose a $relation with a $language name.";
                }
            }
            foreach ($tour->days as $day) {
                $dayText = $day->translations->firstWhere('locale', '===', $locale);
                if (blank($dayText?->title) || blank($dayText?->description) || blank($dayText?->destination)) {
                    $errors['days.'.($day->day_number - 1).'.'.$locale->value] = "Complete the $language title, description and destination for day ".$day->day_number.'.';
                }
            }
            foreach ($tour->stops as $stop) {
                if (! $stop->translations->contains('locale', '===', $locale)) {
                    $errors['stops.'.($stop->position - 1).'.'.$locale->value] = "Add the $language name for stop ".$stop->position.'.';
                }
            }
        }

        $images = $tour->gallery->concat($tour->days->pluck('media'))->push($tour->cover)->filter()->unique('id');
        foreach ($images as $image) {
            $this->validateImage($image, $errors);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($tour->translations as $translation) {
            $claim = TourPublicSlug::query()->firstOrCreate([
                'locale' => $translation->locale->value,
                'slug' => $translation->slug,
            ], ['tour_id' => $tour->id]);
            if ((int) $claim->tour_id !== $tour->id) {
                throw ValidationException::withMessages([
                    $translation->locale->value.'.slug' => 'This slug was previously published by another tour.',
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

    private function audit(User $actor, Tour $tour, string $action, PublishStatus $before): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $tour->getMorphClass(),
            'entity_id' => $tour->id,
            'safe_changes' => json_encode(['from' => $before->value, 'to' => $tour->status->value], JSON_THROW_ON_ERROR),
        ]);
        DB::afterCommit(fn () => app(PublicTours::class)->invalidate());
    }
}
