<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Requests\Admin\StoreModelRequest;
use App\Http\Requests\Admin\UpdateModelStatusRequest;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use ZipArchive;
use App\Models\AiModel;
use App\Jobs\BuildDockerImage;
use App\Jobs\StartDockerContainer;
use App\Jobs\StopDockerContainer;
use App\Jobs\StopDockerBuild;
use App\Jobs\CleanupDockerResources;

class ModelController extends Controller
{
    public function __construct()
    {
        // Middleware is handled at the route level in web.php
    }

    /**
     * Display a listing of AI models
     */
    public function index()
    {
        $models = AiModel::orderBy('created_at', 'desc')->get();
        return view('admin.models.index', compact('models'));
    }

    /**
     * Upload a new AI model
     */
    public function store(StoreModelRequest $request)
    {
        try {
            $modelName = str_replace(' ', '_', $request->name);
            $fileName = $modelName . '_model.zip';
            $filePath = storage_path('ai_models/' . $fileName);
            
            // Ensure directory exists
            if (!File::exists(storage_path('ai_models/'))) {
                File::makeDirectory(storage_path('ai_models/'), 0755, true);
            }
            
            $request->file('model')->move(storage_path('ai_models/'), $fileName);
            $extractPath = storage_path('ai_models/' . pathinfo($fileName, PATHINFO_FILENAME));

            $zip = new ZipArchive;
            $zipStatus = $zip->open($filePath);

            if ($zipStatus === TRUE) {
                $zip->extractTo($extractPath);
                $zip->close();
            } else {
                return redirect()->back()->with('error', 'Failed to extract model');
            }

            // Delete Model File
            unlink($filePath);

            $pythonFile = $extractPath . DIRECTORY_SEPARATOR . 'app.py';
            
            if (file_exists($pythonFile)) {
                $model = AiModel::create([
                    'name' => $modelName,
                    'description' => $request->description,
                    'path' => $extractPath,
                    'port' => $request->port,
                    'status' => 'pending',
                ]);

                // Queue the Docker build job
                BuildDockerImage::dispatch($model->id)
                    ->onQueue('docker-builds')
                    ->delay(now()->addSeconds(5));

                return redirect()->route('admin.models.index')
                    ->with('success', 'Model uploaded successfully! Docker build started in background.');
            }

            return redirect()->back()->with('error', 'Model not uploaded - app.py not found');
        } catch (\Exception $e) {
            Log::error('Model upload failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Model upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Start a stopped model
     */
    public function startModel(AiModel $model)
    {
        try {
            if ($model->status !== 'stopped' && $model->status !== 'ready') {
                return response()->json(['error' => 'Model must be in stopped or ready status to start'], 400);
            }

            // Queue the start container job
            StartDockerContainer::dispatch($model->id)
                ->onQueue('docker-containers')
                ->delay(now()->addSeconds(2));

            return response()->json(['message' => 'Model start initiated. Check status in a few moments.']);
        } catch (\Exception $e) {
            \Log::error('Model start failed: ' . $e->getMessage());
            return response()->json(['error' => 'Model start failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Stop a running model
     */
    public function stopModel(AiModel $model)
    {
        try {
            if ($model->status !== 'running') {
                return response()->json(['error' => 'Model must be in running status to stop'], 400);
            }

            // Queue the stop container job
            StopDockerContainer::dispatch($model->id)
                ->onQueue('docker-containers')
                ->delay(now()->addSeconds(2));

            return response()->json(['message' => 'Model stop initiated. Check status in a few moments.']);
        } catch (\Exception $e) {
            \Log::error('Model stop failed: ' . $e->getMessage());
            return response()->json(['error' => 'Model stop failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified model
     */
    public function destroy(AiModel $model)
    {
        try {
            $modelId = $model->id;
            $modelName = $model->name;

            // If model is running, stop it first
            if ($model->status === 'running') {
                StopDockerContainer::dispatch($modelId)
                    ->onQueue('docker-containers')
                    ->delay(now()->addSeconds(1));
                
                // Wait a moment for container to stop
                sleep(2);
            }

            // If model is building, stop the build
            if ($model->status === 'building') {
                StopDockerBuild::dispatch($modelId)
                    ->onQueue('docker-builds')
                    ->delay(now()->addSeconds(1));
                
                // Wait a moment for build to stop
                sleep(2);
            }

            // Clean up Docker resources immediately before deleting model
            $this->cleanupModelDockerResources($model);

            // Delete files
            if (File::exists($model->path)) {
                File::deleteDirectory($model->path);
            }

            // Delete the model
            $model->delete();

            return redirect()->route('admin.models.index')
                ->with('success', 'Model deleted successfully! Docker resources have been cleaned up.');
        } catch (\Exception $e) {
            Log::error('Model deletion failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Model deletion failed: ' . $e->getMessage());
        }
    }

    /**
     * Clean up Docker resources for a specific model
     */
    private function cleanupModelDockerResources(AiModel $model)
    {
        Log::info("🧹 Starting immediate Docker cleanup for model: {$model->name}");

        $cleanedUp = [];

        // Remove specific container if it exists
        if ($model->container_id) {
            $containerId = $model->container_id;
            shell_exec("docker stop {$containerId} 2>/dev/null");
            shell_exec("docker rm {$containerId} 2>/dev/null");
            $cleanedUp['specific_container'] = $containerId;
        }

        // Remove specific image if it exists
        if ($model->docker_image) {
            $imageName = $model->docker_image;
            shell_exec("docker rmi {$imageName} 2>/dev/null");
            $cleanedUp['specific_image'] = $imageName;
        }

        // Also try to remove by model ID pattern
        $containerName = "ai-model-{$model->id}";
        $imageName = "ai-model-{$model->id}";

        // Remove container by name
        shell_exec("docker stop {$containerName} 2>/dev/null");
        shell_exec("docker rm {$containerName} 2>/dev/null");
        $cleanedUp['container_by_name'] = $containerName;

        // Remove image by name (with and without tags)
        shell_exec("docker rmi {$imageName} 2>/dev/null");
        shell_exec("docker rmi {$imageName}:latest 2>/dev/null");
        shell_exec("docker rmi {$imageName}:* 2>/dev/null");
        $cleanedUp['image_by_name'] = $imageName;

        // Also try to remove any dangling images that might be related
        $danglingImages = shell_exec("docker images --filter 'dangling=true' --format '{{.Repository}}:{{.Tag}}' | grep 'ai-model' 2>/dev/null");
        if ($danglingImages) {
            $imageList = array_filter(explode("\n", $danglingImages));
            foreach ($imageList as $image) {
                if (strpos($image, "ai-model-{$model->id}") !== false) {
                    shell_exec("docker rmi {$image} 2>/dev/null");
                    $cleanedUp['dangling_images'][] = $image;
                }
            }
        }

        Log::info("✅ Immediate Docker cleanup completed for model {$model->name}: " . json_encode($cleanedUp));
    }

    /**
     * Rebuild Docker image for a failed model
     */
    public function rebuild(AiModel $model)
    {
        try {
            // Check if model path exists
            if (!File::exists($model->path)) {
                return response()->json(['error' => 'Model files not found'], 404);
            }

            // Check if model can be rebuilt
            if (!in_array($model->status, ['failed', 'stopped', 'ready'])) {
                return response()->json(['error' => 'Model cannot be rebuilt in current status'], 400);
            }

            // Reset model status to pending
            $model->update(['status' => 'pending']);

            // Queue the Docker build job
            BuildDockerImage::dispatch($model->id)
                ->onQueue('docker-builds')
                ->delay(now()->addSeconds(5));

            return response()->json(['message' => 'Docker rebuild started in background. Check the build logs for progress.']);
        } catch (\Exception $e) {
            Log::error('Model rebuild failed: ' . $e->getMessage());
            return response()->json(['error' => 'Model rebuild failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get Docker build logs for a model
     */
    public function buildLogs(AiModel $model)
    {
        try {
            $logFile = storage_path('logs/docker_build_' . $model->id . '.log');
            
            if (File::exists($logFile)) {
                $logs = File::get($logFile);
            } else {
                $logs = "No build logs available for this model.\n";
            }

            // Determine build status and progress
            $status = $model->status;
            $progress = 0;
            $completed = false;

            switch ($status) {
                case 'pending':
                    $status = 'Waiting to start build...';
                    $progress = 0;
                    break;
                case 'building':
                    $status = 'Building Docker image...';
                    $progress = 50; // Estimate
                    break;
                case 'stopped':
                    $status = 'Build completed successfully!';
                    $progress = 100;
                    $completed = true;
                    break;
                case 'failed':
                    $status = 'Build failed. Check logs for details.';
                    $progress = 100;
                    $completed = true;
                    break;
            }

            return response()->json([
                'logs' => $logs,
                'status' => $status,
                'progress' => $progress,
                'completed' => $completed,
                'model_status' => $model->status
            ]);
        } catch (\Exception $e) {
            Log::error('Build logs failed: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to get build logs: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get container logs for a running model
     */
    public function containerLogs(AiModel $model)
    {
        try {
            if ($model->status !== 'running' || !$model->container_id) {
                return response()->json(['error' => 'Model is not running or container not found'], 400);
            }

            // Get container logs using docker logs command
            $command = "docker logs --tail 100 {$model->container_id} 2>&1";
            $logs = shell_exec($command);

            if ($logs === null) {
                $logs = "No container logs available or container not found.\n";
            }

            // Check if container is still running
            $checkCommand = "docker ps --filter id={$model->container_id} --format '{{.Status}}'";
            $containerStatus = trim(shell_exec($checkCommand));
            $completed = empty($containerStatus);

            return response()->json([
                'logs' => $logs,
                'status' => $containerStatus ? 'Running' : 'Stopped',
                'completed' => $completed,
                'model_status' => $model->status
            ]);
        } catch (\Exception $e) {
            Log::error('Container logs failed: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to get container logs: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get Docker system information
     */
    public function dockerInfo()
    {
        try {
            $info = [];
            
            // Check Docker version
            $dockerVersion = shell_exec('docker --version 2>&1');
            $info[] = "=== Docker Version ===";
            $info[] = trim($dockerVersion) ?: 'Docker not found';
            $info[] = "";
            
            // Check Docker daemon
            $dockerInfo = shell_exec('docker info 2>&1');
            $info[] = "=== Docker Daemon Status ===";
            if (strpos($dockerInfo, 'Server Version') !== false) {
                $info[] = "✅ Docker daemon is running";
                
                // Extract key information
                $lines = explode("\n", $dockerInfo);
                foreach ($lines as $line) {
                    if (strpos($line, 'Server Version:') !== false ||
                        strpos($line, 'Operating System:') !== false ||
                        strpos($line, 'Kernel Version:') !== false ||
                        strpos($line, 'Total Memory:') !== false) {
                        $info[] = trim($line);
                    }
                }
            } else {
                $info[] = "❌ Docker daemon is not running";
                $info[] = $dockerInfo;
            }
            $info[] = "";
            
            // Check Docker images
            $images = shell_exec('docker images --format "table {{.Repository}}\t{{.Tag}}\t{{.Size}}" 2>&1');
            $info[] = "=== Docker Images ===";
            if (strpos($images, 'REPOSITORY') !== false) {
                $info[] = $images;
            } else {
                $info[] = "No Docker images found";
            }
            $info[] = "";
            
            // Check Docker containers
            $containers = shell_exec('docker ps -a --format "table {{.Names}}\t{{.Image}}\t{{.Status}}" 2>&1');
            $info[] = "=== Docker Containers ===";
            if (strpos($containers, 'NAMES') !== false) {
                $info[] = $containers;
            } else {
                $info[] = "No Docker containers found";
            }
            
            $output = implode("\n", $info);
            
            if (empty($output)) {
                $output = "No Docker information available";
            }

            return response()->json(['info' => $output]);
        } catch (\Exception $e) {
            Log::error('Docker info failed: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to get Docker information: ' . $e->getMessage()], 500);
        }
    }



    /**
     * Stop Docker build for a model
     */
    public function stopBuild(AiModel $model)
    {
        try {
            if ($model->status !== 'building') {
                return response()->json(['error' => 'Model is not currently building'], 400);
            }

            // Queue the stop build job
            StopDockerBuild::dispatch($model->id)
                ->onQueue('docker-builds')
                ->delay(now()->addSeconds(1));

            return response()->json(['message' => 'Build stop initiated. The build will be cancelled shortly.']);
        } catch (\Exception $e) {
            Log::error('Stop build failed: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to stop build: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show the form for editing the specified model
     */
    public function edit(AiModel $model)
    {
        return view('admin.models.edit', compact('model'));
    }

    /**
     * Update the specified model in storage
     */
    public function update(Request $request, AiModel $model)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'port' => 'required|integer',
        ]);
        $model->update($validated);
        return redirect()->route('admin.models.index')->with('success', 'Model updated successfully!');
    }
} 