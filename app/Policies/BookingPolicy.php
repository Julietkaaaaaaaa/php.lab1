<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->client?->id === $booking->client_id
            || in_array($user->role, ['manager', 'admin'], true);
    }

    public function create(User $user): bool
    {
        return $user->role === 'client';
    }

    public function update(User $user, Booking $booking): bool
    {
        if ($booking->status === 'paid') {
            return false;
        }

        return $user->client?->id === $booking->client_id
            || in_array($user->role, ['manager', 'admin'], true);
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->client?->id === $booking->client_id
            || $user->role === 'admin';
    }
}
