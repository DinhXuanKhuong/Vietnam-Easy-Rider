<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class PageTranslation extends ContentTranslation
{
    protected $fillable = [
        'locale', 'title', 'summary', 'body', 'meta_title', 'meta_description',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (PageTranslation $translation): void {
            if (is_string($translation->body)) {
                $translation->body = app(HtmlSanitizer::class)->sanitize($translation->body);
            }

            Validator::make(['body' => $translation->body], [
                'body' => ['nullable', 'string'],
            ])->validate();
        });
    }

    protected function textRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
