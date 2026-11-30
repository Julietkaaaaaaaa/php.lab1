<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PromoCode;
use App\Models\User;

class PromoCodePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function view(User $user, PromoCode $promoCode): bool
    {
        return $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, PromoCode $promoCode): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, PromoCode $promoCode): bool
    {
        return $user->role === 'admin';
    }
}
