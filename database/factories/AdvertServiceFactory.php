<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvertServiceFactory extends Factory
{
    public function definition(): array
    {
        return ['advert_id' => Advert::factory()->published(), 'type' => ServiceType::Top, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(23), 'price' => '300.00', 'connected_by' => User::factory()->state(['role' => Role::Moderator])];
    }
}
