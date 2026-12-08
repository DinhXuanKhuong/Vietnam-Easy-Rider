<?php

namespace App\Actions;

use App\Enums\LessonPriceUnit;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\LessonService;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageLessonService
{
    private const TRANSLATION_FIELDS = [
        'title', 'body', 'price_unit_label', 'meta_title', 'meta_description',
    ];

    public const REQUIRED_TRANSLATION_FIELDS = [
        'title' => 'title',
        'body' => 'description',
    ];

    public function save(User $actor, array $data, ?LessonService $existing = null): LessonService
    {
        return $this->persist($actor, $data, $existing);
    }

    public function updatePublished(User $actor, LessonService $existing, array $data): LessonService
    {
        return $this->persist($actor, $data, $existing, published: true);
    }

    private function persist(User $actor, array $data, ?LessonService $existing, bool $published = false): LessonService
    {
        return DB::transaction(function () use ($actor, $data, $existing, $published): LessonService {
            $lesson = $existing ? LessonService::query()->lockForUpdate()->findOrFail($existing->id) : new LessonService;
            Gate::forUser($actor)->authorize($existing ? ($published ? 'updatePublished' : 'saveDraft') : 'create', $existing ? $lesson : LessonService::class);

            Validator::make($data, [
                'price_unit' => ['required', Rule::enum(LessonPriceUnit::class)],
                'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            ])->validate();

            $cover = filled($data['cover_media_id'] ?? null) ? (int) $data['cover_media_id'] : null;
            if ($cover !== $lesson->cover_media_id) {
                abort_unless($lesson->status === PublishStatus::Draft || $actor->isOwner(), 403);
            }

            $lesson->fill(Arr::only($data, $lesson->getFillable()));
            $lesson->forceFill(['cover_media_id' => $cover])->save();
            $this->saveTranslations($lesson, $data, self::TRANSLATION_FIELDS);

            if ($published) {
                app(LessonServicePublication::class)->recordPublicUpdate($actor, $lesson);
            }

            return $lesson;
        });
    }

    public function formData(LessonService $lessonService): array
    {
        $lessonService->loadMissing('translations');

        return [
            ...$lessonService->only($lessonService->getFillable()),
            'price_unit' => $lessonService->price_unit->value,
            'cover_media_id' => $lessonService->cover_media_id,
            ...$this->localizedData($lessonService, self::TRANSLATION_FIELDS),
        ];
    }

    private function localizedData(Model $parent, array $fields): array
    {
        return $parent->translations->mapWithKeys(fn (Model $translation): array => [
            $translation->locale->value => $translation->only($fields),
        ])->all();
    }

    private function saveTranslations(Model $parent, array $data, array $fields): void
    {
        foreach (Locale::cases() as $locale) {
            $values = Arr::only($data[$locale->value] ?? [], $fields);
            if (! collect($values)->contains(fn ($value): bool => filled($value))) {
                $parent->translations()->where('locale', $locale->value)->delete();

                continue;
            }

            $prefix = $locale->value.'.';
            try {
                $parent->translations()->updateOrCreate(['locale' => $locale->value], $values);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $prefix));
            }
        }
    }
}
