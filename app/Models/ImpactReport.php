<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['campaign_id', 'user_id', 'title', 'description', 'content', 'beneficiary_count', 'impact_score', 'metrics', 'image_url', 'status', 'views'])]
class ImpactReport extends Model
{
    use HasFactory;

    protected $casts = [
        'metrics' => 'array',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(ImpactGallery::class)->orderBy('order');
    }

    public function publish(): void
    {
        $this->update(['status' => 'published']);
    }

    public function unpublish(): void
    {
        $this->update(['status' => 'draft']);
    }

    public function incrementViews(): void
    {
        $this->increment('views');
    }
}

