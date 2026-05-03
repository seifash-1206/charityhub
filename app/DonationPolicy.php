<?php

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;

class DonationPolicy
{
    public function viewAny(?User $user): bool
    {
        return $user?->isAdmin() ?? false;
    }

    public function view(?User $user, Donation $donation): bool
    {
        return $user?->isAdmin() ?? false;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function refund(User $user, Donation $donation): bool
    {
        return $user->id === $donation->user_id || $user->isAdmin();
    }

    public function update(User $user, Donation $donation): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Donation $donation): bool
    {
        return $user->isAdmin();
    }
}
