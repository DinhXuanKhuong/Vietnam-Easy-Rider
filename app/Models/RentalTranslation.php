<?php

namespace App\Models;

use Database\Factories\RentalTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalTranslation extends ContentTranslation
{
    /** @use HasFactory<RentalTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'locale', 'title', 'slug', 'excerpt', 'body', 'specifications', 'experience', 'luggage', 'terrain', 'accessories', 'meta_title', 'meta_description',
    ];

    protected function textRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'specifications' => ['nullable', 'string'],
            'experience' => ['nullable', 'string', 'max:255'],
            'luggage' => ['nullable', 'string', 'max:255'],
            'terrain' => ['nullable', 'string', 'max:255'],
            'accessories' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function urlRules(): array
    {
        return ['slug' => $this->slugRules()];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }
}
