<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'title', 'slug', 'description', 'featured_image', 'detailed_content', 'goal_amount', 'current_amount', 'deadline', 'status', 'category', 'image_url', 'beneficiary_count', 'latitude', 'longitude', 'location_name', 'currency'])]
class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'goal_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'deadline' => 'datetime',
            'deleted_at' => 'datetime',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($campaign) {
            if (!$campaign->slug) {
                $campaign->slug = Str::slug($campaign->title);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function volunteers(): HasMany
    {
        return $this->hasMany(Volunteer::class);
    }

    public function volunteerSchedules(): HasMany
    {
        return $this->hasMany(VolunteerSchedule::class);
    }

    public function impactReports(): HasMany
    {
        return $this->hasMany(ImpactReport::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function getProgressPercentage(): float
    {
        if ($this->goal_amount == 0) {
            return 0;
        }
        return ($this->current_amount / $this->goal_amount) * 100;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && now() <= $this->deadline;
    }

    public function isCompleted(): bool
    {
        return $this->current_amount >= $this->goal_amount;
    }

    public function getRemainingAmount(): float
    {
        return max(0, (float) ($this->goal_amount - $this->current_amount));
    }

    public function getDaysRemaining(): int
    {
        return max(0, now()->diffInDays($this->deadline));
    }
}
