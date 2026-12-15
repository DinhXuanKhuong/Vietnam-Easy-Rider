<?php

namespace App\Actions;

use App\Enums\PublishStatus;
use App\Models\Media;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SaveTourMedia
{
    /** @param list<int> $gallery */
    public function handle(User $actor, Tour $tour, ?int $cover, array $gallery): void
    {
        Gate::forUser($actor)->authorize('create', Media::class);

        DB::transaction(function () use ($actor, $tour, $cover, $gallery): void {
            $lockedTour = Tour::query()->lockForUpdate()->findOrFail($tour->id);
            // Only Owners may change images on a tour that is no longer a draft.
            abort_unless($lockedTour->status === PublishStatus::Draft || $actor->isOwner(), 403);

            Validator::make(['cover' => $cover, 'gallery' => $gallery], [
                'cover' => ['nullable', 'integer', Rule::exists('media', 'id')],
                'gallery' => ['present', 'array', 'list', 'max:20'],
                'gallery.*' => ['required', 'integer', 'distinct', Rule::exists('media', 'id')],
            ])->validate();

            $positions = [];
            foreach ($gallery as $index => $id) {
                $positions[$id] = ['sort_order' => $index + 1];
            }

            $lockedTour->forceFill(['cover_media_id' => $cover])->save();
            $lockedTour->gallery()->sync($positions);
            $tour->refresh();
        });
    }
}
