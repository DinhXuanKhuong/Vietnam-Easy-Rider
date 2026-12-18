<?php

namespace App\Models;

use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\Locale;
use App\Enums\OutboxState;
use App\Services\PublicTours;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    protected $attributes = [
        'status' => InquiryStatus::New->value,
    ];

    protected $fillable = [
        'request_id',
        'public_reference',
        'locale',
        'service',
        'tour_id',
        'rental_id',
        'name',
        'email',
        'phone',
        'start_date',
        'end_date',
        'party_size',
        'message',
        'snapshot',
        'consented_at',
        'status',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'service' => InquiryService::class,
            'status' => InquiryStatus::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'party_size' => 'integer',
            'snapshot' => 'array',
            'consented_at' => 'immutable_datetime',
        ];
    }

    /** @return array<string, string> */
    public function serviceDetails(): array
    {
        $locale = $this->locale->value;
        $details = $this->snapshot['details'] ?? [];
        $rows = isset($details['custom_plan'])
            ? PublicTours::plannerRows($details['custom_plan'], $this->locale)
            : [];
        $pickup = $details['pickup'] ?? null;
        $dropoff = $this->snapshot['end_location'] ?? null;
        if (filled($pickup)) {
            $rows[__('inquiry.form.'.$this->service->value.'.pickup', [], $locale)] = $pickup;
        }
        if (filled($dropoff)) {
            $rows[__('inquiry.dropoff', [], $locale)] = $dropoff;
        }
        if (isset($details['riding_format'])) {
            $rows[__('inquiry.attributes.riding_format', [], $locale)] = __('tours.'.$details['riding_format'], [], $locale);
        }
        if (isset($details['experience'])) {
            $rows[__('inquiry.attributes.experience', [], $locale)] = __('inquiry.experience.'.$details['experience'], [], $locale);
        }

        return $rows;
    }

    public function partySizeLabel(): string
    {
        return $this->service === InquiryService::General
            ? __('inquiry.attributes.party_size', [], $this->locale->value)
            : __('inquiry.form.'.$this->service->value.'.party_size', [], $this->locale->value);
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function outboxEntries(): HasMany
    {
        return $this->hasMany(NotificationOutbox::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(InquiryNote::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function hasDeliveryFailure(): bool
    {
        if ($this->relationLoaded('outboxEntries')) {
            return $this->outboxEntries->contains(fn (NotificationOutbox $entry): bool => $entry->state === OutboxState::Failed);
        }

        return $this->outboxEntries()->where('state', OutboxState::Failed->value)->exists();
    }
}
