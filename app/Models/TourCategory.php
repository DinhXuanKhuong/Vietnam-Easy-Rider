<?php

namespace App\Models;

use App\Enums\PublishStatus;
use Database\Factories\TourCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TourCategory extends Model
{
    /** @use HasFactory<TourCategoryFactory> */
    use HasFactory;

    protected $attributes = ['status' => PublishStatus::Draft->value];

    protected $fillable = ['sort_order'];

    protected function casts(): array
    {
        return ['status' => PublishStatus::class, 'sort_order' => 'integer'];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourCategoryTranslation::class);
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }
}
