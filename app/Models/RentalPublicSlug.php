<?php

namespace App\Models;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalPublicSlug extends Model
{
    public $timestamps = false;

    protected $fillable = ['rental_id', 'locale', 'slug'];

    protected function casts(): array
    {
        return ['locale' => Locale::class];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }
}
