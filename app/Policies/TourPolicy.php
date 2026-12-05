<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;

class TourPolicy
{
    public function before(?User $user, string $ability): ?bool
    {
        if ($user?->role === 'admin') {
            return true;
        }

        return null;
    }

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Tour $tour): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Tour $tour): bool
    {
        return false;
    }

    public function delete(User $user, Tour $tour): bool
    {
        return false;
    }
}
