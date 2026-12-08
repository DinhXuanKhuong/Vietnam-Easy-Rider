<?php

namespace App\Models;

use App\Enums\Locale;
use Database\Factories\RegionTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class RegionTranslation extends Model
{
    /** @use HasFactory<RegionTranslationFactory> */
    use HasFactory;

    protected $fillable = ['locale', 'slug', 'name', 'description', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return ['locale' => Locale::class];
    }

    protected static function booted(): void
    {
        static::saving(function (RegionTranslation $translation): void {
            foreach (['name', 'description', 'meta_title', 'meta_description'] as $field) {
                $text = $translation->{$field};
                $translation->{$field} = $text === null ? null : trim(strip_tags($text));
            }

            Validator::make($translation->getAttributes(), [
                'locale' => ['required', 'in:'.implode(',', Locale::values())],
                'slug' => ['required', 'string', 'max:160', 'regex:/\\A[a-z0-9]+(?:-[a-z0-9]+)*\\z/'],
                'name' => ['required', 'string', 'max:255'],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:255'],
            ])->validate();
        });
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
