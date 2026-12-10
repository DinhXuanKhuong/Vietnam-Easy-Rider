<?php

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ArticleCategory> */
class ArticleCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'status' => PublishStatus::Draft,
            'sort_order' => 0,
        ];
    }
}
