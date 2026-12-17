<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqTranslation extends ContentTranslation
{
    protected $fillable = [
        'locale', 'question', 'answer',
    ];

    protected function textRules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ];
    }

    #[Scope]
    protected function withAvailableTour(Builder $query): void
    {
        $query->where(fn (Builder $faq) => $faq
            ->whereNull('faqs.tour_id')
            ->orWhereHas('faq.tour', fn (Builder $tour) => $tour->published()));
    }

    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class);
    }
}
