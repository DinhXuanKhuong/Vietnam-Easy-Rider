<?php

namespace App\Models;

use App\Enums\Locale;
use App\Services\SiteSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    protected $fillable = ['public_id', 'disk', 'path', 'mime_type', 'width', 'height', 'size_bytes', 'variants', 'created_by'];

    protected function casts(): array
    {
        return ['variants' => 'array'];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(MediaTranslation::class);
    }

    public function altText(Locale $locale): ?string
    {
        return $this->translations->firstWhere('locale', '===', $locale)?->alt_text;
    }

    public function tours(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'tour_media');
    }

    public function coveredTours(): HasMany
    {
        return $this->hasMany(Tour::class, 'cover_media_id');
    }

    public function itineraryDays(): HasMany
    {
        return $this->hasMany(TourDay::class);
    }

    public function rentals(): BelongsToMany
    {
        return $this->belongsToMany(Rental::class, 'rental_media');
    }

    public function coveredRentals(): HasMany
    {
        return $this->hasMany(Rental::class, 'cover_media_id');
    }

    public function coveredLessonServices(): HasMany
    {
        return $this->hasMany(LessonService::class, 'cover_media_id');
    }

    public function coveredArticles(): HasMany
    {
        return $this->hasMany(Article::class, 'cover_media_id');
    }

    #[Scope]
    protected function publiclyAvailable(Builder $query): void
    {
        $siteMediaIds = app(SiteSettings::class)->publicMediaIds();

        $query->where(function (Builder $query) use ($siteMediaIds): void {
            $query->whereHas('coveredTours', fn (Builder $tour) => $tour->published())
                ->orWhereHas('tours', fn (Builder $tour) => $tour->published())
                ->orWhereHas('itineraryDays.tour', fn (Builder $tour) => $tour->published())
                ->orWhereHas('coveredRentals', fn (Builder $rental) => $rental->published())
                ->orWhereHas('rentals', fn (Builder $rental) => $rental->published())
                ->orWhereHas('coveredLessonServices', fn (Builder $lesson) => $lesson->published())
                ->orWhereHas('coveredArticles', fn (Builder $article) => $article->published());

            if ($siteMediaIds !== []) {
                $query->orWhereIn('media.id', $siteMediaIds);
            }
        });
    }
}
