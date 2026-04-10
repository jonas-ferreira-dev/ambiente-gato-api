<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->paragraph(),
            'type' => fake()->randomElement(['physical', 'digital']),
            'price' => fake()->randomFloat(2, 10, 500),
            'sale_price' => null,
            'image_path' => null,
            'affiliate_url' => fake()->url(),
            'is_active' => true,
        ];
    }
}