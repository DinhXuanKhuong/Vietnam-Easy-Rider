<?php

namespace App\Support;

use App\Enums\Locale;
use App\Enums\PriceUnit;
use App\Models\LessonService;
use App\Models\Rental;
use App\Models\Tour;
use App\Services\SiteSettings;
use Illuminate\Support\Number;

class PriceFormatter
{
    public const DEFAULT_VND_PER_USD = 26000;

    public function __construct(
        private readonly SiteSettings $siteSettings,
    ) {}

    public function vndPerUsd(): int
    {
        $configured = $this->siteSettings->group('currency')['vnd_per_usd'] ?? null;

        if (is_numeric($configured) && (int) $configured > 0) {
            return (int) $configured;
        }

        return self::DEFAULT_VND_PER_USD;
    }

    public function usdAmount(int|float|null $priceUsd, ?int $priceVnd): int|float|null
    {
        if ($priceUsd !== null) {
            return $priceUsd;
        }

        if ($priceVnd === null) {
            return null;
        }

        return (int) round($priceVnd / $this->vndPerUsd());
    }

    public function displayAmount(Locale $locale, int|float|null $priceUsd, ?int $priceVnd): int|float|null
    {
        return $locale === Locale::English
            ? $this->usdAmount($priceUsd, $priceVnd)
            : $priceVnd;
    }

    public function currencyCode(Locale $locale): string
    {
        return $locale === Locale::English ? 'USD' : 'VND';
    }

    public function formatTour(Tour $tour, Locale $locale): ?string
    {
        if ($tour->quote_only) {
            return null;
        }
        $amount = $this->displayAmount($locale, $tour->price_usd, $tour->price_vnd);
        if ($amount === null) {
            return null;
        }

        $formatted = Number::format($amount, locale: $this->numberLocale($locale));

        return $this->withReferenceLabel(__('tours.price_'.$tour->price_unit->value, ['amount' => $formatted], $locale->value), $locale, $tour->price_usd);
    }

    public function formatTourTotalPerPerson(Tour $tour, Locale $locale): ?string
    {
        if ($tour->quote_only || $tour->price_unit !== PriceUnit::Person || $tour->max_duration_days !== null || $tour->duration_days < 2) {
            return null;
        }

        $dailyRate = $this->displayAmount($locale, $tour->price_usd, $tour->price_vnd);
        if ($dailyRate === null) {
            return null;
        }

        $total = Number::format($dailyRate * $tour->duration_days, locale: $this->numberLocale($locale));

        return $this->withReferenceLabel(__('tours.estimated_total_per_person', ['total' => $total], $locale->value), $locale, $tour->price_usd);
    }

    public function tourGroupEstimate(Tour $tour, Locale $locale): ?array
    {
        $basis = $this->tourEstimateBasis($tour, $locale);
        if ($basis === null) {
            return null;
        }

        $money = function (int|float $amount) use ($locale): string {
            $number = Number::format($amount, locale: $this->numberLocale($locale));

            return __('tours.estimate_amount', ['amount' => $number], $locale->value);
        };
        $days = trans_choice('tours.days', $tour->duration_days, [], $locale->value);
        $dailyPrice = $money($basis['daily_rate']);
        $groups = [];
        for ($guests = 1; $guests <= 20; $guests++) {
            $groups[$guests] = [
                'total' => $money($basis['daily_rate'] * $basis['days'] * $guests),
                'formula' => __('tours.estimate_formula', [
                    'guests' => trans_choice('tours.estimate_guests', $guests, [], $locale->value),
                    'days' => $days,
                    'rate' => $dailyPrice,
                ], $locale->value),
            ];
        }

        return ['groups' => $groups, 'converted' => $basis['converted']];
    }

    public function tourEstimateFor(Tour $tour, Locale $locale, ?int $guests): ?array
    {
        if ($guests === null || $guests < 1 || $guests > 20) {
            return null;
        }

        $basis = $this->tourEstimateBasis($tour, $locale);

        return $basis === null ? null : [
            ...$basis,
            'guests' => $guests,
            'total' => $basis['daily_rate'] * $basis['days'] * $guests,
        ];
    }

    private function tourEstimateBasis(Tour $tour, Locale $locale): ?array
    {
        if ($tour->quote_only || $tour->price_unit !== PriceUnit::Person || $tour->max_duration_days !== null || $tour->duration_days < 1) {
            return null;
        }

        $daily = $this->displayAmount($locale, $tour->price_usd, $tour->price_vnd);
        if ($daily === null || $daily > intdiv(PHP_INT_MAX, $tour->duration_days * 20)) {
            return null;
        }

        return [
            'daily_rate' => $daily,
            'days' => $tour->duration_days,
            'currency' => $this->currencyCode($locale),
            'converted' => $locale === Locale::English && $tour->price_usd === null,
        ];
    }

    public function rentalPriceIsEstimated(Rental $rental, Locale $locale): bool
    {
        return $locale === Locale::English
            ? $rental->price_usd === null && $rental->price_vnd !== null
            : $rental->price_usd !== null && ($rental->price_vnd === null || $rental->price_vnd_estimated);
    }

    public function formatRental(Rental $rental, Locale $locale): ?string
    {
        $estimated = $this->rentalPriceIsEstimated($rental, $locale);
        $amount = $this->displayAmount($locale, $rental->price_usd, $rental->price_vnd);
        if ($locale === Locale::Vietnamese && $estimated) {
            $amount = (int) (round($rental->price_usd * $this->vndPerUsd() / 5000) * 5000);
        }
        if ($amount === null) {
            return null;
        }

        $precision = fmod($amount, 1.0) !== 0.0 ? 2 : 0;
        $formatted = Number::format($amount, precision: $precision, locale: $this->numberLocale($locale));
        $price = __('rentals.price_day', ['amount' => $formatted], $locale->value);

        return $estimated ? '≈ '.$price : $price;
    }

    public function formatLesson(LessonService $lesson, Locale $locale, ?string $customUnitLabel = null): ?string
    {
        $amount = $this->displayAmount($locale, $lesson->price_usd, $lesson->price_vnd);
        if ($amount === null) {
            return null;
        }

        $formatted = Number::format($amount, locale: $this->numberLocale($locale));
        $unitLabel = filled($customUnitLabel)
            ? $customUnitLabel
            : __('lessons.unit_'.$lesson->price_unit->value, [], $locale->value);

        return $this->withReferenceLabel(__('lessons.price', ['amount' => $formatted, 'unit' => $unitLabel], $locale->value), $locale, $lesson->price_usd);
    }

    /** @return array<string, mixed>|null */
    public function schemaOffer(Locale $locale, int|float|null $priceUsd, ?int $priceVnd, string $url): ?array
    {
        $amount = $this->displayAmount($locale, $priceUsd, $priceVnd);
        if ($amount === null) {
            return null;
        }

        return [
            '@type' => 'Offer',
            'priceCurrency' => $this->currencyCode($locale),
            'price' => $amount,
            'url' => $url,
        ];
    }

    private function withReferenceLabel(string $price, Locale $locale, int|float|null $priceUsd): string
    {
        return $locale === Locale::English && $priceUsd === null ? $price.' (estimated conversion)' : $price;
    }

    private function numberLocale(Locale $locale): string
    {
        return $locale === Locale::English ? 'en_US' : 'vi_VN';
    }
}
