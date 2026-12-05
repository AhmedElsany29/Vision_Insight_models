<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\AiModel
 *
 * @property int $id
 * @property string $name
 * @property string $description
 * @property int $port
 * @property string $path
 * @property int $users
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */


class AiModel extends Model
{
    use HasFactory;

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_BUILDING = 'building';
    const STATUS_STOPPED = 'stopped';
    const STATUS_RUNNING = 'running';
    const STATUS_FAILED = 'failed';

    protected $table = 'ai_models';
    protected $fillable = [
        'name', 'description', 'path', 'port', 'status', 'docker_image', 'pid', 'container_id'
    ];

    // Status helper methods
    public function isPending() { return $this->status === self::STATUS_PENDING; }
    public function isBuilding() { return $this->status === self::STATUS_BUILDING; }
    public function isStopped() { return $this->status === self::STATUS_STOPPED; }
    public function isRunning() { return $this->status === self::STATUS_RUNNING; }
    public function isFailed() { return $this->status === self::STATUS_FAILED; }

    public function canStart() { return $this->isStopped(); }
    public function canStop() { return $this->isRunning(); }
    public function canRebuild() { return $this->isFailed() || $this->isStopped(); }
    public function canViewLogs() { return $this->isBuilding() || $this->isFailed(); }

    protected $attributes=[
        'users'=>0
    ];

    public function subscriptions()
    {
        return $this->belongsToMany(Subscription::class, 'subscription_models');
    }

    public function userUsage()
    {
        return $this->belongsToMany(User::class, 'ai_model_user')
                    ->withPivot('usage_count', 'month_year')
                    ->withTimestamps();
    }

}
