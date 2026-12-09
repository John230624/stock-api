<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->optional()->sentence(),
            // Prix en centimes : entre 1,00 $ et 500,00 $.
            'price' => fake()->numberBetween(100, 50_000),
        ];
    }
}
