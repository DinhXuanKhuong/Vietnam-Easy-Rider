<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => PublishStatus::Draft->value,
        'is_featured' => false,
    ];

    protected $fillable = [
        'article_category_id', 'author_display_name', 'is_featured', 'destination_key',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'published_at' => 'immutable_datetime',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            if (is_string($article->author_display_name)) {
                $clean = trim(strip_tags($article->author_display_name));
                $article->author_display_name = $clean === '' ? null : $clean;
            }

            Validator::make($article->getAttributes(), [
                'author_display_name' => ['nullable', 'string', 'max:120'],
            ])->validate();
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ArticleTranslation::class);
    }

    public function translation(Locale $locale): ?ArticleTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function relatedTours(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'article_tour');
    }

    public function relatedRentals(): BelongsToMany
    {
        return $this->belongsToMany(Rental::class, 'article_rental');
    }

    public function authorDisplayName(): string
    {
        return $this->author_display_name ?: ($this->author?->name ?: 'Vietnam Easy Rider');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('articles.status', PublishStatus::Published->value)
            ->where('articles.published_at', '<=', now());
    }
}
