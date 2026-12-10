<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\Tour;
use App\Models\TourTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TourTranslation> */
class TourTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tour_id' => Tour::factory(),
            'locale' => Locale::English,
            'title' => 'Fixture Tour',
            'slug' => 'fixture-'.fake()->uuid(),
        ];
    }
}
