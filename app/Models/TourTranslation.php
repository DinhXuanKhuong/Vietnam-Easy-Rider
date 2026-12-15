<?php

namespace App\Models;

use Database\Factories\TourTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class TourTranslation extends ContentTranslation
{
    /** @use HasFactory<TourTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'locale', 'title', 'slug', 'excerpt', 'body', 'start_location',
        'end_location', 'included', 'excluded', 'highlights', 'extension', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [...parent::casts(), 'included' => 'array', 'excluded' => 'array', 'highlights' => 'array'];
    }

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (TourTranslation $translation): void {
            foreach (['included', 'excluded', 'highlights'] as $field) {
                $items = $translation->{$field};
                $items = is_array($items) ? array_map(
                    fn ($item) => is_string($item) ? trim(strip_tags($item)) : $item,
                    $items,
                ) : $items;

                Validator::make([$field => $items], [
                    $field => ['nullable', 'array', 'list'],
                    $field.'.*' => ['required', 'string', 'max:255'],
                ])->validate();

                $translation->{$field} = $items;
            }
        });
    }

    protected function textRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'extension' => ['nullable', 'string'],
            'start_location' => ['nullable', 'string', 'max:255'],
            'end_location' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function urlRules(): array
    {
        return ['slug' => $this->slugRules()];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
