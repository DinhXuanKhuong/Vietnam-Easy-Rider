<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use Database\Factories\RentalFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class Rental extends Model
{
    /** @use HasFactory<RentalFactory> */
    use HasFactory;

    public const TRANSMISSIONS = ['automatic', 'semi_automatic', 'manual'];

    public const BIKE_TYPES = ['scooter', 'underbone', 'street', 'dual_sport'];

    protected $attributes = [
        'status' => PublishStatus::Draft->value,
    ];

    protected $fillable = [
        'price_vnd', 'price_usd', 'price_vnd_estimated', 'transmission', 'bike_type', 'engine_cc',
    ];

    protected function casts(): array
    {
        return [
            'price_vnd' => 'integer',
            'price_usd' => 'float',
            'price_vnd_estimated' => 'boolean',
            'engine_cc' => 'integer',
            'status' => PublishStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Rental $rental): void {
            Validator::make($rental->getAttributes(), [
                'price_vnd' => ['nullable', 'integer', 'between:0,99999999999999'],
                'price_usd' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,999999999'],
                'price_vnd_estimated' => ['boolean'],
                'transmission' => ['nullable', Rule::in(self::TRANSMISSIONS)],
                'bike_type' => ['nullable', Rule::in(self::BIKE_TYPES)],
                'engine_cc' => ['nullable', 'integer', 'between:1,5000'],
            ])->validate();
        });
    }

    public function translations(): HasMany
    {
        return $this->hasMany(RentalTranslation::class);
    }

    public function translation(Locale $locale): ?RentalTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function gallery(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'rental_media')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('rentals.status', PublishStatus::Published->value)
            ->where('rentals.published_at', '<=', now());
    }
}
