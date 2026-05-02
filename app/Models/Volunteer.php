<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'campaign_id', 'skills', 'total_hours', 'status', 'joined_at'])]
class Volunteer extends Model
{
    use HasFactory;

    protected $casts = [
        'joined_at' => 'datetime',
        'total_hours' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(VolunteerSchedule::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function deactivate(): void
    {
        $this->update(['status' => 'inactive']);
    }

    public function reactivate(): void
    {
        $this->update(['status' => 'active']);
    }
}
