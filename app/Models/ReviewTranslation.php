<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewTranslation extends ContentTranslation
{
    protected $fillable = [
        'locale', 'quote',
    ];

    protected function textRules(): array
    {
        return [
            'quote' => ['required', 'string'],
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
