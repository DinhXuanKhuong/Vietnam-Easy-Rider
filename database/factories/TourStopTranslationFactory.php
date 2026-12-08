<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\TourStop;
use App\Models\TourStopTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TourStopTranslation> */
class TourStopTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tour_stop_id' => TourStop::factory(),
            'locale' => Locale::English,
            'name' => 'Fixture Stop',
        ];
    }
}
