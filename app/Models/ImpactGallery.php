<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpactGallery extends Model
{
    use HasFactory;

    protected $fillable = ['impact_report_id', 'image_path', 'caption', 'order'];

    public function impactReport(): BelongsTo
    {
        return $this->belongsTo(ImpactReport::class);
    }
}
