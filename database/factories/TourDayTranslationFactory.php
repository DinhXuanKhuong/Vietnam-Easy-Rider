<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\TourDay;
use App\Models\TourDayTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TourDayTranslation> */
class TourDayTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tour_day_id' => TourDay::factory(),
            'locale' => Locale::English,
            'title' => 'Fixture Day',
        ];
    }
}
