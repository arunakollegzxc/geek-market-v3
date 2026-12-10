<?php

namespace Database\Factories;

use App\Enums\AdvertStatus;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvertFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'category_id' => Category::factory(), 'title' => fake()->sentence(5), 'description' => fake()->paragraph(), 'price' => fake()->numberBetween(1, 100000), 'views' => fake()->numberBetween(0, 10000), 'status' => AdvertStatus::Moderation, 'published_at' => null];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => AdvertStatus::Published, 'published_at' => now()->subDays(2)]);
    }
}
