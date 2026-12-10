<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaTranslation extends ContentTranslation
{
    protected $fillable = ['locale', 'alt_text', 'caption'];

    protected function textRules(): array
    {
        return [
            'alt_text' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
