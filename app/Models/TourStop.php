<?php

namespace App\Models;

use Database\Factories\TourStopFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class TourStop extends Model
{
    /** @use HasFactory<TourStopFactory> */
    use HasFactory;

    protected $fillable = ['tour_id', 'position', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (TourStop $stop): void {
            Validator::make($stop->getAttributes(), [
                'position' => ['required', 'integer', 'between:1,65535'],
                'latitude' => ['required', 'numeric', 'decimal:0,6', 'between:-90,90'],
                'longitude' => ['required', 'numeric', 'decimal:0,6', 'between:-180,180'],
            ])->validate();
        });
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourStopTranslation::class);
    }

    public function mapUrl(): ?string
    {
        $latitude = $this->latitude;
        $longitude = $this->longitude;
        if (! is_numeric($latitude) || ! is_numeric($longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
            return null;
        }

        return 'https://www.google.com/maps/search/?'.http_build_query([
            'api' => 1, 'query' => $latitude.','.$longitude,
        ], encoding_type: PHP_QUERY_RFC3986);
    }
}
