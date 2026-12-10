<?php

namespace App\Policies;

use App\Enums\PublishStatus;
use App\Models\LessonService;
use App\Models\User;
use Filament\Facades\Filament;

class LessonServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, LessonService $lessonService): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && ! LessonService::query()->exists();
    }

    public function update(User $user, LessonService $lessonService): bool
    {
        return $this->saveDraft($user, $lessonService) || $this->updatePublished($user, $lessonService);
    }

    public function saveDraft(User $user, LessonService $lessonService): bool
    {
        return $this->viewAny($user) && $lessonService->status === PublishStatus::Draft;
    }

    public function updatePublished(User $user, LessonService $lessonService): bool
    {
        return $user->isOwner() && $lessonService->status === PublishStatus::Published;
    }

    public function publish(User $user, LessonService $lessonService): bool
    {
        return $user->isOwner() && $lessonService->status === PublishStatus::Draft;
    }

    public function archive(User $user, LessonService $lessonService): bool
    {
        return $this->updatePublished($user, $lessonService);
    }

    public function reopen(User $user, LessonService $lessonService): bool
    {
        return $user->isOwner() && $lessonService->status === PublishStatus::Archived;
    }

    public function delete(User $user, LessonService $lessonService): bool
    {
        return false;
    }
}
