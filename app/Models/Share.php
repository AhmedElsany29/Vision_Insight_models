<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Share extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'job_id',
        'description',
        'user_id',
        'download_count',
        'copy_count',
        'view_count',
        'last_downloaded_at',
        'last_copied_at',
        'last_viewed_at',
    ];

    protected $casts = [
        'last_downloaded_at' => 'datetime',
        'last_copied_at' => 'datetime',
        'last_viewed_at' => 'datetime',
    ];

    /**
     * The job associated with this share.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * The user who created the share.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Files shared in this share.
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /**
     * Increment download count and update last downloaded timestamp
     */
    public function incrementDownloadCount(): void
    {
        $this->increment('download_count');
        $this->update(['last_downloaded_at' => now()]);
    }

    /**
     * Increment copy count and update last copied timestamp
     */
    public function incrementCopyCount(): void
    {
        $this->increment('copy_count');
        $this->update(['last_copied_at' => now()]);
    }

    /**
     * Increment view count and update last viewed timestamp
     */
    public function incrementViewCount(): void
    {
        $this->increment('view_count');
        $this->update(['last_viewed_at' => now()]);
    }

    /**
     * Get total engagement (downloads + copies + views)
     */
    public function getTotalEngagementAttribute(): int
    {
        return $this->download_count + $this->copy_count + $this->view_count;
    }

    /**
     * Get formatted statistics
     */
    public function getStatisticsAttribute(): array
    {
        return [
            'downloads' => $this->download_count,
            'copies' => $this->copy_count,
            'views' => $this->view_count,
            'total_engagement' => $this->total_engagement,
            'last_downloaded' => $this->last_downloaded_at?->diffForHumans(),
            'last_copied' => $this->last_copied_at?->diffForHumans(),
            'last_viewed' => $this->last_viewed_at?->diffForHumans(),
        ];
    }
}