<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\AiModel;

class CleanupDockerResources implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes
    protected $modelId;

    public function __construct($modelId = null)
    {
        $this->modelId = $modelId;
    }

    public function handle()
    {
        if ($this->modelId) {
            $this->cleanupModelResources($this->modelId);
        } else {
            $this->cleanupAllResources();
        }
    }

    /**
     * Clean up Docker resources for a specific model
     */
    private function cleanupModelResources($modelId)
    {
        $model = AiModel::find($modelId);
        if (!$model) {
            Log::info("🧹 Model {$modelId} not found, cleaning up orphaned resources by ID pattern");
        } else {
            Log::info("🧹 Starting Docker resource cleanup for model: {$model->name}");
        }

        $cleanedUp = [];

        // Remove specific container if it exists
        if ($model && $model->container_id) {
            $containerId = $model->container_id;
            shell_exec("docker stop {$containerId} 2>/dev/null");
            shell_exec("docker rm {$containerId} 2>/dev/null");
            $cleanedUp['specific_container'] = $containerId;
        }

        // Remove specific image if it exists
        if ($model && $model->docker_image) {
            $imageName = $model->docker_image;
            shell_exec("docker rmi {$imageName} 2>/dev/null");
            $cleanedUp['specific_image'] = $imageName;
        }

        // Also try to remove by model ID pattern (works even if model is deleted)
        $modelId = $model ? $model->id : $modelId;
        $containerName = "ai-model-{$modelId}";
        $imageName = "ai-model-{$modelId}";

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
                if (strpos($image, "ai-model-{$modelId}") !== false) {
                    shell_exec("docker rmi {$image} 2>/dev/null");
                    $cleanedUp['dangling_images'][] = $image;
                }
            }
        }

        // Check for any containers with similar names (in case of partial matches)
        $similarContainers = shell_exec("docker ps -a --format '{{.Names}}' | grep 'ai-model-{$modelId}' 2>/dev/null");
        if ($similarContainers) {
            $containerList = array_filter(explode("\n", $similarContainers));
            foreach ($containerList as $container) {
                if (trim($container) && $container !== $containerName) {
                    shell_exec("docker stop {$container} 2>/dev/null");
                    shell_exec("docker rm {$container} 2>/dev/null");
                    $cleanedUp['similar_containers'][] = $container;
                }
            }
        }

        Log::info("✅ Model-specific Docker cleanup completed: " . json_encode($cleanedUp));
    }

    /**
     * Clean up all orphaned Docker resources
     */
    private function cleanupAllResources()
    {
        Log::info("🧹 Starting Docker resource cleanup");

        $cleanedUp = [];

        // Remove stopped containers
        $stoppedContainers = shell_exec("docker container ls -a --filter 'status=exited' --format '{{.ID}}'");
        if ($stoppedContainers) {
            $containerIds = array_filter(explode("\n", $stoppedContainers));
            foreach ($containerIds as $containerId) {
                shell_exec("docker rm {$containerId} 2>/dev/null");
            }
            $cleanedUp['containers'] = count($containerIds);
        }

        // Remove unused images
        $unusedImages = shell_exec("docker image ls --filter 'dangling=true' --format '{{.ID}}'");
        if ($unusedImages) {
            $imageIds = array_filter(explode("\n", $unusedImages));
            foreach ($imageIds as $imageId) {
                shell_exec("docker rmi {$imageId} 2>/dev/null");
            }
            $cleanedUp['images'] = count($imageIds);
        }

        // Remove build cache
        shell_exec("docker builder prune -f 2>/dev/null");
        $cleanedUp['build_cache'] = true;

        // Remove unused volumes (be careful with this)
        $unusedVolumes = shell_exec("docker volume ls --filter 'dangling=true' --format '{{.Name}}'");
        if ($unusedVolumes) {
            $volumeNames = array_filter(explode("\n", $unusedVolumes));
            foreach ($volumeNames as $volumeName) {
                shell_exec("docker volume rm {$volumeName} 2>/dev/null");
            }
            $cleanedUp['volumes'] = count($volumeNames);
        }

        Log::info("✅ Docker cleanup completed: " . json_encode($cleanedUp));
    }
}
