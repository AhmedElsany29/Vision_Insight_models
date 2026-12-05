<?php

namespace App\Models;

use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;


class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'subscription_id',
        'subscription_start_date',
        'role',
        'avatar'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'subscription_start_date' => 'datetime',
    ];

    // JWT methods
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }

    public function folders()
    {
        return $this->hasMany(Folder::class);
    }

    public function monthlyUsages()
    {
        return $this->hasMany(MonthlyUsage::class);
    }

    public function aiModelUsage()
    {
        return $this->belongsToMany(AiModel::class, 'ai_model_user')
                    ->withPivot('usage_count', 'month_year')
                    ->withTimestamps();
    }

    public function modelUsages()
    {
        return $this->hasMany(ModelUsage::class);
    }

    public function jobs()
    {
        return $this->hasMany(Job::class);
    }

    public function getCurrentMonthUsage()
    {
        return MonthlyUsage::getCurrentMonthUsage($this->id);
    }

    public function getUsedStorageAttribute()
    {
        return $this->files()->sum('size_in_bytes');
    }

    public function getStorageUsedDisplay()
    {
        $bytes = $this->used_storage;
        if ($bytes === 0) {
            return '0 MB';
        }
        
        $mb = $bytes / (1024 * 1024);
        if ($mb < 1024) {
            return number_format($mb, 1) . ' MB';
        } else {
            $gb = $mb / 1024;
            return number_format($gb, 1) . ' GB';
        }
    }

    public function getMaxStorageAttribute()
    {
        return $this->subscription?->storage_limit ?? (1024 * 1024 * 1024); #1 giga defulat
    }

    public function getRemainingStorageAttribute()
    {
        return max(0, $this->max_storage - $this->used_storage);
    }

    public function getPhotosCountAttribute()
    {
        return $this->files()->where('type', 'photo')->count();
    }

    public function getFilesCountAttribute()
    {
        return $this->files()->count();
    }

    public function getModelsCountAttribute()
    {
        return $this->files()->where('type', 'model')->count();
    }

    public function canUseAiModel()
    {
        $monthlyUsage = $this->getCurrentMonthUsage();
        return !$monthlyUsage->hasExceededAIOperationsLimit();
    }

    public function incrementAiOperations($count = 1)
    {
        $monthlyUsage = $this->getCurrentMonthUsage();
        $monthlyUsage->increment('ai_operations', $count);
        return true;
    }

    public function incrementAiOperationsByProcessedImages($processedCount)
    {
        if ($processedCount > 0) {
            $monthlyUsage = $this->getCurrentMonthUsage();
            $monthlyUsage->increment('ai_operations', $processedCount);
            return true;
        }
        return false;
    }

    public function incrementModelUsage($modelId, $count = 1)
    {
        $monthYear = now()->format('Y-m');
        
        return ModelUsage::updateOrCreate(
            [
                'user_id' => $this->id,
                'model_id' => $modelId,
                'month_year' => $monthYear,
            ],
            [
                'usage_count' => DB::raw("usage_count + {$count}"),
            ]
        );
    }

    public function getModelUsageStats($monthYear = null)
    {
        if (!$monthYear) {
            $monthYear = now()->format('Y-m');
        }

        return $this->modelUsages()
            ->where('month_year', $monthYear)
            ->with('aiModel')
            ->get()
            ->map(function ($usage) {
                return [
                    'model_id' => $usage->model_id,
                    'model_name' => $usage->aiModel->name,
                    'usage_count' => $usage->usage_count,
                    'month_year' => $usage->month_year,
                ];
            });
    }

    public function canAddModel()
    {
        $monthlyUsage = $this->getCurrentMonthUsage();
        return !$monthlyUsage->hasExceededModelLimit();
    }

    public function canUploadFile($fileSize = 0)
    {
        // Check if adding this file would exceed storage limit
        $currentStorageUsed = $this->used_storage; // Cumulative storage from actual files
        $newStorageTotal = $currentStorageUsed + $fileSize;
        $subscription = $this->subscription;
        $limit = $subscription ? $subscription->storage_limit : (1024 * 1024 * 1024);
        
        return $newStorageTotal <= $limit;
    }

    public function incrementFileUpload($fileSize, $fileCount = 1)
    {
        $monthlyUsage = $this->getCurrentMonthUsage();
        for ($i = 0; $i < $fileCount; $i++) {
            $monthlyUsage->incrementFiles();
        }
        $monthlyUsage->incrementStorage($fileSize); // Track for analytics
        // Increment files uploaded
        $monthlyUsage->increment('files_uploaded', $fileCount);
    }

    public function decrementFileUpload($fileSize)
    {
        $monthlyUsage = $this->getCurrentMonthUsage();
        $monthlyUsage->decrementFiles();
        $monthlyUsage->decrementStorage($fileSize); // Track for analytics
    }

    public function recalculateUsageStats()
    {
        $this->storage_used = File::where('user_id', $this->id)->sum('size_in_bytes');
        $this->uploaded_photos = File::where('user_id', $this->id)->where('type', 'photo')->count();
        $this->used_models = File::where('user_id', $this->id)->where('type', 'model')->count();
        $this->save();
    }

    public function getSubscriptionStatus()
    {
        if (!$this->subscription_start_date) {
            return 'no_subscription';
        }

        try {
            $subscriptionStart = Carbon::parse($this->subscription_start_date);  
            $currentDate = Carbon::now();  
            
            // For now, assume subscriptions are monthly
            // You can add duration_in_months to subscription model if needed
            $subscriptionExpiryDate = $subscriptionStart->addMonth();

            if ($currentDate->greaterThanOrEqualTo($subscriptionExpiryDate)) {
                return 'expired';  
            }

            if ($currentDate->greaterThanOrEqualTo($subscriptionExpiryDate->subWeek())) {
                return 'renew';  
            }

            return 'active';
        } catch (\Exception $e) {
            return 'no_subscription';
        }
    }

    protected static function booted()
    {
        static::created(function ($user) {
            // Create temp folder
            Folder::create([
                'name' => 'temp',
                'user_id' => $user->id,
                'parent_id' => null, 
                'hidden' => true,
            ]);
           
        });
    }


    public function tempFolder()
    {
        return $this->folders()->where('name', 'temp')->first();
    }

}

