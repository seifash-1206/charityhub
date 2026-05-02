<?php

namespace App;

use App\Models\ImpactReport;
use App\Models\User;

class ImpactReportPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, ImpactReport $report): bool
    {
        return $report->status === 'published' || $user?->isAdmin() ?? false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isDonor();
    }

    public function update(User $user, ImpactReport $report): bool
    {
        return $user->id === $report->user_id || $user->isAdmin();
    }

    public function delete(User $user, ImpactReport $report): bool
    {
        return $user->id === $report->user_id || $user->isAdmin();
    }
}
