<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        return $user->isOwner();
    }

    public function transition(User $user, Inquiry $inquiry): bool
    {
        return $user->isOwner();
    }

    public function assign(User $user, Inquiry $inquiry): bool
    {
        return $user->isOwner();
    }

    public function addNote(User $user, Inquiry $inquiry): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Inquiry $inquiry): bool
    {
        return false;
    }
}
