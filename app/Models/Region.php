<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'draft'];

    protected $fillable = ['sort_order'];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(RegionTranslation::class);
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }

    public function translation(Locale $locale): ?RegionTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value)
            ->where('published_at', '<=', now())
            ->whereHas('translations', function (Builder $translations): void {
                $translations->whereIn('locale', Locale::values());
            }, '=', count(Locale::cases()));
    }
}
