<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    use HasFactory;

    protected $table = 'jobs';

    protected $fillable = [
        'input',
        'model_id',
        'share_id',
        'output',
        'status',
        'total_storage',
        'user_id',
        'retry_count',
        'last_retry_at',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
        'last_retry_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function aiModel()
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }

    public function share()
    {
        return $this->belongsTo(Share::class);
    }

    /**
     * Check if the job can be retried
     */
    public function canRetry(): bool
    {
        return $this->status === 'failed' && $this->retry_count < 3;
    }

    /**
     * Get remaining retry attempts
     */
    public function getRemainingRetries(): int
    {
        return max(0, 3 - $this->retry_count);
    }

    /**
     * Increment retry count and update timestamp
     */
    public function incrementRetryCount(): void
    {
        $this->increment('retry_count');
        $this->update(['last_retry_at' => now()]);
    }
}