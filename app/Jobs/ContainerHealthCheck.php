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

class ContainerHealthCheck implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes

    public function handle()
    {
        Log::info("🏥 Starting container health check");

        $runningModels = AiModel::where('status', 'running')->get();
        $checkedCount = 0;
        $fixedCount = 0;

        foreach ($runningModels as $model) {
            $checkedCount++;
            
            if ($this->checkContainerHealth($model)) {
                $fixedCount++;
            }
        }

        Log::info("✅ Health check completed: {$checkedCount} containers checked, {$fixedCount} issues fixed");
    }

    protected function checkContainerHealth(AiModel $model)
    {
        if (!$model->container_id) {
            Log::warning("⚠️ Model {$model->name} marked as running but has no container ID");
            $model->update(['status' => 'failed']);
            return true;
        }

        // Check if container exists and is running
        $status = shell_exec("docker inspect --format='{{.State.Status}}' {$model->container_id} 2>/dev/null");
        $status = trim($status);

        if (empty($status)) {
            Log::warning("⚠️ Container {$model->container_id} for model {$model->name} not found");
            $model->update(['status' => 'failed']);
            return true;
        }

        if ($status !== 'running') {
            Log::warning("⚠️ Container {$model->container_id} for model {$model->name} is not running (status: {$status})");
            $model->update(['status' => 'failed']);
            return true;
        }

        // Check if the application is responding (optional)
        if (!$this->checkApplicationHealth($model)) {
            Log::warning("⚠️ Application in container {$model->container_id} for model {$model->name} is not responding");
            // Don't mark as failed immediately, just log the warning
            return false;
        }

        return false; // No issues found
    }

    protected function checkApplicationHealth(AiModel $model)
    {
        try {
            $url = "http://localhost:{$model->port}/health";
            $response = file_get_contents($url, false, stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'ignore_errors' => true
                ]
            ]));
            
            return $response !== false;
        } catch (Exception $e) {
            return false;
        }
    }
}
