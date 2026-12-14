<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\PriceUnit;
use App\Enums\PublishStatus;
use Database\Factories\TourFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Tour extends Model
{
    /** @use HasFactory<TourFactory> */
    use HasFactory;

    protected $attributes = [
        'duration_nights' => 0,
        'price_unit' => PriceUnit::Person->value,
        'status' => PublishStatus::Draft->value,
        'is_featured' => false,
        'easy_rider' => true,
        'self_riding' => false,
        'quote_only' => false,
    ];

    protected $fillable = [
        'region_id', 'tour_category_id', 'duration_days', 'duration_nights',
        'max_duration_days', 'easy_rider', 'self_riding', 'quote_only',
        'distance_km', 'price_vnd', 'price_usd', 'price_unit', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'duration_nights' => 'integer',
            'distance_km' => 'integer',
            'max_duration_days' => 'integer',
            'easy_rider' => 'boolean',
            'self_riding' => 'boolean',
            'quote_only' => 'boolean',
            'price_vnd' => 'integer',
            'price_usd' => 'integer',
            'price_unit' => PriceUnit::class,
            'status' => PublishStatus::class,
            'published_at' => 'immutable_datetime',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Tour $tour): void {
            Validator::make($tour->getAttributes(), [
                'duration_days' => ['required', 'integer', 'between:1,65535'],
                'duration_nights' => ['required', 'integer', 'min:0', 'lte:duration_days'],
                'max_duration_days' => ['nullable', 'integer', 'gt:duration_days', 'max:65535'],
                'distance_km' => ['nullable', 'integer', 'between:1,65535'],
                'price_vnd' => ['nullable', 'integer', 'between:0,99999999999999'],
                'price_usd' => ['nullable', 'integer', 'between:0,999999999'],
                'price_unit' => ['required'],
            ])->validate();
        });
    }

    public function durationLabel(Locale $locale): string
    {
        return $this->max_duration_days === null
            ? trans_choice('tours.days', $this->duration_days, locale: $locale->value)
            : __('tours.duration_range', ['min' => $this->duration_days, 'max' => $this->max_duration_days], $locale->value);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TourCategory::class, 'tour_category_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourTranslation::class);
    }

    public function translation(Locale $locale): ?TourTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    public function days(): HasMany
    {
        return $this->hasMany(TourDay::class)->orderBy('day_number');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TourStop::class)->orderBy('position');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function gallery(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'tour_media')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('tours.status', PublishStatus::Published->value)
            ->where('tours.published_at', '<=', now());
    }
}
