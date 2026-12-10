<?php

namespace App\Models;

use Database\Factories\TourDayTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourDayTranslation extends ContentTranslation
{
    /** @use HasFactory<TourDayTranslationFactory> */
    use HasFactory;

    protected $fillable = ['locale', 'title', 'description', 'destination'];

    protected function textRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'destination' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(TourDay::class, 'tour_day_id');
    }
}
