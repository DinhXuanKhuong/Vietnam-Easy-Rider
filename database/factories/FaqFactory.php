<?php

namespace Database\Factories;

use App\Enums\FaqGroup;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Faq> */
class FaqFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group' => FaqGroup::General->value,
            'sort_order' => 0,
            'is_visible' => false,
        ];
    }

    public function visible(): static
    {
        return $this->state(['is_visible' => true]);
    }
}
