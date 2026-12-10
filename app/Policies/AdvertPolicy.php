<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Advert;
use App\Models\User;

class AdvertPolicy
{
    public function update(User $user, Advert $advert): bool
    {
        return $user->role === Role::Moderator;
    }
}
