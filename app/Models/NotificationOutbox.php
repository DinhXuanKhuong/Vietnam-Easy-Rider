<?php

namespace App\Models;

use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationOutbox extends Model
{
    protected $table = 'notification_outbox';

    protected $attributes = [
        'state' => OutboxState::Pending->value,
        'attempts' => 0,
    ];

    protected $fillable = [
        'inquiry_id',
        'kind',
        'state',
        'attempts',
        'next_attempt_at',
        'sent_at',
        'last_error_code',
    ];

    protected function casts(): array
    {
        return [
            'kind' => OutboxKind::class,
            'state' => OutboxState::class,
            'attempts' => 'integer',
            'next_attempt_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }
}
