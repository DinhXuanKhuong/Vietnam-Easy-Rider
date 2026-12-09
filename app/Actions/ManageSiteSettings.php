<?php

namespace App\Actions;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SiteSettings;
use App\Support\DirectContactLinks;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageSiteSettings
{
    private const URL_FIELDS = [
        'whatsapp_url',
        'zalo_url',
        'instagram_url',
        'facebook_url',
    ];

    private const INT_FIELDS = [
        'logo_media_id',
        'image_media_id',
        'vnd_per_usd',
    ];

    private const BOOL_FIELDS = [
        'show_usd_reference',
    ];

    /** @return array<string, array<string, mixed>> */
    public function save(User $actor, array $data): array
    {
        Gate::forUser($actor)->authorize('manage', SiteSetting::class);

        $defaults = SiteSettings::defaults();
        $unknownErrors = [];

        foreach ($data as $group => $values) {
            if (! is_string($group) || ! in_array($group, SiteSettings::ALLOWED_KEYS, true)) {
                $unknownErrors[(string) $group] = 'This setting group is not allowed.';

                continue;
            }
            if (! is_array($values)) {
                $unknownErrors[$group] = 'Setting group must be an array of fields.';

                continue;
            }

            $allowedFields = array_keys($defaults[$group]);
            foreach (array_keys($values) as $field) {
                if (! is_string($field) || ! in_array($field, $allowedFields, true)) {
                    $unknownErrors[$group.'.'.$field] = 'This setting key is not allowed.';
                }
            }
        }

        if ($unknownErrors !== []) {
            throw ValidationException::withMessages($unknownErrors);
        }

        $current = app(SiteSettings::class)->all();
        $merged = [];
        foreach (SiteSettings::ALLOWED_KEYS as $group) {
            $incoming = $data[$group] ?? [];
            $merged[$group] = $this->sanitizeGroup($group, array_merge($current[$group], $incoming));
        }

        Validator::make($merged, [
            'brand.site_name' => ['required', 'string', 'max:120'],
            'brand.tagline_en' => ['nullable', 'string', 'max:255'],
            'brand.tagline_vi' => ['nullable', 'string', 'max:255'],
            'brand.logo_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],

            'contact.phone' => ['nullable', 'string', 'max:40', 'regex:/\A[+0-9()\-\s.]+\z/'],
            'contact.email' => ['nullable', 'email', 'max:160'],
            'contact.address_en' => ['nullable', 'string', 'max:255'],
            'contact.address_vi' => ['nullable', 'string', 'max:255'],
            'contact.whatsapp_url' => [
                'nullable',
                'string',
                'max:500',
                'url:https',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ! DirectContactLinks::isValidWhatsAppUrl($value)) {
                        $fail('WhatsApp URL must be an official https://wa.me/<international-number> link without query parameters.');
                    }
                },
            ],
            'contact.zalo_url' => [
                'nullable',
                'string',
                'max:500',
                'url:https',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ! DirectContactLinks::isValidZaloUrl($value)) {
                        $fail('Zalo URL must be an official https://zalo.me/<id> or https://oa.zalo.me/<id> link without query parameters.');
                    }
                },
            ],
            'contact.instagram_url' => ['nullable', 'string', 'max:500', 'url:https'],
            'contact.facebook_url' => ['nullable', 'string', 'max:500', 'url:https'],

            'cta.primary_label_en' => ['nullable', 'string', 'max:80'],
            'cta.primary_label_vi' => ['nullable', 'string', 'max:80'],
            'cta.secondary_label_en' => ['nullable', 'string', 'max:80'],
            'cta.secondary_label_vi' => ['nullable', 'string', 'max:80'],
            'cta.booking_note_en' => ['nullable', 'string', 'max:255'],
            'cta.booking_note_vi' => ['nullable', 'string', 'max:255'],

            'hero.eyebrow_en' => ['nullable', 'string', 'max:120'],
            'hero.eyebrow_vi' => ['nullable', 'string', 'max:120'],
            'hero.headline_en' => ['nullable', 'string', 'max:180'],
            'hero.headline_vi' => ['nullable', 'string', 'max:180'],
            'hero.subheadline_en' => ['nullable', 'string', 'max:400'],
            'hero.subheadline_vi' => ['nullable', 'string', 'max:400'],
            'hero.image_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],

            'footer.about_en' => ['nullable', 'string', 'max:400'],
            'footer.about_vi' => ['nullable', 'string', 'max:400'],
            'footer.copyright_en' => ['nullable', 'string', 'max:160'],
            'footer.copyright_vi' => ['nullable', 'string', 'max:160'],

            'currency.show_usd_reference' => ['boolean'],
            'currency.vnd_per_usd' => ['nullable', 'integer', 'min:1000', 'max:1000000', 'required_if:currency.show_usd_reference,true'],
        ])->validate();

        $groupsToSave = array_values(array_intersect(SiteSettings::ALLOWED_KEYS, array_keys($data)));

        DB::transaction(function () use ($actor, $merged, $groupsToSave): void {
            foreach ($groupsToSave as $group) {
                SiteSetting::query()->updateOrCreate(
                    ['key' => $group],
                    ['value' => $merged[$group]],
                );
            }

            if ($groupsToSave !== []) {
                DB::table('audit_logs')->insert([
                    'actor_id' => $actor->id,
                    'action' => 'site_settings.update',
                    'entity_type' => 'site_settings',
                    'entity_id' => 0,
                    'safe_changes' => json_encode(['groups' => $groupsToSave], JSON_THROW_ON_ERROR),
                ]);
            }

            DB::afterCommit(fn () => app(SiteSettings::class)->invalidate());
        });

        app(SiteSettings::class)->invalidate();

        return $merged;
    }

    /** @return array<string, mixed> */
    private function sanitizeGroup(string $group, array $values): array
    {
        $sanitized = [];
        foreach ($values as $field => $value) {
            if (in_array($field, self::BOOL_FIELDS, true)) {
                $sanitized[$field] = (bool) $value;
            } elseif (in_array($field, self::INT_FIELDS, true)) {
                $sanitized[$field] = filled($value) ? (int) $value : null;
            } elseif (in_array($field, self::URL_FIELDS, true)) {
                $trimmed = is_string($value) ? trim($value) : '';
                $sanitized[$field] = $trimmed === '' ? null : $trimmed;
            } elseif (is_string($value)) {
                $clean = trim(strip_tags($value));
                $sanitized[$field] = $clean === '' && $field !== 'site_name' ? null : $clean;
            } else {
                $sanitized[$field] = $value;
            }
        }

        return $sanitized;
    }
}
