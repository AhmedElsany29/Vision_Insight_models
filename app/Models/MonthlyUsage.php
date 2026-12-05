<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class MonthlyUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'month_year',
        'storage_used',
        'files_uploaded',
        'ai_operations',
        'models_used'
    ];

    protected $casts = [
        'storage_used' => 'integer',
        'files_uploaded' => 'integer',
        'ai_operations' => 'integer',
        'models_used' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get or create monthly usage record for current month
     */
    public static function getCurrentMonthUsage($userId)
    {
        $currentMonth = Carbon::now()->format('Y-m');
        
        return static::firstOrCreate(
            [
                'user_id' => $userId,
                'month_year' => $currentMonth
            ],
            [
                'storage_used' => 0,
                'files_uploaded' => 0,
                'ai_operations' => 0,
                'models_used' => 0
            ]
        );
    }

    /**
     * Check if user has exceeded storage limit
     * Note: This is for analytics only - actual limit checks use cumulative storage
     */
    public function hasExceededStorageLimit()
    {
        $user = $this->user;
        $subscription = $user->subscription;
        $limit = $subscription ? $subscription->storage_limit : (1024 * 1024 * 1024); // 1GB default
        
        return $this->storage_used >= $limit;
    }

    /**
     * Check if user has exceeded AI operations limit
     */
    public function hasExceededAIOperationsLimit()
    {
        $user = $this->user;
        $subscription = $user->subscription;
        $limit = $subscription ? $subscription->operation_limit : 1000; // 1000 operations default
        
        return $this->ai_operations >= $limit;
    }

    /**
     * Check if user has exceeded model usage limit
     */
    public function hasExceededModelLimit()
    {
        $user = $this->user;
        $subscription = $user->subscription;
        $limit = $subscription ? $subscription->ai_models_limit : 5; // 5 models default
        
        return $this->models_used >= $limit;
    }

    /**
     * Increment storage usage (for analytics)
     */
    public function incrementStorage($bytes)
    {
        $this->increment('storage_used', $bytes);
    }

    /**
     * Increment file upload count
     */
    public function incrementFiles()
    {
        $this->increment('files_uploaded');
    }

    /**
     * Increment AI operations count
     */
    public function incrementAIOperations()
    {
        $this->increment('ai_operations');
    }

    /**
     * Increment model usage count
     */
    public function incrementModels()
    {
        $this->increment('models_used');
    }

    /**
     * Decrement storage usage (for analytics)
     */
    public function decrementStorage($bytes)
    {
        $this->decrement('storage_used', $bytes);
    }

    /**
     * Decrement file upload count
     */
    public function decrementFiles()
    {
        $this->decrement('files_uploaded');
    }

} 