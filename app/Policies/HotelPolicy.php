<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Hotel;
use App\Models\User;

class HotelPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function view(User $user, Hotel $hotel): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Hotel $hotel): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Hotel $hotel): bool
    {
        return $user->role === 'admin';
    }
}
