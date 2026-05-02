<?php

namespace App;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Campaign $campaign): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isDonor() || $user->isAdmin();
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $user->id === $campaign->user_id || $user->isAdmin();
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $user->id === $campaign->user_id || $user->isAdmin();
    }

    public function restore(User $user, Campaign $campaign): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Campaign $campaign): bool
    {
        return $user->isAdmin();
    }
}
