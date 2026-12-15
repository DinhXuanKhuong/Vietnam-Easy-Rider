<?php

namespace App\Policies;

use App\Models\Faq;
use App\Models\User;
use Filament\Facades\Filament;

class FaqPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Faq $faq): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Faq $faq): bool
    {
        return $user->isOwner() || ($this->viewAny($user) && ! $faq->is_visible);
    }

    public function publish(User $user, Faq $faq): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Faq $faq): bool
    {
        return $user->isOwner();
    }
}
