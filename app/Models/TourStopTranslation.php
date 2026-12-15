<?php

namespace App\Models;

use Database\Factories\TourStopTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourStopTranslation extends ContentTranslation
{
    /** @use HasFactory<TourStopTranslationFactory> */
    use HasFactory;

    protected $fillable = ['locale', 'name'];

    protected function textRules(): array
    {
        return ['name' => ['required', 'string', 'max:255']];
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(TourStop::class, 'tour_stop_id');
    }
}
