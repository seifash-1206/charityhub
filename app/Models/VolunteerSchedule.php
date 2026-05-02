<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['volunteer_id', 'campaign_id', 'date', 'hours', 'description', 'status'])]
class VolunteerSchedule extends Model
{
    use HasFactory;

    protected $casts = [
        'date' => 'datetime',
        'hours' => 'decimal:2',
    ];

    public function volunteer(): BelongsTo
    {
        return $this->belongsTo(Volunteer::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function markCompleted(): void
    {
        $this->update(['status' => 'completed']);
        $this->volunteer->increment('total_hours', $this->hours);
    }

    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }
}
