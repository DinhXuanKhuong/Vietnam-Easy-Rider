<?php

namespace App\Models;

use Database\Factories\RegionTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegionTranslation extends ContentTranslation
{
    /** @use HasFactory<RegionTranslationFactory> */
    use HasFactory;

    protected $fillable = ['locale', 'slug', 'name', 'description', 'meta_title', 'meta_description'];

    protected function textRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function urlRules(): array
    {
        return ['slug' => $this->slugRules()];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
