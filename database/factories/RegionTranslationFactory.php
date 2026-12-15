<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\Region;
use App\Models\RegionTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RegionTranslation> */
class RegionTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'region_id' => Region::factory(),
            'locale' => Locale::English,
            'name' => 'Fixture Region',
            'slug' => 'fixture-'.fake()->uuid(),
        ];
    }
}
