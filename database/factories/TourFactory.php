<?php

namespace Database\Factories;

use App\Enums\PriceUnit;
use App\Models\Region;
use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tour> */
class TourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'region_id' => Region::factory(),
            'tour_category_id' => TourCategory::factory(),
            'duration_days' => 1,
            'duration_nights' => 0,
            'price_vnd' => 1000000,
            'price_unit' => PriceUnit::Person,
        ];
    }
}
