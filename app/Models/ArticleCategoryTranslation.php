<?php

namespace App\Models;

use Database\Factories\ArticleCategoryTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleCategoryTranslation extends ContentTranslation
{
    /** @use HasFactory<ArticleCategoryTranslationFactory> */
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }
}
