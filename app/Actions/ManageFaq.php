<?php

namespace App\Actions;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManageFaq
{
    public const CACHE_KEY = 'site.faqs';

    private const TRANSLATION_FIELDS = ['question', 'answer'];

    public function save(User $actor, array $data, ?Faq $existing = null): Faq
    {
        $faq = DB::transaction(function () use ($actor, $data, $existing): Faq {
            $faq = $existing ? Faq::query()->lockForUpdate()->findOrFail($existing->id) : new Faq;
            Gate::forUser($actor)->authorize($existing ? 'update' : 'create', $existing ? $faq : Faq::class);

            $wantsVisible = array_key_exists('is_visible', $data)
                ? (bool) $data['is_visible']
                : ($existing ? (bool) $faq->is_visible : false);

            if ($wantsVisible && ! $actor->isOwner()) {
                abort(403, 'Only the owner can publish FAQs.');
            }

            Validator::make($data, [
                'group' => ['required', 'in:'.implode(',', FaqGroup::values())],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'is_visible' => ['boolean'],
            ])->validate();

            $wasVisible = (bool) $faq->is_visible;

            $faq->fill(Arr::only($data, $faq->getFillable()));
            $faq->forceFill(['is_visible' => $wantsVisible])->save();

            $this->saveTranslations($faq, $data);

            if ($wantsVisible) {
                $faq->load('translations');
                $errors = [];
                foreach (Locale::cases() as $locale) {
                    $language = strtoupper($locale->value);
                    $translation = $faq->translation($locale);
                    if (blank($translation?->question)) {
                        $errors[$locale->value.'.question'] = "Add the $language question before publishing.";
                    }
                    if (blank($translation?->answer)) {
                        $errors[$locale->value.'.answer'] = "Add the $language answer before publishing.";
                    }
                }
                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }
            }

            $this->audit($actor, $faq, $existing ? 'faq.update' : 'faq.create', [
                'group' => $faq->group->value,
                'from_visible' => $wasVisible,
                'to_visible' => $wantsVisible,
            ]);

            return $faq;
        });

        $this->invalidateCache();

        return $faq;
    }

    public function delete(User $actor, Faq $faq): bool
    {
        $deleted = DB::transaction(function () use ($actor, $faq): bool {
            $locked = Faq::query()->lockForUpdate()->findOrFail($faq->id);
            Gate::forUser($actor)->authorize('delete', $locked);

            $this->audit($actor, $locked, 'faq.delete', [
                'group' => $locked->group->value,
                'was_visible' => (bool) $locked->is_visible,
            ]);

            return (bool) $locked->delete();
        });

        $this->invalidateCache();

        return $deleted;
    }

    public function formData(Faq $faq): array
    {
        $faq->loadMissing('translations');

        $localized = $faq->translations->mapWithKeys(fn ($translation): array => [
            $translation->locale->value => $translation->only(self::TRANSLATION_FIELDS),
        ])->all();

        return [
            'group' => $faq->group->value,
            'sort_order' => $faq->sort_order,
            'is_visible' => $faq->is_visible,
            ...$localized,
        ];
    }

    private function saveTranslations(Faq $faq, array $data): void
    {
        foreach (Locale::cases() as $locale) {
            $values = Arr::only($data[$locale->value] ?? [], self::TRANSLATION_FIELDS);
            if (! collect($values)->contains(fn ($value): bool => filled($value))) {
                $faq->translations()->where('locale', $locale->value)->delete();

                continue;
            }

            try {
                $faq->translations()->updateOrCreate(['locale' => $locale->value], $values);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), $locale->value.'.'));
            }
        }
    }

    private function audit(User $actor, Faq $faq, string $action, array $safeChanges): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $faq->getMorphClass(),
            'entity_id' => $faq->id,
            'safe_changes' => json_encode($safeChanges, JSON_THROW_ON_ERROR),
        ]);

        DB::afterCommit(fn () => $this->invalidateCache());
    }

    private function invalidateCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $error) {
            report($error);
        }
    }
}
