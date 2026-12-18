<?php

namespace App\Actions;

use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\Locale;
use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use App\Models\Inquiry;
use App\Models\LessonService;
use App\Models\NotificationOutbox;
use App\Models\Rental;
use App\Models\Tour;
use App\Support\PriceFormatter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitInquiry
{
    public function handle(Locale $locale, array $validated): Inquiry
    {
        $existing = Inquiry::query()->where('request_id', $validated['request_id'])->first();
        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($locale, $validated): Inquiry {
                $existing = Inquiry::query()->where('request_id', $validated['request_id'])->first();
                if ($existing) {
                    return $existing;
                }

                $service = InquiryService::from($validated['service']);
                $tourId = filled($validated['tour_id'] ?? null) ? (int) $validated['tour_id'] : null;
                $rentalId = filled($validated['rental_id'] ?? null) ? (int) $validated['rental_id'] : null;

                $email = filled($validated['email'] ?? null) ? strtolower(trim((string) $validated['email'])) : null;
                $phone = filled($validated['phone'] ?? null) ? trim(strip_tags((string) $validated['phone'])) : null;

                $partySize = filled($validated['party_size'] ?? null) ? (int) $validated['party_size'] : null;
                $snapshot = $this->buildSnapshot($locale, $service, $tourId, $rentalId, $partySize);
                $details = array_filter([
                    'riding_format' => $validated['riding_format'] ?? null,
                    'pickup' => trim(strip_tags((string) ($validated['pickup'] ?? ''))),
                    'experience' => $validated['experience'] ?? null,
                ], fn ($value) => filled($value));
                if (($validated['planner'] ?? null) === '1') {
                    $snapshot['title'] = __('planner.title', [], $locale->value);
                    $details['custom_plan'] = [
                        'destination' => $validated['planner_destination'],
                        'other' => trim(strip_tags((string) ($validated['planner_other'] ?? ''))),
                        'duration' => $validated['planner_duration'],
                        'interests' => $validated['planner_interests'] ?? [],
                    ];
                }
                if ($details !== []) {
                    $snapshot['details'] = $details;
                }
                $now = now();

                $inquiry = Inquiry::query()->create([
                    'request_id' => $validated['request_id'],
                    'public_reference' => $this->generateReference(),
                    'locale' => $locale->value,
                    'service' => $service->value,
                    'tour_id' => $tourId,
                    'rental_id' => $rentalId,
                    'name' => trim(strip_tags((string) $validated['name'])),
                    'email' => $email,
                    'phone' => $phone,
                    'start_date' => $validated['start_date'] ?? null,
                    'end_date' => $validated['end_date'] ?? null,
                    'party_size' => $partySize,
                    'message' => trim(strip_tags((string) ($validated['message'] ?? ''))),
                    'snapshot' => $snapshot,
                    'consented_at' => $now,
                    'status' => InquiryStatus::New->value,
                ]);

                NotificationOutbox::query()->create([
                    'inquiry_id' => $inquiry->id,
                    'kind' => OutboxKind::AdminNewInquiry->value,
                    'state' => OutboxState::Pending->value,
                    'attempts' => 0,
                    'next_attempt_at' => $now,
                ]);

                if ($email !== null) {
                    NotificationOutbox::query()->create([
                        'inquiry_id' => $inquiry->id,
                        'kind' => OutboxKind::GuestAcknowledgement->value,
                        'state' => OutboxState::Pending->value,
                        'attempts' => 0,
                        'next_attempt_at' => $now,
                    ]);
                }

                return $inquiry;
            });
        } catch (UniqueConstraintViolationException) {
            return Inquiry::query()->where('request_id', $validated['request_id'])->firstOrFail();
        }
    }

    /** @return array<string, mixed> */
    private function buildSnapshot(Locale $locale, InquiryService $service, ?int $tourId, ?int $rentalId, ?int $partySize): array
    {
        $base = [
            'service' => $service->value,
            'locale' => $locale->value,
            'captured_at' => now()->toIso8601String(),
        ];

        if ($tourId !== null) {
            $tour = Tour::query()->published()->with('translations')->findOrFail($tourId);
            $translation = $tour->translation($locale) ?? $tour->translations->first();
            $estimate = app(PriceFormatter::class)->tourEstimateFor($tour, $locale, $partySize);

            return [
                ...$base,
                'entity' => 'tour',
                'entity_id' => $tour->id,
                'title' => $translation?->title ?? 'Tour #'.$tour->id,
                'slug' => $translation?->slug,
                'duration_days' => $tour->duration_days,
                'start_location' => $translation?->start_location,
                'end_location' => $translation?->end_location,
                'price_vnd' => $tour->quote_only ? null : $tour->price_vnd,
                'price_usd' => $tour->quote_only ? null : $tour->price_usd,
                'price_unit' => $tour->price_unit?->value,
                ...($estimate === null ? [] : ['cost_estimate' => $estimate]),
            ];
        }

        if ($rentalId !== null) {
            $rental = Rental::query()->published()->with('translations')->findOrFail($rentalId);
            $translation = $rental->translation($locale) ?? $rental->translations->first();

            return [
                ...$base,
                'entity' => 'rental',
                'entity_id' => $rental->id,
                'title' => $translation?->title ?? 'Rental #'.$rental->id,
                'slug' => $translation?->slug,
                'price_vnd' => $rental->price_vnd,
                'price_usd' => $rental->price_usd,
            ];
        }

        if ($service === InquiryService::Lessons) {
            $lesson = LessonService::query()->published()->with('translations')->first();
            if ($lesson) {
                $translation = $lesson->translation($locale) ?? $lesson->translations->first();

                return [
                    ...$base,
                    'entity' => 'lesson',
                    'entity_id' => $lesson->id,
                    'title' => $translation?->title ?? __('inquiry.services.lessons'),
                    'price_vnd' => $lesson->price_vnd,
                    'price_usd' => $lesson->price_usd,
                    'price_unit' => $lesson->price_unit?->value,
                    'price_unit_label' => $translation?->price_unit_label,
                ];
            }
        }

        return [
            ...$base,
            'entity' => $service->value,
            'title' => __('inquiry.services.'.$service->value),
        ];
    }

    private function generateReference(): string
    {
        do {
            $candidate = 'VER-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Inquiry::query()->where('public_reference', $candidate)->exists());

        return $candidate;
    }
}
