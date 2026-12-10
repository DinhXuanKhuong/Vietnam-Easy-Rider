<?php

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Article> */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'article_category_id' => ArticleCategory::factory(),
            'author_id' => null,
            'author_display_name' => 'Vietnam Easy Rider',
            'is_featured' => false,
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
