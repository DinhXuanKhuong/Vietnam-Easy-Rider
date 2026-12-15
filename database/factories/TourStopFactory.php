<?php

namespace Database\Factories;

use App\Models\Tour;
use App\Models\TourStop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TourStop> */
class TourStopFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tour_id' => Tour::factory(),
            'position' => 1,
            'latitude' => '12.500000',
            'longitude' => '108.000000',
        ];
    }
}
