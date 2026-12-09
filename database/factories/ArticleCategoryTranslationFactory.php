<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\ArticleCategory;
use App\Models\ArticleCategoryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ArticleCategoryTranslation> */
class ArticleCategoryTranslationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'article_category_id' => ArticleCategory::factory(),
            'locale' => Locale::English,
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => 'Practical notes and route ideas.',
        ];
    }
}
