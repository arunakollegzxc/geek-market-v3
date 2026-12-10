<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExportLogFactory extends Factory
{
    public function definition(): array
    {
        return ['moderator_id' => User::factory()->state(['role' => Role::Moderator]), 'filters' => ['sort' => 'created_at'], 'row_count' => 0, 'created_at' => now()];
    }
}
