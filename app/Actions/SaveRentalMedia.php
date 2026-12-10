<?php

namespace App\Actions;

use App\Enums\PublishStatus;
use App\Models\Media;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SaveRentalMedia
{
    /** @param list<int> $gallery */
    public function handle(User $actor, Rental $rental, ?int $cover, array $gallery): void
    {
        Gate::forUser($actor)->authorize('create', Media::class);

        DB::transaction(function () use ($actor, $rental, $cover, $gallery): void {
            $lockedRental = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            // Only Owners may change images on a rental that is no longer a draft.
            abort_unless($lockedRental->status === PublishStatus::Draft || $actor->isOwner(), 403);

            Validator::make(['cover' => $cover, 'gallery' => $gallery], [
                'cover' => ['nullable', 'integer', Rule::exists('media', 'id')],
                'gallery' => ['present', 'array', 'list', 'max:20'],
                'gallery.*' => ['required', 'integer', 'distinct', Rule::exists('media', 'id')],
            ])->validate();

            $positions = [];
            foreach ($gallery as $index => $id) {
                $positions[$id] = ['sort_order' => $index + 1];
            }

            $lockedRental->forceFill(['cover_media_id' => $cover])->save();
            $lockedRental->gallery()->sync($positions);
            $rental->refresh();
        });
    }
}
