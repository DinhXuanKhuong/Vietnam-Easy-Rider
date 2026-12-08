<?php

namespace App\Policies;

use App\Enums\PublishStatus;
use App\Models\Tour;
use App\Models\User;
use Filament\Facades\Filament;

class TourPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Tour $tour): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Tour $tour): bool
    {
        return $this->create($user) && $tour->status === PublishStatus::Draft;
    }

    public function replicate(User $user, Tour $tour): bool
    {
        return $this->view($user, $tour) && $this->create($user);
    }

    public function delete(User $user, Tour $tour): bool
    {
        return $user->isOwner() && $tour->status === PublishStatus::Draft;
    }
}
