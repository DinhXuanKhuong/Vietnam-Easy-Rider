<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class InquiryNote extends Model
{
    protected $fillable = [
        'inquiry_id',
        'user_id',
        'note',
    ];

    protected static function booted(): void
    {
        static::saving(function (InquiryNote $record): void {
            if (is_string($record->note)) {
                $record->note = trim(strip_tags($record->note));
            }

            Validator::make($record->getAttributes(), [
                'note' => ['required', 'string', 'max:2000'],
            ])->validate();
        });
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
