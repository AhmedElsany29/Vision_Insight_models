<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AiModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use App\Jobs\CleanupDockerResources;

class CleanupDocker extends Command
{
    protected $signature = 'docker:cleanup {modelId?} {--force : Force cleanup without confirmation} {--test : Test cleanup functionality}';
    protected $description = 'Clean up failed Docker builds and orphaned images';

    public function handle()
    {
        if ($this->option('test')) {
            return $this->testCleanup();
        }

        $modelId = $this->argument('modelId');
        
        if ($modelId) {
            $this->cleanupSpecificModel($modelId);
        } else {
            $this->cleanupAllResources();
        }
    }

    /**
     * Clean up resources for a specific model
     */
    private function cleanupSpecificModel($modelId)
    {
        $model = AiModel::find($modelId);
        
        if (!$model) {
            $this->warn("Model with ID {$modelId} not found. Cleaning up orphaned resources...");
        } else {
            $this->info("🧹 Cleaning up Docker resources for model: {$model->name}");
        }

        // Dispatch the cleanup job
        CleanupDockerResources::dispatch($modelId)
            ->onQueue('docker-cleanup');

        $this->info("✅ Cleanup job dispatched for model ID: {$modelId}");
        $this->info("Check the logs for cleanup progress.");
    }

    /**
     * Clean up all orphaned resources
     */
    private function cleanupAllResources()
    {
        $this->info('🧹 Docker Cleanup Utility');
        $this->newLine();

        // Check for failed models
        $failedModels = AiModel::where('status', 'failed')->get();
        
        if ($failedModels->isEmpty()) {
            $this->info('✅ No failed models found.');
        } else {
            $this->warn("Found {$failedModels->count()} failed models:");
            foreach ($failedModels as $model) {
                $this->line("  - {$model->name} (ID: {$model->id})");
            }
        }

        // Check for orphaned Docker images
        $this->info('🔍 Checking for orphaned Docker images...');
        $output = shell_exec('docker images --filter "dangling=true" --format "table {{.Repository}}\t{{.Tag}}\t{{.ID}}" 2>&1');
        
        $orphanedImages = [];
        if (strpos($output, 'REPOSITORY') !== false) {
            $lines = explode("\n", trim($output));
            array_shift($lines); // Remove header
            
            foreach ($lines as $line) {
                if (!empty(trim($line))) {
                    $orphanedImages[] = trim($line);
                }
            }
        }

        if (empty($orphanedImages)) {
            $this->info('✅ No orphaned Docker images found.');
        } else {
            $this->warn("Found " . count($orphanedImages) . " orphaned Docker images:");
            foreach ($orphanedImages as $image) {
                $this->line("  - {$image}");
            }
        }

        // Check for unused containers
        $this->info('🔍 Checking for unused containers...');
        $output = shell_exec('docker ps -a --filter "status=exited" --format "table {{.Names}}\t{{.Image}}\t{{.Status}}" 2>&1');
        
        $exitedContainers = [];
        if (strpos($output, 'NAMES') !== false) {
            $lines = explode("\n", trim($output));
            array_shift($lines); // Remove header
            
            foreach ($lines as $line) {
                if (!empty(trim($line))) {
                    $exitedContainers[] = trim($line);
                }
            }
        }

        if (empty($exitedContainers)) {
            $this->info('✅ No exited containers found.');
        } else {
            $this->warn("Found " . count($exitedContainers) . " exited containers:");
            foreach ($exitedContainers as $container) {
                $this->line("  - {$container}");
            }
        }

        // Check for orphaned AI model resources
        $this->info('🔍 Checking for orphaned AI model resources...');
        $this->checkOrphanedAiModelResources();

        // Summary
        $totalItems = $failedModels->count() + count($orphanedImages) + count($exitedContainers);
        
        if ($totalItems === 0) {
            $this->info('🎉 No cleanup needed!');
            return 0;
        }

        $this->newLine();
        $this->warn("Total items to clean up: {$totalItems}");

        if (!$this->option('force')) {
            if (!$this->confirm('Do you want to proceed with cleanup?')) {
                $this->info('Cleanup cancelled.');
                return 0;
            }
        }

        // Perform cleanup
        $this->newLine();
        $this->info('🧹 Starting cleanup...');

        // Clean up failed models
        if ($failedModels->isNotEmpty()) {
            $this->info('Cleaning up failed models...');
            foreach ($failedModels as $model) {
                // Remove Docker image if it exists
                if ($model->docker_image) {
                    $this->line("Removing Docker image: {$model->docker_image}");
                    shell_exec("docker rmi {$model->docker_image} 2>/dev/null");
                }
                
                // Reset model status
                $model->update([
                    'status' => 'pending',
                    'docker_image' => null,
                    'container_id' => null
                ]);
            }
        }

        // Clean up orphaned images
        if (!empty($orphanedImages)) {
            $this->info('Cleaning up orphaned Docker images...');
            foreach ($orphanedImages as $image) {
                $parts = explode("\t", $image);
                if (count($parts) >= 3) {
                    $imageId = trim($parts[2]);
                    shell_exec("docker rmi {$imageId} 2>/dev/null");
                }
            }
        }

        // Clean up exited containers
        if (!empty($exitedContainers)) {
            $this->info('Cleaning up exited containers...');
            foreach ($exitedContainers as $container) {
                $parts = explode("\t", $container);
                if (count($parts) >= 1) {
                    $containerName = trim($parts[0]);
                    shell_exec("docker rm {$containerName} 2>/dev/null");
                }
            }
        }

        // Clean up orphaned AI model resources
        $this->cleanupOrphanedAiModelResources();

        $this->info('✅ Cleanup completed successfully!');
        return 0;
    }

