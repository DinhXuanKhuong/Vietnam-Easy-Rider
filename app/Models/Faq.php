<?php

namespace App\Models;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    protected $attributes = [
        'group' => FaqGroup::General->value,
        'sort_order' => 0,
        'is_visible' => false,
    ];

    protected $fillable = [
        'group', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'group' => FaqGroup::class,
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Faq $faq): void {
            Validator::make($faq->getAttributes(), [
                'group' => ['required', 'in:'.implode(',', FaqGroup::values())],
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
        return $this->hasMany(FaqTranslation::class);
    }

    public function translation(Locale $locale): ?FaqTranslation
    {
        return $this->translations->firstWhere('locale', '===', $locale);
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('faqs.is_visible', true);
    }
}
