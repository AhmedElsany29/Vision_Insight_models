<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\AiModel;

class StopDockerBuild implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60; // 1 minute timeout
    public $tries = 1; // Don't retry this job

    protected $modelId;

    /**
     * Create a new job instance.
     */
    public function __construct($modelId)
    {
        $this->modelId = $modelId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            $model = AiModel::find($this->modelId);
            
            if (!$model) {
                Log::error("StopDockerBuild: Model {$this->modelId} not found");
                return;
            }

            Log::info("StopDockerBuild: Stopping build for model {$model->name} (ID: {$this->modelId})");

            // Update model status to failed
            $model->update(['status' => 'failed']);

            // Get the image name for this model
            $imageName = "ai-model-" . $model->id;

            // Stop any running Docker build processes for this specific image
            $this->stopDockerBuildProcess($imageName);

            // Clean up any partial build artifacts
            $this->cleanupBuildArtifacts($imageName);

            // Update the build log
            $this->updateBuildLog($model);

            Log::info("StopDockerBuild: Successfully stopped build for model {$model->name}");

        } catch (\Exception $e) {
            Log::error("StopDockerBuild: Error stopping build for model {$this->modelId}: " . $e->getMessage());
            
            // Ensure model status is set to failed even if cleanup fails
            if ($model = AiModel::find($this->modelId)) {
                $model->update(['status' => 'failed']);
            }
        }
    }

    /**
     * Stop Docker build process for specific image
     */
    private function stopDockerBuildProcess($imageName)
    {
        try {
            // Find and kill Docker build processes for this specific image
            $command = "ps aux | grep 'docker build.*{$imageName}' | grep -v grep | awk '{print \$2}'";
            $pids = shell_exec($command);
            
            if ($pids) {
                $pidArray = array_filter(explode("\n", trim($pids)));
                
                foreach ($pidArray as $pid) {
                    if (is_numeric($pid)) {
                        Log::info("StopDockerBuild: Killing Docker build process PID: {$pid}");
                        shell_exec("kill -9 {$pid} 2>/dev/null");
                    }
                }
            }

            // Also try to stop any Docker buildx processes
            $buildxCommand = "ps aux | grep 'docker buildx.*{$imageName}' | grep -v grep | awk '{print \$2}'";
            $buildxPids = shell_exec($buildxCommand);
            
            if ($buildxPids) {
                $buildxPidArray = array_filter(explode("\n", trim($buildxPids)));
                
                foreach ($buildxPidArray as $pid) {
                    if (is_numeric($pid)) {
                        Log::info("StopDockerBuild: Killing Docker buildx process PID: {$pid}");
                        shell_exec("kill -9 {$pid} 2>/dev/null");
                    }
                }
            }

        } catch (\Exception $e) {
            Log::error("StopDockerBuild: Error stopping Docker build process: " . $e->getMessage());
        }
    }

    /**
     * Clean up build artifacts
     */
    private function cleanupBuildArtifacts($imageName)
    {
        try {
            // Remove any partial Docker images
            shell_exec("docker rmi {$imageName} 2>/dev/null");
            
            // Remove any dangling images that might be related
            shell_exec("docker image prune -f 2>/dev/null");
            
            Log::info("StopDockerBuild: Cleaned up build artifacts for {$imageName}");
            
        } catch (\Exception $e) {
            Log::error("StopDockerBuild: Error cleaning up build artifacts: " . $e->getMessage());
        }
    }

    /**
     * Update the build log with stop message
     */
    private function updateBuildLog($model)
    {
        try {
            $logFile = storage_path('logs/docker_build_' . $model->id . '.log');
            
            if (file_exists($logFile)) {
                $timestamp = now()->format('Y-m-d H:i:s');
                $stopMessage = "\n[{$timestamp}] BUILD STOPPED BY USER\n";
                $stopMessage .= "[{$timestamp}] Model status set to: failed\n";
                $stopMessage .= "[{$timestamp}] Build process terminated\n";
                
                file_put_contents($logFile, $stopMessage, FILE_APPEND);
            }
            
        } catch (\Exception $e) {
            Log::error("StopDockerBuild: Error updating build log: " . $e->getMessage());
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception)
    {
        Log::error("StopDockerBuild: Job failed for model {$this->modelId}: " . $exception->getMessage());
        
        // Ensure model status is set to failed
        if ($model = AiModel::find($this->modelId)) {
            $model->update(['status' => 'failed']);
        }
    }
} 