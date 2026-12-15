<?php

namespace App\Models;

use App\Enums\LessonPriceUnit;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use Database\Factories\LessonServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class LessonService extends Model
{
    /** @use HasFactory<LessonServiceFactory> */
    use HasFactory;

    protected $attributes = [
        'singleton_key' => 1,
        'price_unit' => LessonPriceUnit::Session->value,
        'status' => PublishStatus::Draft->value,
    ];

    protected $fillable = [
        'price_vnd', 'price_usd', 'price_unit',
    ];

    protected function casts(): array
    {
        return [
            'singleton_key' => 'integer',
            'price_vnd' => 'integer',
            'price_usd' => 'integer',
            'price_unit' => LessonPriceUnit::class,
            'status' => PublishStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (LessonService $lesson): void {
            Validator::make($lesson->getAttributes(), [
                'price_vnd' => ['nullable', 'integer', 'between:0,99999999999999'],
                'price_usd' => ['nullable', 'integer', 'between:0,999999999'],
                'price_unit' => ['required'],
            ])->validate();
        });
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LessonServiceTranslation::class);
    }

    public function translation(Locale $locale): ?LessonServiceTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('lesson_services.status', PublishStatus::Published->value)
            ->where('lesson_services.published_at', '<=', now());
    }
}
