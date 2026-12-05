<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Hotel;
use App\Models\User;

class HotelPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->role === 'manager';
    }

    public function view(User $user, Hotel $hotel): bool
    {
        return $user->role === 'manager';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Hotel $hotel): bool
    {
        return false;
    }

    public function delete(User $user, Hotel $hotel): bool
    {
        return false;
    }
}
