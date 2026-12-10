<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use Database\Factories\ArticleCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleCategory extends Model
{
    /** @use HasFactory<ArticleCategoryFactory> */
    use HasFactory;

    protected $attributes = ['status' => PublishStatus::Draft->value];

    protected $fillable = ['sort_order'];

    protected function casts(): array
    {
        return ['status' => PublishStatus::class, 'sort_order' => 'integer'];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ArticleCategoryTranslation::class);
    }

    public function translation(Locale $locale): ?ArticleCategoryTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
