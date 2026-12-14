<?php

namespace App\Models;

use Database\Factories\TourDayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class TourDay extends Model
{
    /** @use HasFactory<TourDayFactory> */
    use HasFactory;

    public const DETAIL_FIELDS = ['distance_km', 'riding_minutes'];

    protected $fillable = ['tour_id', 'day_number', 'media_id', ...self::DETAIL_FIELDS];

    protected function casts(): array
    {
        return ['day_number' => 'integer', 'distance_km' => 'integer', 'riding_minutes' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (TourDay $day): void {
            Validator::make($day->getAttributes(), [
                'day_number' => ['required', 'integer', 'between:1,65535'],
                'distance_km' => ['nullable', 'integer', 'between:0,65535'],
                'riding_minutes' => ['nullable', 'integer', 'between:0,1440'],
            ])->validate();
        });
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourDayTranslation::class);
    }
}
