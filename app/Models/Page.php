<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => PublishStatus::Draft->value,
    ];

    protected $fillable = [
        'page_key',
    ];

    protected function casts(): array
    {
        return [
            'page_key' => PageKey::class,
            'status' => PublishStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            Validator::make($page->getAttributes(), [
                'page_key' => ['required', 'in:'.implode(',', PageKey::values())],
            ])->validate();
        });
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class);
    }

    public function translation(Locale $locale): ?PageTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('pages.status', PublishStatus::Published->value)
            ->where('pages.published_at', '<=', now());
    }
}
