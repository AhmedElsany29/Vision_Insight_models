<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'storage_limit',
        'operation_limit',
        'description',
        'features',
        'is_default',
        'is_free',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_free' => 'boolean',
        'price' => 'decimal:2',
        'storage_limit' => 'integer',
        'operation_limit' => 'integer',
        'features' => 'array',
    ];

    public $timestamps = true; 

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function aiModels()
    {
        return $this->belongsToMany(AiModel::class, 'subscription_models');
    }

    public static function getFree()
    {
        return static::where('is_free', true)->first();
    }

    public static function getDefault()
    {
        return static::where('is_default', true)->first();
    }

    // Unlimited logic methods
    public function isStorageUnlimited(): bool
    {
        return $this->storage_limit === 0;
    }

    public function isMonthlyAiOperationsUnlimited(): bool
    {
        return $this->operation_limit === 0;
    }

    // Format methods for display
    public function getStorageLimitDisplay(): string
    {
        if ($this->isStorageUnlimited()) {
            return 'Unlimited';
        }
        return number_format($this->storage_limit / (1024 * 1024), 0) . ' MB';
    }

    public function getAvailableModelsDisplay(): string
    {
        $count = $this->aiModels()->count();
        return $count . ' model' . ($count !== 1 ? 's' : '');
    }

    public function getMonthlyAiOperationsDisplay(): string
    {
        if ($this->isMonthlyAiOperationsUnlimited()) {
            return 'Unlimited';
        }
        return number_format($this->operation_limit) . ' images/month';
    }

    // Check if any limit is unlimited
    public function hasUnlimitedFeatures(): bool
    {
        return $this->isStorageUnlimited() || 
               $this->isMonthlyAiOperationsUnlimited();
    }


    // Check if a specific model is available
    public function hasModel($modelId): bool
    {
        return $this->aiModels()->where('id', $modelId)->exists();
    }
}