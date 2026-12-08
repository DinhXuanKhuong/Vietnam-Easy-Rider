<?php

namespace Database\Factories;

use App\Enums\LessonPriceUnit;
use App\Enums\PublishStatus;
use App\Models\LessonService;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LessonService> */
class LessonServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'singleton_key' => 1,
            'price_vnd' => 500000,
            'price_unit' => LessonPriceUnit::Session,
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
