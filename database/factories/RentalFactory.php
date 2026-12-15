<?php

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rental> */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'price_vnd' => 350000,
            'status' => PublishStatus::Draft,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }
}
