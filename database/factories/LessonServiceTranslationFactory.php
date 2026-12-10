<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\LessonService;
use App\Models\LessonServiceTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LessonServiceTranslation> */
class LessonServiceTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lesson_service_id' => LessonService::factory(),
            'locale' => Locale::English,
            'title' => 'Motorbike riding lessons',
            'body' => 'Practise controls, braking and slow turns with a local instructor.',
            'price_unit_label' => null,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
