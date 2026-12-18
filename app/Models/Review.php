<?php

namespace App\Models;

use App\Enums\Locale;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    public const BRANCHES = ['buon_ma_thuot', 'da_lat'];

    public const DA_LAT_MAP = 'https://maps.app.goo.gl/vRnAvnJg5rNQ6oYc7';

    protected $attributes = [
        'sort_order' => 0,
        'is_featured' => false,
        'is_visible' => false,
    ];

    protected $fillable = [
        'display_name', 'rating', 'source_label', 'source_url',
        'consent_reference', 'reviewed_on', 'sort_order', 'is_featured', 'branch', 'tour_id',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'reviewed_on' => 'immutable_date',
            'sort_order' => 'integer',
            'is_featured' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Review $review): void {
            if (is_string($review->display_name)) {
                $review->display_name = trim(strip_tags($review->display_name));
            }
            foreach (['source_label', 'consent_reference'] as $field) {
                if (is_string($review->{$field})) {
                    $clean = trim(strip_tags($review->{$field}));
                    $review->{$field} = $clean === '' ? null : $clean;
                }
            }
            if (is_string($review->source_url)) {
                $cleanUrl = trim($review->source_url);
                $review->source_url = $cleanUrl === '' ? null : $cleanUrl;
            }

            Validator::make($review->getAttributes(), [
                'display_name' => ['required', 'string', 'max:120'],
                'rating' => ['nullable', 'integer', 'between:1,5'],
                'source_label' => ['nullable', 'string', 'max:80'],
                'source_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
                'consent_reference' => ['nullable', 'string', 'max:255'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            ])->validate();
        });
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ReviewTranslation::class);
    }

    public function translation(Locale $locale): ?ReviewTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    public function hasEvidence(): bool
    {
        return filled($this->source_url) || filled($this->consent_reference);
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('reviews.is_visible', true);
    }
}
