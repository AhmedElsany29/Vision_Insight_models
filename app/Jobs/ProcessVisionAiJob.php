<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Job as JobModel;
use App\Models\File;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use App\Models\AiModel;
use ZipArchive;
use Exception;

class ProcessVisionAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour timeout
    public $tries = 3; // Retry 3 times if failed
    public $backoff = [60, 300, 600]; // Wait 1min, 5min, 10min between retries

    protected $userId;
    protected $modelId;
    protected $inputData;
    protected $jobId;

    /**
     * Create a new job instance.
     */
    public function __construct($userId, $modelId, $inputData, $jobId = null)
    {
        $this->userId = $userId;
        $this->modelId = $modelId;
        $this->inputData = $inputData;
        $this->jobId = $jobId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            Log::info("Starting Vision AI processing job", [
                'user_id' => $this->userId,
                'model_id' => $this->modelId,
                'job_id' => $this->jobId
            ]);

            $user = User::find($this->userId);
            $model = AiModel::find($this->modelId);

            if (!$user || !$model) {
                throw new Exception('User or model not found');
            }

            // Check if model is running
            if ($model->status !== 'running') {
                throw new Exception('Model is not running');
            }

            // Get files to process
            $files = $this->getFilesToProcess($user, $this->inputData);

            if ($files->isEmpty()) {
                throw new Exception('No files found for processing');
            }

            // Update job status to processing
            if ($this->jobId) {
                $jobModel = JobModel::find($this->jobId);
                if ($jobModel) {
                    $jobModel->update(['status' => 'processing']);
                }
            }

            // Send files to AI model
            $results = $this->sendImageUrlsToModel($model, $files);

            if (!$results || !isset($results['predictions'])) {
                throw new Exception('AI model processing failed');
            }

            // Process results
            $groupedResults = $this->processResults($results['predictions'], $files, $user);
            
            Log::info("Processing results", [
                'total_predictions' => count($results['predictions'] ?? []),
                'predictions' => $results['predictions'],
                'valid_predictions' => count($groupedResults),
                'grouped_labels' => array_keys($groupedResults)
            ]);

            // Increment AI operations by total files processed (before filtering), only if job is successful
            $user->incrementAiOperationsByProcessedImages($files->count());

            // Only process storage if there are valid results
            $totalStorage = 0;
            $createdFiles = [];
            if (!empty($groupedResults)) {
                // Create temp folder and duplicate files only if there are results
                $tempFolder = $this->createTempFolder($user);
                $createdFiles = $this->duplicateFilesToTemp($groupedResults, $files, $user, $tempFolder);

                // Calculate total storage for files created in this job
                $totalStorage = $this->calculateTotalStorageForFiles($createdFiles);

                // Increment user's storage usage by valid files only
                if ($totalStorage > 0) {
                    $user->incrementFileUpload($totalStorage);
                }
            }

            // Create or update job record
            $jobData = [
                'input' => $this->inputData,
                'model_id' => $model->id,
                'output' => $groupedResults,
                'status' => 'completed',
                'total_storage' => $totalStorage,
                'user_id' => $user->id,
            ];

            if ($this->jobId) {
                $jobModel->update($jobData);
            } else {
                $jobModel = JobModel::create($jobData);
                $this->jobId = $jobModel->id;
            }

            if (!empty($groupedResults)) {
                $this->updateUsageStatistics($user, $groupedResults);
            }

        } catch (Exception $e) {
            Log::error("Vision AI processing failed", [
                'user_id' => $this->userId,
                'model_id' => $this->modelId,
                'job_id' => $this->jobId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Update job status to failed with detailed error
            if ($this->jobId) {
                $jobModel = JobModel::find($this->jobId);
                if ($jobModel) {
                    $jobModel->update([
                        'status' => 'failed',
                        'output' => [
                            'error' => $e->getMessage(),
                            'error_type' => get_class($e),
                            'failed_at' => now()->toISOString(),
                            'retry_count' => $jobModel->retry_count,
                            'max_retries_reached' => $jobModel->retry_count >= 3
                        ]
                    ]);
                }
            }

            throw $e;
        }
    }

    /**
     * Get files to process based on input data
     */
    private function getFilesToProcess($user, $inputData)
    {
        $folderIds = $inputData['folder_ids'] ?? [];
        $fileIds = $inputData['file_ids'] ?? [];
        $filterTags = $inputData['tags'] ?? [];

        $query = File::where('user_id', $user->id);

        if (!empty($folderIds)) {
            $allFolderIds = $this->getAllFolderAndSubfolderIds($folderIds, $user->id);
            $query->whereIn('folder_id', $allFolderIds);
        }

        if (!empty($fileIds)) {
            $query->whereIn('id', $fileIds);
        }

        if (!empty($filterTags)) {
            $query->whereHas('tags', function ($q) use ($filterTags) {
                $q->whereIn('name', $filterTags);
            });
        }

        return $query->get();
    }

    /**
     * Prepare multipart files and multiplier for HTTP request
     */
    private function prepareMultipartFiles($files, $multiplier = null): array
    {
        $multipart = [];
        foreach ($files as $file) {
            $path = storage_path('app/public/' . $file->location);
            if (file_exists($path)) {
                $multipart[] = [
                    'name'     => 'files',
                    'contents' => fopen($path, 'r'),
                    'filename' => basename($path),
                ];
            }
        }
        if ($multiplier !== null) {
            $multipart[] = [
                'name'     => 'multiplier',
                'contents' => $multiplier,
            ];
        }
        return $multipart;
    }

    /**
     * Send files to AI model
     */
    private function sendFilesToModel($model, $files)
    {
        // Log files as readable JSON (id, name, location)
        $filesArray = $files->map(function($file) {
            return [
                'id' => $file->id ?? null,
                'name' => $file->name ?? null,
                'location' => $file->location ?? null,
            ];
        })->toArray();
        
        try {
            $multiplier = $this->inputData['multiplier'] ?? null;
            $multipart = $this->prepareMultipartFiles($files, $multiplier);
            foreach ($multipart as $part) {
                if ($part['name'] === 'files') {
                    $request = $request->attach('files', $part['contents'], $part['filename']);
                } else {
                    // For fields like multiplier, use as form param
                    $request = $request->asMultipart()->withOptions(['multipart' => [$part]]);
                }
            }
            if (empty($multipart)) {
                throw new Exception('No files found to process');
            }
            $request = \Illuminate\Support\Facades\Http::timeout(300);
            $response = $request->post("http://localhost:{$model->port}/predict");
            if ($response->successful()) {
                return $response->json();
            }
            $errorBody = $response->body();
            throw new Exception("Model container request failed (HTTP {$response->status()}): {$errorBody}");
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Send image URLs to AI model
     */
    private function sendImageUrlsToModel($model, $files)
    {
        try {
            // Build array of URLs
            $imageUrls = $files->map(function($file) {
                return asset('storage/' . $file->location);
            })->toArray();

            // Prepare payload
            $payload = [
                'image_urls' => $imageUrls,
                // Add other params if needed, e.g. 'multiplier' => $this->inputData['multiplier'] ?? null,
            ];

            // Send POST request
            $response = \Illuminate\Support\Facades\Http::timeout(300)
                ->post("http://localhost:{$model->port}/predict", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $errorBody = $response->body();
            throw new Exception("Model container request failed (HTTP {$response->status()}): {$errorBody}");
        } catch (\Exception $e) {
            \Log::error('Error in sendImageUrlsToModel: ' . $e->getMessage(), [
                'model_id' => $model->id ?? null,
                'user_id' => $model->user_id ?? null,
                'exception' => $e
            ]);
            throw $e;
        }
    }

    /**
     * Process AI model results
     */
    private function processResults($predictions, $files, $user)
    {
        $grouped = [];
        $unknownCount = 0;
        $errorCount = 0;
        $validCount = 0;

        foreach ($predictions as $index => $prediction) {
            if (!isset($prediction['predicted_label'])) {
                Log::warning("Prediction missing label", ['index' => $index, 'prediction' => $prediction]);
                continue;
            }

            $label = $prediction['predicted_label'];

            if (in_array($label, ['Unknown','unknown', 'Error'], true)) {
                if ($label === 'Unknown' || $label === 'unknown') {
                    $unknownCount++;
                } else {
                    $errorCount++;
                }
                Log::info("Filtering out prediction", ['label' => $label, 'index' => $index, 'file' => $files[$index]->name ?? 'Unknown file']);
                continue;
            }

            $file = $files[$index] ?? null;

            if ($file) {
                // Store the public URL instead of the local path
                $grouped[$label][] = asset('storage/' . $file->location);
                $validCount++;
                Log::info("Valid prediction", ['label' => $label, 'file' => $file->name]);
            }
        }

        Log::info("Prediction summary", [
            'total_predictions' => count($predictions),
            'unknown_count' => $unknownCount,
            'error_count' => $errorCount,
            'valid_count' => $validCount,
            'valid_labels' => array_keys($grouped)
        ]);

        return $grouped;
    }

    /**
     * Create temp folder for user
     */
    private function createTempFolder($user)
    {
        $tempFolder = $user->tempFolder();
        
        if (!$tempFolder) {
            $tempFolder = Folder::create([
                'name' => 'temp_' . $user->id,
                'user_id' => $user->id,
                'parent_id' => null,
            ]);
        }

        return $tempFolder;
    }

    /**
     * Duplicate files to temp folder
     */
    private function duplicateFilesToTemp($groupedResults, $files, $user, $tempFolder)
    {
        $createdFiles = [];
        
        foreach ($groupedResults as $label => $paths) {
            foreach ($paths as $fullPath) {
                $filename = basename($fullPath);
                $file = $files->firstWhere('location', $filename);

                if ($file) {
                    // Check if already duplicated
                    $alreadyExists = File::where('location', $file->location)
                        ->where('folder_id', $tempFolder->id)
                        ->where('user_id', $user->id)
                        ->exists();

                    if (!$alreadyExists) {
                        $copy = $file->replicate();
                        $copy->folder_id = $tempFolder->id;
                        $copy->user_id = $user->id; // If you want the temp file to belong to the user
                        $copy->created_at = now();
                        $copy->updated_at = now();
                        // DO NOT change $copy->location!
                        $copy->save();

                        // Copy the physical file if needed
                        $originalPath = storage_path('app/public/' . $file->location);
                        $newPath = storage_path('app/public/' . $copy->location);
                        if (file_exists($originalPath) && !file_exists($newPath)) {
                            $newDir = dirname($newPath);
                            if (!is_dir($newDir)) {
                                mkdir($newDir, 0755, true);
                            }
                            copy($originalPath, $newPath);
                        }

                        // Track created file for storage calculation
                        $createdFiles[] = $copy;

                        // Copy tags
                        $originalTags = $file->tags()->get();
                        $copy->tags()->syncWithoutDetaching(
                            $originalTags->pluck('id')->mapWithKeys(function ($tagId) use ($user) {
                                return [$tagId => ['user_id' => $user->id]];
                            })->toArray()
                        );
                    }
                }
            }
        }
        
        return $createdFiles;
    }

    /**
     * Calculate total storage used for files created in this job
     */
    private function calculateTotalStorage($user, $tempFolder)
    {
        // Only count files that were created in this job (within the last few seconds)
        $jobStartTime = now()->subSeconds(30); // Allow some buffer for job execution time
        
        return File::where('user_id', $user->id)
            ->where('folder_id', $tempFolder->id)
            ->where('created_at', '>=', $jobStartTime)
            ->sum('size_in_bytes');
    }

    /**
     * Calculate total storage for specific files
     */
    private function calculateTotalStorageForFiles($files)
    {
        return collect($files)->sum('size_in_bytes');
    }

    /**
     * Update usage statistics
     */
    private function updateUsageStatistics($user, $groupedResults)
    {

        // Create tags and attach to files
        foreach ($groupedResults as $label => $filePaths) {
            $tag = Tag::firstOrCreate(['name' => $label]);

            foreach ($filePaths as $fullPath) {
                $filename = basename($fullPath);
                $file = File::where('name', $filename)
                    ->where('user_id', $user->id)
                    ->first();

                if ($file) {
                    $file->tags()->syncWithoutDetaching([
                        $tag->id => ['user_id' => $user->id]
                    ]);
                }
            }
        }
    }

    /**
     * Get all folder and subfolder IDs recursively
     */
    private function getAllFolderAndSubfolderIds(array $folderIds, int $userId): array
    {
        $allIds = collect($folderIds);
        $queue = Folder::whereIn('id', $folderIds)->where('user_id', $userId)->get();

        foreach ($queue as $folder) {
            $children = $this->getChildrenRecursive($folder);
            $allIds = $allIds->merge($children->pluck('id'));
        }

        return $allIds->unique()->values()->all();
    }

    /**
     * Get children folders recursively
     */
    private function getChildrenRecursive($folder)
    {
        $collected = collect();
        
        foreach ($folder->children as $child) {
            $collected->push($child);
            $collected = $collected->merge($this->getChildrenRecursive($child));
        }

        return $collected;
    }

    /**
     * Handle job failure
     */
    public function failed(Exception $exception)
    {
        Log::error("Vision AI job failed permanently", [
            'user_id' => $this->userId,
            'model_id' => $this->modelId,
            'job_id' => $this->jobId,
            'error' => $exception->getMessage()
        ]);

        // Update job status to failed
        if ($this->jobId) {
            $jobModel = JobModel::find($this->jobId);
            if ($jobModel) {
                $jobModel->update([
                    'status' => 'failed',
                    'output' => ['error' => $exception->getMessage()]
                ]);
            }
        }
    }
} 