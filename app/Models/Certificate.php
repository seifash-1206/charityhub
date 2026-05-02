<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'campaign_id', 'certificate_number', 'type', 'amount_or_hours', 'file_path', 'downloaded'])]
class Certificate extends Model
{
    use HasFactory;

    protected $casts = [
        'amount_or_hours' => 'decimal:2',
        'downloaded' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function markDownloaded(): void
    {
        $this->update(['downloaded' => true]);
    }

    public static function generateNumber(): string
    {
        return 'CERT-' . date('Ymd') . '-' . strtoupper(uniqid());
    }
}
