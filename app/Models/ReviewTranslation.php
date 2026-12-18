<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewTranslation extends ContentTranslation
{
    protected $fillable = [
        'locale', 'quote', 'route_context',
    ];

    protected function textRules(): array
    {
        return [
            'quote' => ['required', 'string'],
            'route_context' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
