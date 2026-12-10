<?php

namespace Database\Factories;

use App\Models\Advert;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvertPhotoFactory extends Factory
{
    public function definition(): array
    {
        return ['advert_id' => Advert::factory(), 'path' => 'images/placeholder.svg', 'sort_order' => 0];
    }
}
