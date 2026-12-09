<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqTranslation extends ContentTranslation
{
    protected $fillable = [
        'locale', 'question', 'answer',
    ];

    protected function textRules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ];
    }

    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class);
    }
}
