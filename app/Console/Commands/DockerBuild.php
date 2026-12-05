<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AiModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class DockerBuild extends Command
{
    protected $signature = 'docker:build {modelId}';
    protected $description = 'Build Docker image for a specific model';

    public function handle()
    {
        $modelId = $this->argument('modelId');
        $model = AiModel::find($modelId);

        if (!$model) {
            $this->error("Model with ID {$modelId} not found!");
            return 1;
        }

        // Create log file
        $logFile = storage_path('logs/docker_build_' . $modelId . '.log');
        $this->writeLog($logFile, "🚀 Starting Docker build for model: {$model->name}");
        $this->info("🚀 Building Docker image for model: {$model->name}");

        // Validate model path exists
        if (!File::exists($model->path)) {
            $errorMsg = "❌ Model path does not exist: {$model->path}";
            $this->writeLog($logFile, $errorMsg);
            $this->error($errorMsg);
            $model->update(['status' => 'failed']);
            return 1;
        }

        // Check for required files
        $requiredFiles = ['Dockerfile', 'app.py', 'requirements.txt'];
        $missingFiles = [];
        
        foreach ($requiredFiles as $file) {
            if (!File::exists($model->path . DIRECTORY_SEPARATOR . $file)) {
                $missingFiles[] = $file;
            }
        }

        if (!empty($missingFiles)) {
            $errorMsg = "❌ Missing required files: " . implode(', ', $missingFiles);
            $this->writeLog($logFile, $errorMsg);
            $this->error($errorMsg);
            $model->update(['status' => 'failed']);
            return 1;
        }

        $imageTag = 'ai-model-' . $model->id;
        $buildPath = $model->path;

        $model->update(['status' => 'building']);
        $this->writeLog($logFile, "📋 Model status updated to: building");

        // Try docker buildx first, fallback to docker build
        // Properly escape the path for Windows with spaces
        $escapedPath = '"' . $buildPath . '"';
        $command = "docker buildx build --load -t {$imageTag} {$escapedPath}";
        
        $this->writeLog($logFile, "🔧 Trying command: {$command}");
        $this->info("Running: {$command}");
        Log::info("Docker build started for model {$model->name}: {$command}");
        
        // Execute Docker build with real-time output
        $output = $this->executeCommand($command, $logFile);
        
        // Detect success/failure for both buildx and regular build
        if (
            (strpos($output, 'error') === false && strpos($output, 'ERROR') === false) &&
            (
                strpos($output, 'DONE') !== false ||
                strpos($output, 'writing image') !== false ||
                strpos($output, 'exporting to image') !== false ||
                strpos($output, 'naming to') !== false
            )
        ) {
            $successMsg = "✅ Docker image built successfully!";
            $this->writeLog($logFile, $successMsg);
            $this->info($successMsg);
            Log::info("Docker build completed successfully for model {$model->name}: {$imageTag}");
            
            $model->update([
                'status' => 'stopped', // Changed from 'ready' to 'stopped'
                'docker_image' => $imageTag,
                'container_id' => null,
                'pid' => null,
            ]);
            
            $this->writeLog($logFile, "📋 Model status updated to: stopped (ready to start)");
            $this->writeLog($logFile, "🎉 Build completed successfully!");
        } else {
            $errorMsg = "❌ Docker build failed";
            $this->writeLog($logFile, $errorMsg);
            $this->writeLog($logFile, "Error output: " . $output);
            $this->error($errorMsg);
            $this->error($output);
            Log::error("Docker build failed for model {$model->name}: {$output}");
            
            $model->update(['status' => 'failed']);
            $this->writeLog($logFile, "📋 Model status updated to: failed");
        }

        return 0;
    }

    private function writeLog($logFile, $message)
    {
        $timestamp = now()->format('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
        File::append($logFile, $logMessage);
    }

    private function executeCommand($command, $logFile)
    {
        $output = '';
        
        // Try regular docker build first (more reliable than buildx)
        if (strpos($command, 'buildx') !== false) {
            $this->writeLog($logFile, "Skipping buildx, using regular docker build");
            $regularCommand = str_replace('docker buildx build --load', 'docker build', $command);
            $command = $regularCommand;
        }
        
        $this->writeLog($logFile, "Executing: {$command}");
        
        // Method 1: Try proc_open with timeout
        if (function_exists('proc_open')) {
            $this->writeLog($logFile, "Using proc_open() method with timeout");
            $descriptors = [
                0 => ['pipe', 'r'],  // stdin
                1 => ['pipe', 'w'],  // stdout
                2 => ['pipe', 'w'],  // stderr
            ];
            
            $process = proc_open($command . ' 2>&1', $descriptors, $pipes);
            
            if (is_resource($process)) {
                // Set pipes to non-blocking mode
                stream_set_blocking($pipes[1], 0);
                stream_set_blocking($pipes[2], 0);
                
                $status = proc_get_status($process);
                $timeout = 300; // 5 minutes timeout
                $elapsed = 0;
                
                while ($status['running'] && $elapsed < $timeout) {
                    // Read stdout
                    $stdout = stream_get_contents($pipes[1]);
                    if ($stdout !== false && $stdout !== '') {
                        $output .= $stdout;
                        $this->writeLog($logFile, trim($stdout));
                        $this->line(trim($stdout));
                    }
                    
                    // Read stderr
                    $stderr = stream_get_contents($pipes[2]);
                    if ($stderr !== false && $stderr !== '') {
                        $output .= $stderr;
                        $this->writeLog($logFile, trim($stderr));
                        $this->line(trim($stderr));
                    }
                    
                    // Small delay to prevent busy waiting
                    usleep(100000); // 0.1 seconds
                    $elapsed += 0.1;
                    
                    $status = proc_get_status($process);
                }
                
                // Read any remaining output
                $stdout = stream_get_contents($pipes[1]);
                if ($stdout !== false && $stdout !== '') {
                    $output .= $stdout;
                    $this->writeLog($logFile, trim($stdout));
                    $this->line(trim($stdout));
                }
                
                $stderr = stream_get_contents($pipes[2]);
                if ($stderr !== false && $stderr !== '') {
                    $output .= $stderr;
                    $this->writeLog($logFile, trim($stderr));
                    $this->line(trim($stderr));
                }
                
                // Close pipes and process
                foreach ($pipes as $pipe) {
                    fclose($pipe);
                }
                proc_close($process);
                
                if ($elapsed >= $timeout) {
                    $this->writeLog($logFile, "⚠️ Command timed out after {$timeout} seconds");
                }
                
                return $output;
            }
        }
        
        // Method 2: Fallback to shell_exec with timeout
        $this->writeLog($logFile, "Using shell_exec() fallback method");
        $this->writeLog($logFile, "Note: No real-time output available with shell_exec()");
        
        // Add timeout to command
        $timeoutCommand = "timeout 300 {$command} 2>&1";
        $output = shell_exec($timeoutCommand);
        
        if ($output) {
            $this->writeLog($logFile, $output);
            $this->line($output);
        }
        
        return $output ?: '';
    }
} 