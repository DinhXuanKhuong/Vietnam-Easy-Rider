<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\LessonService;
use App\Models\Media;
use App\Models\User;
use App\Services\PublicLessons;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LessonServicePublication
{
    public function publish(User $actor, LessonService $lessonService): void
    {
        DB::transaction(function () use ($actor, $lessonService): void {
            $record = $this->lock($lessonService);
            Gate::forUser($actor)->authorize('publish', $record);
            $this->validate($record);
            $record->forceFill(['status' => PublishStatus::Published, 'published_at' => now()])->save();
            $this->audit($actor, $record, 'lesson_service.publish', PublishStatus::Draft);
        });
    }

    public function archive(User $actor, LessonService $lessonService): void
    {
        $this->transition($actor, $lessonService, 'archive', PublishStatus::Archived);
    }

    public function reopen(User $actor, LessonService $lessonService): void
    {
        $this->transition($actor, $lessonService, 'reopen', PublishStatus::Draft);
    }

    public function recordPublicUpdate(User $actor, LessonService $lessonService): void
    {
        Gate::forUser($actor)->authorize('updatePublished', $lessonService);
        $this->validate($lessonService);
        $this->audit($actor, $lessonService, 'lesson_service.update_published', PublishStatus::Published);
    }

    private function transition(User $actor, LessonService $lessonService, string $ability, PublishStatus $status): void
    {
        DB::transaction(function () use ($actor, $lessonService, $ability, $status): void {
            $record = $this->lock($lessonService);
            Gate::forUser($actor)->authorize($ability, $record);
            $before = $record->status;
            $record->forceFill(['status' => $status])->save();
            $this->audit($actor, $record, 'lesson_service.'.$ability, $before);
        });
    }

    private function lock(LessonService $lessonService): LessonService
    {
        return LessonService::query()->lockForUpdate()->findOrFail($lessonService->id);
    }

    private function validate(LessonService $lessonService): void
    {
        $lessonService->load(['translations', 'cover.translations']);

        $errors = [];
        if ($lessonService->price_vnd === null) {
            $errors['price_vnd'] = 'Enter a lesson price in VND.';
        }

        foreach (Locale::cases() as $locale) {
            $language = strtoupper($locale->value);
            $translation = $lessonService->translation($locale);
            foreach (ManageLessonService::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                if (blank($translation?->{$field})) {
                    $errors[$locale->value.'.'.$field] = "Add the $language $label.";
                }
            }
        }

        if ($lessonService->cover) {
            $this->validateImage($lessonService->cover, $errors);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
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

    private function audit(User $actor, LessonService $lessonService, string $action, PublishStatus $before): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $lessonService->getMorphClass(),
            'entity_id' => $lessonService->id,
            'safe_changes' => json_encode(['from' => $before->value, 'to' => $lessonService->status->value], JSON_THROW_ON_ERROR),
        ]);
        DB::afterCommit(fn () => app(PublicLessons::class)->invalidate());
    }
}
