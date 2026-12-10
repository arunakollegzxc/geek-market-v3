<?php

namespace Database\Factories;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Models\Advert;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvertStatusHistoryFactory extends Factory
{
    public function definition(): array
    {
        return ['advert_id' => Advert::factory()->published(), 'moderator_id' => User::factory()->state(['role' => Role::Moderator]), 'from_status' => AdvertStatus::Moderation, 'to_status' => AdvertStatus::Published, 'reason' => null, 'created_at' => now()];
    }
}
