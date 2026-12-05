<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\AiModel;
use Exception;

class StopDockerContainer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 120; // 2 minutes
    public $tries = 2;

    protected $modelId;

    public function __construct($modelId)
    {
        $this->modelId = $modelId;
    }

    public function handle()
    {
        $model = AiModel::find($this->modelId);
        if (!$model) {
            Log::error("❌ Model not found: ID {$this->modelId}");
            return;
        }

        if ($model->status !== 'running') {
            Log::error("❌ Model {$model->name} is not running");
            return;
        }

        try {
            Log::info("🛑 Stopping Docker container for model: {$model->name}");

            if ($model->container_id) {
                // Stop the container
                shell_exec("docker stop {$model->container_id} 2>/dev/null");
                
                // Remove the container
                shell_exec("docker rm {$model->container_id} 2>/dev/null");
            }

            // Update model status
            $model->update([
                'status' => 'stopped',
                'container_id' => null,
                'pid' => null,
            ]);

            Log::info("✅ Docker container stopped successfully for model {$model->name}");

        } catch (Exception $e) {
            Log::error("❌ Failed to stop container for model {$model->name}: " . $e->getMessage());
            throw $e;
        }
    }

    public function failed(Exception $exception)
    {
        $model = AiModel::find($this->modelId);
        if ($model) {
            Log::error("Stop container job failed permanently for model {$model->name}: " . $exception->getMessage());
        }
    }
}
