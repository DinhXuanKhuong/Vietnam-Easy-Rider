<?php

namespace App\Models;

use Database\Factories\LessonServiceTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonServiceTranslation extends ContentTranslation
{
    /** @use HasFactory<LessonServiceTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'locale', 'title', 'body', 'price_unit_label', 'meta_title', 'meta_description',
    ];

    protected function textRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'price_unit_label' => ['nullable', 'string', 'max:120'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function lessonService(): BelongsTo
    {
        return $this->belongsTo(LessonService::class);
    }
}
