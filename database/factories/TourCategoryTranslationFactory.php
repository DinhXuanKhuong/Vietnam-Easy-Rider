<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\TourCategory;
use App\Models\TourCategoryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TourCategoryTranslation> */
class TourCategoryTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tour_category_id' => TourCategory::factory(),
            'locale' => Locale::English,
            'name' => 'Fixture Category',
            'slug' => 'fixture-'.fake()->uuid(),
        ];
    }
}
