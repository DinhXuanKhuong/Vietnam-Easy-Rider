<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Media;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\User;
use App\Services\PublicRentals;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RentalPublication
{
    public function publish(User $actor, Rental $rental): void
    {
        DB::transaction(function () use ($actor, $rental): void {
            $record = $this->lock($rental);
            Gate::forUser($actor)->authorize('publish', $record);
            $this->validateAndReserve($record);
            $record->forceFill(['status' => PublishStatus::Published, 'published_at' => now()])->save();
            $this->audit($actor, $record, 'rental.publish', PublishStatus::Draft);
        });
    }

    public function archive(User $actor, Rental $rental): void
    {
        $this->transition($actor, $rental, 'archive', PublishStatus::Archived);
    }

    public function reopen(User $actor, Rental $rental): void
    {
        $this->transition($actor, $rental, 'reopen', PublishStatus::Draft);
    }

    public function recordPublicUpdate(User $actor, Rental $rental): void
    {
        Gate::forUser($actor)->authorize('updatePublished', $rental);
        $this->validateAndReserve($rental);
        $this->audit($actor, $rental, 'rental.update_published', PublishStatus::Published);
    }

    private function transition(User $actor, Rental $rental, string $ability, PublishStatus $status): void
    {
        DB::transaction(function () use ($actor, $rental, $ability, $status): void {
            $record = $this->lock($rental);
            Gate::forUser($actor)->authorize($ability, $record);
            $before = $record->status;
            $record->forceFill(['status' => $status])->save();
            $this->audit($actor, $record, 'rental.'.$ability, $before);
        });
    }

    private function lock(Rental $rental): Rental
    {
        return Rental::query()->lockForUpdate()->findOrFail($rental->id);
    }

    private function validateAndReserve(Rental $rental): void
    {
        $rental->load(['translations', 'cover.translations', 'gallery.translations']);

        $errors = [];
        if ($rental->price_vnd === null && $rental->price_usd === null) {
            $errors['price_vnd'] = 'Enter a listed daily rental price in VND or USD.';
        }
        if (! $rental->cover) {
            $errors['cover_media_id'] = 'Choose a cover image.';
        }

        foreach (Locale::cases() as $locale) {
            $language = strtoupper($locale->value);
            $translation = $rental->translation($locale);
            foreach (ManageRentalDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                if (blank($translation?->{$field})) {
                    $errors[$locale->value.'.'.$field] = "Add the $language $label.";
                }
            }
            if ($translation && PublicRentals::isLegacyPage($locale, $translation->slug)) {
                $errors[$locale->value.'.slug'] = "The $language slug is already used by a rental page.";
            }
        }

        $images = $rental->gallery->concat([$rental->cover])->filter()->unique('id');
        foreach ($images as $image) {
            $this->validateImage($image, $errors);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($rental->translations as $translation) {
            $claim = RentalPublicSlug::query()->firstOrCreate([
                'locale' => $translation->locale->value,
                'slug' => $translation->slug,
            ], ['rental_id' => $rental->id]);
            if ((int) $claim->rental_id !== $rental->id) {
                throw ValidationException::withMessages([
                    $translation->locale->value.'.slug' => 'This slug was previously published by another rental.',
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

    private function audit(User $actor, Rental $rental, string $action, PublishStatus $before): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $rental->getMorphClass(),
            'entity_id' => $rental->id,
            'safe_changes' => json_encode(['from' => $before->value, 'to' => $rental->status->value], JSON_THROW_ON_ERROR),
        ]);
        DB::afterCommit(fn () => app(PublicRentals::class)->invalidate());
    }
}
