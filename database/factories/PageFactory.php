<?php

namespace Database\Factories;

use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Page> */
class PageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page_key' => PageKey::About->value,
            'status' => PublishStatus::Draft->value,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => PublishStatus::Published->value,
            'published_at' => now()->subMinute(),
        ]);
    }
}
