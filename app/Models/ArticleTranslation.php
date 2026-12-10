<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use Database\Factories\ArticleTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class ArticleTranslation extends ContentTranslation
{
    /** @use HasFactory<ArticleTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'locale', 'slug', 'title', 'excerpt', 'body', 'meta_title', 'meta_description',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (ArticleTranslation $translation): void {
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
            'excerpt' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function urlRules(): array
    {
        return ['slug' => $this->slugRules()];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
