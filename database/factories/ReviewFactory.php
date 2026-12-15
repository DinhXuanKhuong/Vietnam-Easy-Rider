<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'display_name' => 'Alex M.',
            'rating' => 5,
            'source_label' => 'Google Maps',
            'source_url' => 'https://maps.google.com/?cid=123456789',
            'consent_reference' => null,
            'reviewed_on' => now()->toDateString(),
            'sort_order' => 0,
            'is_featured' => false,
            'is_visible' => false,
        ];
    }

    public function visible(): static
    {
        return $this->state(['is_visible' => true]);
    }
}
