<?php

namespace Database\Factories;

use App\Models\Tour;
use App\Models\TourDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TourDay> */
class TourDayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tour_id' => Tour::factory(),
            'day_number' => 1,
        ];
    }
}
