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

class StartDockerContainer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes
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

        if ($model->status !== 'stopped') {
            Log::error("❌ Model {$model->name} is not in stopped status");
            return;
        }

        try {
            Log::info("🚀 Starting Docker container for model: {$model->name}");

            $imageTag = $model->docker_image ?: 'ai-model-' . $model->id;
            
            // Ensure image tag has :latest if no tag is specified
            if (strpos($imageTag, ':') === false) {
                $imageTag .= ':latest';
            }
            
            $port = $model->port;
            $containerName = 'ai-model-' . $model->id;

            // Ensure Docker network exists
            $this->ensureDockerNetwork();

            // Check if Docker image exists
            $this->verifyDockerImage($imageTag);

            // Remove any existing container with the same name
            shell_exec("docker rm -f {$containerName} 2>/dev/null");

            // Start the container with port mapping to host
            // Container internal port is mapped to host port for Laravel access
            $command = "docker run -d --name {$containerName} --network ai-models-network -p {$port}:{$port} {$imageTag}";
            Log::info("Running command: {$command}");
            $containerId = trim(shell_exec($command));

            if (!$containerId) {
                throw new Exception("Failed to start Docker container - no container ID returned");
            }

            Log::info("Container ID: {$containerId}");

            // Wait a moment for container to start
            sleep(3);

            // Get detailed container status and logs
            $status = shell_exec("docker inspect --format='{{.State.Status}}' {$containerId} 2>/dev/null");
            $status = trim($status);
            
            if ($status !== 'running') {
                // Get container logs to see what went wrong
                $logs = shell_exec("docker logs {$containerId} 2>&1");
                $exitCode = shell_exec("docker inspect --format='{{.State.ExitCode}}' {$containerId} 2>/dev/null");
                $error = shell_exec("docker inspect --format='{{.State.Error}}' {$containerId} 2>/dev/null");
                
                Log::error("Container failed to start. Status: {$status}, Exit Code: {$exitCode}, Error: {$error}");
                Log::error("Container logs: " . $logs);
                
                throw new Exception("Container started but is not running. Status: {$status}, Exit Code: {$exitCode}, Error: {$error}. Check logs for details.");
            }

            // Test network connectivity to the container
            $this->testContainerConnectivity($port, $containerName);

            // Update model status
            $model->update([
                'status' => 'running',
                'container_id' => $containerId,
                'pid' => null, // Not used for Docker
            ]);

            Log::info("✅ Docker container started successfully for model {$model->name}: {$containerId}");

        } catch (Exception $e) {
            Log::error("❌ Failed to start container for model {$model->name}: " . $e->getMessage());
            $model->update(['status' => 'failed']);
            throw $e;
        }
    }

    /**
     * Verify Docker image exists
     */
    private function verifyDockerImage($imageTag)
    {
        // Check for exact match first
        $imageExists = shell_exec("docker images --format '{{.Repository}}:{{.Tag}}' | grep '^{$imageTag}$'");
        
        // If not found, check for image with latest tag
        if (empty(trim($imageExists))) {
            $imageExists = shell_exec("docker images --format '{{.Repository}}:{{.Tag}}' | grep '^{$imageTag}:latest$'");
        }
        
        // If still not found, check just the repository name
        if (empty(trim($imageExists))) {
            $imageExists = shell_exec("docker images --format '{{.Repository}}' | grep '^{$imageTag}$'");
        }
        
        if (empty(trim($imageExists))) {
            // Get list of available images for debugging
            $availableImages = shell_exec("docker images --format '{{.Repository}}:{{.Tag}}' | grep ai-model");
            Log::error("Available ai-model images: " . $availableImages);
            throw new Exception("Docker image '{$imageTag}' not found. Please build the image first.");
        }
        
        Log::info("✅ Docker image found: {$imageTag}");
    }

    /**
     * Ensure the Docker network exists
     */
    private function ensureDockerNetwork()
    {
        $networkName = 'ai-models-network';
        
        // Check if network exists
        $networkExists = shell_exec("docker network ls --format '{{.Name}}' | grep '^{$networkName}$'");
        
        if (empty(trim($networkExists))) {
            Log::info("Creating Docker network: {$networkName}");
            shell_exec("docker network create {$networkName}");
            Log::info("✅ Docker network created: {$networkName}");
        } else {
            Log::info("✅ Docker network already exists: {$networkName}");
        }
    }

    /**
     * Test network connectivity to the container
     */
    private function testContainerConnectivity($port, $containerName)
    {
        $maxAttempts = 10;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            $attempt++;
            
            // Test if the container is accessible via localhost (exposed port)
            // Try to connect to the predict endpoint - even a 405 Method Not Allowed means it's working
            $command = "curl -s -o /dev/null -w '%{http_code}' http://localhost:{$port}/predict 2>/dev/null || echo '000'";
            $response = trim(shell_exec($command));
            
            // Any HTTP status code (even 405) means the container is responding
            if ($response !== '000' && $response !== '') {
                Log::info("✅ Container {$containerName} is accessible on localhost:{$port} (HTTP: {$response})");
                return true;
            }
            
            Log::info("⏳ Waiting for container {$containerName} to be accessible on localhost:{$port} (attempt {$attempt}/{$maxAttempts})");
            sleep(2);
        }
        
        throw new Exception("Container {$containerName} is not accessible on localhost:{$port} after {$maxAttempts} attempts");
    }

    public function failed(Exception $exception)
    {
        $model = AiModel::find($this->modelId);
        if ($model) {
            $model->update(['status' => 'failed']);
            Log::error("Start container job failed permanently for model {$model->name}: " . $exception->getMessage());
        }
    }
}
