<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\Rental;
use App\Models\RentalTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<RentalTranslation> */
class RentalTranslationFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Honda '.fake()->unique()->words(2, true);

        return [
            'rental_id' => Rental::factory(),
            'locale' => Locale::English,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => 'Reliable bike for highland and town roads.',
            'body' => 'Well-maintained motorbike ready for day or multi-day hire.',
            'specifications' => "Engine: 150cc\nTransmission: Manual",
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
