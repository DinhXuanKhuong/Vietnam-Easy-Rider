<?php

namespace App\Models;

use App\Enums\Locale;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

abstract class ContentTranslation extends Model
{
    protected function casts(): array
    {
        return ['locale' => Locale::class];
    }

    protected static function booted(): void
    {
        static::saving(function (ContentTranslation $translation): void {
            $textRules = $translation->textRules();
            foreach (array_keys($textRules) as $field) {
                $text = $translation->{$field};
                if (is_string($text)) {
                    $translation->{$field} = trim(strip_tags($text));
                }
            }

            Validator::make($translation->getAttributes(), [
                'locale' => ['required', 'in:'.implode(',', Locale::values())],
                ...$textRules,
                ...$translation->urlRules(),
            ])->validate();
        });

        $refreshSearchText = static function (ContentTranslation $translation): void {
            $translation->forceFill(SearchText::document($translation->getTable(), $translation->getAttributes()));
        };
        static::creating($refreshSearchText);
        static::updating($refreshSearchText);
    }

    abstract protected function textRules(): array;

    protected function urlRules(): array
    {
        return [];
    }

    protected function slugRules(): array
    {
        return ['required', 'string', 'max:160', 'regex:/\\A[a-z0-9]+(?:-[a-z0-9]+)*\\z/'];
    }
}