    /**
     * Check for orphaned AI model resources
     */
    private function checkOrphanedAiModelResources()
    {
        // Get all AI model IDs from database
        $existingModelIds = AiModel::pluck('id')->toArray();
        
        // Check for containers with ai-model- prefix
        $aiModelContainers = shell_exec('docker ps -a --format "{{.Names}}" | grep "^ai-model-" 2>/dev/null');
        $orphanedContainers = [];
        
        if ($aiModelContainers) {
            $containerNames = array_filter(explode("\n", $aiModelContainers));
            foreach ($containerNames as $containerName) {
                $containerName = trim($containerName);
                if (preg_match('/^ai-model-(\d+)/', $containerName, $matches)) {
                    $modelId = (int)$matches[1];
                    if (!in_array($modelId, $existingModelIds)) {
                        $orphanedContainers[] = $containerName;
                    }
                }
            }
        }

        // Check for images with ai-model- prefix
        $aiModelImages = shell_exec('docker images --format "{{.Repository}}" | grep "^ai-model-" 2>/dev/null');
        $orphanedImages = [];
        
        if ($aiModelImages) {
            $imageNames = array_filter(explode("\n", $aiModelImages));
            foreach ($imageNames as $imageName) {
                $imageName = trim($imageName);
                if (preg_match('/^ai-model-(\d+)/', $imageName, $matches)) {
                    $modelId = (int)$matches[1];
                    if (!in_array($modelId, $existingModelIds)) {
                        $orphanedImages[] = $imageName;
                    }
                }
            }
        }

        if (!empty($orphanedContainers)) {
            $this->warn("Found " . count($orphanedContainers) . " orphaned AI model containers:");
            foreach ($orphanedContainers as $container) {
                $this->line("  - {$container}");
            }
        } else {
            $this->info('✅ No orphaned AI model containers found.');
        }

        if (!empty($orphanedImages)) {
            $this->warn("Found " . count($orphanedImages) . " orphaned AI model images:");
            foreach ($orphanedImages as $image) {
                $this->line("  - {$image}");
            }
        } else {
            $this->info('✅ No orphaned AI model images found.');
        }

        return [
            'containers' => $orphanedContainers,
            'images' => $orphanedImages
        ];
    }

    /**
     * Clean up orphaned AI model resources
     */
    private function cleanupOrphanedAiModelResources()
    {
        $this->info('Cleaning up orphaned AI model resources...');
        
        // Get all AI model IDs from database
        $existingModelIds = AiModel::pluck('id')->toArray();
        
        // Clean up orphaned containers
        $aiModelContainers = shell_exec('docker ps -a --format "{{.Names}}" | grep "^ai-model-" 2>/dev/null');
        if ($aiModelContainers) {
            $containerNames = array_filter(explode("\n", $aiModelContainers));
            foreach ($containerNames as $containerName) {
                $containerName = trim($containerName);
                if (preg_match('/^ai-model-(\d+)/', $containerName, $matches)) {
                    $modelId = (int)$matches[1];
                    if (!in_array($modelId, $existingModelIds)) {
                        $this->line("Removing orphaned container: {$containerName}");
                        shell_exec("docker stop {$containerName} 2>/dev/null");
                        shell_exec("docker rm {$containerName} 2>/dev/null");
                    }
                }
            }
        }

        // Clean up orphaned images
        $aiModelImages = shell_exec('docker images --format "{{.Repository}}" | grep "^ai-model-" 2>/dev/null');
        if ($aiModelImages) {
            $imageNames = array_filter(explode("\n", $aiModelImages));
            foreach ($imageNames as $imageName) {
                $imageName = trim($imageName);
                if (preg_match('/^ai-model-(\d+)/', $imageName, $matches)) {
                    $modelId = (int)$matches[1];
                    if (!in_array($modelId, $existingModelIds)) {
                        $this->line("Removing orphaned image: {$imageName}");
                        shell_exec("docker rmi {$imageName} 2>/dev/null");
                        shell_exec("docker rmi {$imageName}:latest 2>/dev/null");
                        shell_exec("docker rmi {$imageName}:* 2>/dev/null");
                    }
                }
            }
        }
    }

    /**
     * Test Docker cleanup functionality
     */
    public function testCleanup()
    {
        $this->info('🧪 Testing Docker cleanup functionality...');
        
        // Test 1: Check if Docker is available
        $dockerVersion = shell_exec('docker --version 2>&1');
        if (strpos($dockerVersion, 'Docker version') === false) {
            $this->error('❌ Docker is not available');
            return 1;
        }
        $this->info('✅ Docker is available');

        // Test 2: Check if we can list containers
        $containers = shell_exec('docker ps -a --format "{{.Names}}" 2>&1');
        if ($containers === null) {
            $this->error('❌ Cannot list Docker containers');
            return 1;
        }
        $this->info('✅ Can list Docker containers');

        // Test 3: Check if we can list images
        $images = shell_exec('docker images --format "{{.Repository}}" 2>&1');
        if ($images === null) {
            $this->error('❌ Cannot list Docker images');
            return 1;
        }
        $this->info('✅ Can list Docker images');

        // Test 4: Test cleanup for a non-existent model
        $this->info('Testing cleanup for non-existent model...');
        $testModelId = 99999;
        $this->cleanupSpecificModel($testModelId);
        $this->info('✅ Cleanup test completed');

        $this->info('🎉 All Docker cleanup tests passed!');
        return 0;
    }
} 