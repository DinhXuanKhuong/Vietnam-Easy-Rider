<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\Article;
use App\Models\ArticleTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ArticleTranslation> */
class ArticleTranslationFactory extends Factory
{
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->words(4, true));

        return [
            'article_id' => Article::factory(),
            'locale' => Locale::English,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => 'Tips for riding through the Central Highlands.',
            'body' => '<p>Plan your stops and check the weather before riding out of Buon Ma Thuot.</p>',
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
