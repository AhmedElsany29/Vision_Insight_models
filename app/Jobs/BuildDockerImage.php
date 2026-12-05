<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use App\Models\AiModel;
use Exception;

class BuildDockerImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 minutes
    public $tries = 3;
    public $backoff = [60, 300, 600]; // Retry delays: 1min, 5min, 10min

    protected $modelId;
    protected $imageTag;
    protected $buildPath;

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

        $this->imageTag = 'ai-model-' . $model->id;
        $this->buildPath = $model->path;

        Log::info("🚀 Starting Docker build for model: {$model->name}");

        try {
            // Validate model path and files
            $this->validateModelFiles();

            // Update model status
            $model->update(['status' => 'building']);

            // Create log file
            $logFile = storage_path('logs/docker_build_' . $this->modelId . '.log');
            $this->writeLog($logFile, "🚀 Starting Docker build for model: {$model->name}");

            // Execute Docker build
            $output = $this->executeDockerBuild($logFile);

            // Check build result
            if ($this->isBuildSuccessful($output)) {
                $this->handleBuildSuccess($model, $logFile);
            } else {
                $this->handleBuildFailure($model, $output, $logFile);
            }

        } catch (Exception $e) {
            Log::error("❌ Build failed with exception: " . $e->getMessage());
            $this->handleBuildFailure($model, $e->getMessage(), $logFile ?? null);
            throw $e; // Re-throw for job retry
        }
    }

    protected function validateModelFiles()
    {
        if (!File::exists($this->buildPath)) {
            throw new Exception("Model path does not exist: {$this->buildPath}");
        }

        $requiredFiles = ['Dockerfile', 'app.py', 'requirements.txt'];
        $missingFiles = [];
        
        foreach ($requiredFiles as $file) {
            if (!File::exists($this->buildPath . DIRECTORY_SEPARATOR . $file)) {
                $missingFiles[] = $file;
            }
        }

        if (!empty($missingFiles)) {
            throw new Exception("Missing required files: " . implode(', ', $missingFiles));
        }
    }

    protected function executeDockerBuild($logFile)
    {
        $escapedPath = '"' . $this->buildPath . '"';
        $command = "docker build -t {$this->imageTag} {$escapedPath}";
        
        $this->writeLog($logFile, "🔧 Executing: {$command}");
        
        // Use proc_open for real-time output
        if (function_exists('proc_open')) {
            return $this->executeWithProcOpen($command, $logFile);
        } else {
            return $this->executeWithShellExec($command, $logFile);
        }
    }

    protected function executeWithProcOpen($command, $logFile)
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        
        $process = proc_open($command . ' 2>&1', $descriptors, $pipes);
        $output = '';
        
        if (is_resource($process)) {
            stream_set_blocking($pipes[1], 0);
            stream_set_blocking($pipes[2], 0);
            
            $status = proc_get_status($process);
            $timeout = $this->timeout;
            $elapsed = 0;
            
            while ($status['running'] && $elapsed < $timeout) {
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                
                if ($stdout !== false && $stdout !== '') {
                    $output .= $stdout;
                    $this->writeLog($logFile, trim($stdout));
                }
                if ($stderr !== false && $stderr !== '') {
                    $output .= $stderr;
                    $this->writeLog($logFile, trim($stderr));
                }
                
                usleep(100000); // 0.1 seconds
                $elapsed += 0.1;
                $status = proc_get_status($process);
            }
            
            // Read remaining output
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            if ($stdout !== false && $stdout !== '') $output .= $stdout;
            if ($stderr !== false && $stderr !== '') $output .= $stderr;
            
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            proc_close($process);
            
            if ($elapsed >= $timeout) {
                $this->writeLog($logFile, "⚠️ Build timed out after {$timeout} seconds");
            }
        }
        
        return $output;
    }

    protected function executeWithShellExec($command, $logFile)
    {
        $this->writeLog($logFile, "Using shell_exec fallback (no real-time output)");
        $output = shell_exec($command . ' 2>&1');
        
        if ($output) {
            $this->writeLog($logFile, $output);
        }
        
        return $output ?: '';
    }

    protected function isBuildSuccessful($output)
    {
        return (
            (strpos($output, 'error') === false && strpos($output, 'ERROR') === false) &&
            (
                strpos($output, 'DONE') !== false ||
                strpos($output, 'writing image') !== false ||
                strpos($output, 'exporting to image') !== false ||
                strpos($output, 'naming to') !== false
            )
        );
    }

    protected function handleBuildSuccess($model, $logFile)
    {
        $successMsg = "✅ Docker image built successfully!";
        $this->writeLog($logFile, $successMsg);
        Log::info("Docker build completed successfully for model {$model->name}: {$this->imageTag}");
        
        $model->update([
            'status' => 'stopped',
            'docker_image' => $this->imageTag,
            'container_id' => null,
        ]);
        
        $this->writeLog($logFile, "📋 Model status updated to: stopped (ready to start)");
        $this->writeLog($logFile, "🎉 Build completed successfully!");
    }

    protected function handleBuildFailure($model, $error, $logFile = null)
    {
        $errorMsg = "❌ Docker build failed";
        if ($logFile) {
            $this->writeLog($logFile, $errorMsg);
            $this->writeLog($logFile, "Error: " . $error);
        }
        
        Log::error("Docker build failed for model {$model->name}: {$error}");
        $model->update([
            'status' => 'failed',
            'docker_image' => null,
            'container_id' => null,
            'pid' => null,
        ]);
        
        if ($logFile) {
            $this->writeLog($logFile, "📋 Model status updated to: failed");
        }
    }

    protected function writeLog($logFile, $message)
    {
        $timestamp = now()->format('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
        File::append($logFile, $logMessage);
    }

    public function failed(Exception $exception)
    {
        $model = AiModel::find($this->modelId);
        if ($model) {
            $model->update(['status' => 'failed']);
            Log::error("Docker build job failed permanently for model {$model->name}: " . $exception->getMessage());
        }
    }
}
