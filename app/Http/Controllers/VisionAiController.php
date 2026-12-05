<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Models\File;
use App\Models\Folder;
use Illuminate\Support\Facades\Auth;
use App\Models\AiModel;
use App\Models\Job;
use App\Models\Tag;
use App\Models\Subscription;
use App\Models\MonthlyUsage;
use Illuminate\Support\Facades\Date;
use ZipArchive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Jobs\ProcessVisionAiJob;
use Exception;

class VisionAiController extends Controller
{
    function __construct()
    {
        $this->middleware('jwt.auth');
        $this->middleware('role:user');
        $this->middleware('subscription.limits:ai_operations')->only(['filter']);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message'=>'Please log in to access Vision AI.'],401);
        }

        // Get user's subscription
        $subscription = $user->subscription;
        if (!$subscription) {
            return response()->json(['error' => 'No active subscription found'], 403);
        }

        // Get only running models that user has access to
        $aiModels = AiModel::where('status', 'running')
                          ->whereHas('subscriptions', function($query) use ($subscription) {
                              $query->where('subscription_id', $subscription->id);
                          })
                          ->get();

        return response()->json(['models'=>$aiModels],200);
    }

    public function filter(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated. Please log in.'], 401);
        }

        $folderIds = $request->input('folder_ids', []);
        $modelId = $request->input('model_id');
        $filterTags = $request->input('tags', []);

        if (!$modelId) {
            return response()->json(['error' => 'Please select a model.'], 422);
        }

        // Get model and verify it's running and accessible
        $model = $this->getModelWithAccess($modelId, $user);
        if (!$model) {
            return response()->json(['error' => 'Selected model is not available or not running.'], 404);
        }

        $lastHealthError = null;
        if (!$this->checkContainerHealth($model, $lastHealthError)) {
            $containerLogs = $this->getContainerLogs($model->id);
            return response()->json([
                'error' => 'Model container is not responding. Please try again later.',
                'details' => $lastHealthError,
                'container_logs' => $containerLogs
            ], 503);
        }

        $allFolderIds = !empty($folderIds)
            ? $this->getAllFolderAndSubfolderIds($folderIds, $user->id)
            : [];

        // return response()->json(["allFolderIds" => $allFolderIds]);


        $files = File::where('user_id', $user->id)
            ->when(!empty($allFolderIds), fn($q) => $q->whereIn('folder_id', $allFolderIds))
            ->when(!empty($filterTags), function ($query) use ($filterTags) {
                $query->whereHas('tags', fn($q) => $q->whereIn('name', $filterTags));
            })
            ->get();

        if ($files->isEmpty()) {
            return response()->json(['error' => 'No files found for prediction.'], 404);
        }

        try {
            // Create initial job record with 'queued' status
            $job = Job::create([
                'input' => [
                    'file_ids' => $request->input('file_ids', []),
                    'folder_ids' => $request->input('folder_ids', []),
                    'tags' => $request->input('tags', []),
                ],
                'model_id' => $model->id,
                'output' => [],
                'status' => 'queued',
                'total_storage' => 0,
                'user_id' => $user->id,
            ]);

            // Dispatch the job to the queue
            ProcessVisionAiJob::dispatch($user->id, $model->id, $job->input, $job->id);

            return response()->json([
                'message' => 'AI processing job has been queued successfully',
                'job_id' => $job->id,
                'status' => 'queued',
                'estimated_time' => 'Processing will start shortly. You can check the status using the job ID.',
                'files_count' => $files->count()
            ]);

        } catch (Exception $e) {
            Log::error('Failed to queue AI processing job: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to queue processing job. Please try again.'], 500);
        }
    }


    public function handlePredictionAction(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated. Please log in.'], 401);
        }

        $action = $request->input('action');
        $jobId = $request->input('job_id');

        if (!$action || !$jobId) {
            return response()->json(['error' => 'Missing required parameters.'], 422);
        }

        $job = Job::find($jobId);
        if (!$job) {
            return response()->json(['error' => 'Job not found.'], 404);
        }

        if ($action === 'downloadZIP') {
            return $this->downloadZipResults($request, $jobId);
        }

        if ($action === 'downloadCSV') {
            return $this->downloadCsvResults($request, $jobId);
        }

        if ($action === 'save') {
            return $this->handleSave($request, $job);
        }

        return response()->json(['error' => 'Invalid action specified.'], 400);
    }

    /**
     * Handle save action for job results
     */
    private function handleSave(Request $request, Job $job)
    {
        $user = $request->user();
        
        $result = $this->validateJobAndGetFiles($job->id, $user);
        if (!$result['success']) {
            return response()->json(['error' => $result['error']], $result['status']);
        }
        
        $files = $result['files'];
        $model = AiModel::find($job->model_id);

        $parentId = null;
        $path = $request->input('path');
        $folderName = $request->input('folder_name');

        if ($path) {
            $parentFolder = Folder::getByPath($path);
            if (!$parentFolder || $parentFolder->user_id !== $user->id) {
                return response()->json(['error' => 'Path not found or unauthorized.'], 404);
            }
            $parentId = $parentFolder->id;
        }

        DB::beginTransaction();

        try {
            // Create the main results folder
            $superFolder = Folder::create([
                'name' => $folderName ?: ($model->name . '_filtration_' . now()->format('Ymd_His')),
                'user_id' => $user->id,
                'parent_id' => $parentId,
            ]);

            $filesSaved = 0;
            $labelFolders = [];

            foreach ($files as $fileData) {
                $label = $fileData['label'];
                
                // Create label subfolder if not exists
                if (!isset($labelFolders[$label])) {
                    $labelFolders[$label] = Folder::create([
                        'name' => $label,
                        'user_id' => $user->id,
                        'parent_id' => $superFolder->id,
                    ]);
                }
                
                $labelFolder = $labelFolders[$label];
                $originalFile = $fileData['file'];

                // Duplicate the file to the new label folder
                $duplicatedFile = $originalFile->replicate();
                $duplicatedFile->folder_id = $labelFolder->id;
                $duplicatedFile->created_at = now();
                $duplicatedFile->updated_at = now();
                $duplicatedFile->save();

                // Copy the physical file if it doesn't already exist
                $originalPath = storage_path('app/public/' . $originalFile->location);
                $newPath = storage_path('app/public/' . $duplicatedFile->location);
                
                if (file_exists($originalPath) && !file_exists($newPath)) {
                    // Create directory if it doesn't exist
                    $newDir = dirname($newPath);
                    if (!is_dir($newDir)) {
                        mkdir($newDir, 0755, true);
                    }
                    
                    // Copy the file
                    copy($originalPath, $newPath);
                }

                // Increment usage for the duplicated file
                $user->incrementFileUpload($originalFile->size_in_bytes);
                $filesSaved++;
            }

            DB::commit();

            return response()->json([
                'message' => 'Files saved successfully.',
                'folder_id' => $superFolder->id,
                'folder_name' => $superFolder->name,
                'folder_path' => $path ?? null,
                'files_saved' => $filesSaved,
                'total_files' => count($files)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to save prediction results', [
                'user_id' => $user->id,
                'job_id' => $job->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Failed to save files.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }


    private function prepareMultipartFiles($files): array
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

        return $multipart;
    }

    /**
     * Get model with access control
     */
    private function getModelWithAccess($modelId, $user)
    {
        $subscription = $user->subscription;
        if (!$subscription) {
            return null;
        }

        return AiModel::where('id', $modelId)
                     ->where('status', 'running')
                     ->whereHas('subscriptions', function($query) use ($subscription) {
                         $query->where('subscription_id', $subscription->id);
                     })
                     ->first();
    }

    /**
     * Check container health status
     */
    private function checkContainerHealth($model, &$lastError = null)
    {
        if (!$model->container_id) {
            $lastError = 'No container_id set for model.';
            return false;
        }

        // Check if container is running
        $status = shell_exec("docker inspect --format='{{.State.Status}}' {$model->container_id} 2>/dev/null");
        if (trim($status) !== 'running') {
            $lastError = "Container status is not running: " . trim($status);
            return false;
        }

        // Try /health endpoint first, then /predict
        $port = $model->port;
        $endpoints = [
            "/health",
            "/predict"
        ];
        foreach ($endpoints as $endpoint) {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(360)->get("http://localhost:{$port}{$endpoint}");
                // If we get any HTTP response, the container is alive
                if ($response->successful() || $response->status() > 0) {
                    return true;
                }
            } catch (\Exception $e) {
                $lastError = "HTTP connection to {$endpoint} failed: " . $e->getMessage();
                continue;
            }
        }
        if (!$lastError) {
            $lastError = "No HTTP response from /health or /predict on port {$port}";
        }
        return false;
    }

    private function sendFilesToDockerContainer($model, array $multipart)
    {
        $containerName = 'ai-model-' . $model->id;
        $port = $model->port;
        
        try {
            // Build HTTP request with multiple files
            $httpRequest = Http::timeout(60);
            
            // Add each file to the request
            foreach ($multipart as $fileData) {
                $httpRequest = $httpRequest->attach(
                    'files',
                    $fileData['contents'],
                    $fileData['filename']
                );
            }
            
            // Make the request to the container using localhost (Laravel is on host)
            $response = $httpRequest->post("http://localhost:{$port}/predict");
            
            if ($response->successful()) {
                return $response->json();
            } else {
                Log::error("HTTP request to model {$model->id} failed: " . $response->body());
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Exception sending files to model {$model->id}: " . $e->getMessage());
            return null;
        }
    }



    private function formatGroupedResults(array $predictions, \Illuminate\Support\Collection $files): array
    {
        $grouped = [];

        foreach ($predictions as $index => $prediction) {
            if (!isset($prediction['predicted_label'])) {
                continue;
            }

            $label = $prediction['predicted_label'];

            if (in_array($label, ['Unknown','unknown', 'Error'], true)) {
                continue;
            }

            $file = $files[$index] ?? null;

            if ($file) {
                // Store the URL instead of absolute file path for better compatibility
                $url = asset('storage/' . $file->location);
                $grouped[$label][] = $url;
            }
        }

        return $grouped;
    }
  
    //Download Filtered Results as ZIP
    private function downloadZipResults(Request $request, int $jobId)
    {
        $user = $request->user();
        
        // Use base function for validation and file retrieval
        $result = $this->validateJobAndGetFiles($jobId, $user);
        if (!$result['success']) {
            return response()->json(['error' => $result['error']], $result['status']);
        }
        
        $job = $result['job'];
        $files = $result['files'];

        $modelName = $job->aiModel ? str_replace([' ', '/', '\\'], '_', $job->aiModel->name) : 'Unknown_Model';
        $dateTime = $job->created_at ? $job->created_at->format('Y-m-d_H-i-s') : now()->format('Y-m-d_H-i-s');
        $zipFileName = "AI_Results_{$modelName}_Job{$job->id}_{$dateTime}.zip";
        $zipDir = storage_path("app/temp");
        $zipFilePath = $zipDir . "/{$zipFileName}";

        // Ensure temp directory exists and is writable
        if (!file_exists($zipDir)) {
            if (!mkdir($zipDir, 0777, true) && !is_dir($zipDir)) {
                \Log::error("downloadZipResults: Failed to create temp directory", ['dir' => $zipDir]);
                return response()->json(['error' => 'Failed to create temp directory.'], 500);
            }
        }
        if (!is_writable($zipDir)) {
            \Log::error("downloadZipResults: Temp directory not writable", ['dir' => $zipDir]);
            return response()->json(['error' => 'Temp directory is not writable.'], 500);
        }

        $zip = new \ZipArchive;
        $filesAdded = 0;
        
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($files as $fileData) {
                $zip->addFile($fileData['path'], $fileData['label'] . '/' . basename($fileData['path']));
                $filesAdded++;
            }
            $zip->close();
        } else {
            \Log::error("downloadZipResults: Failed to create zip file", ['zipFilePath' => $zipFilePath]);
            return response()->json(['error' => 'Failed to create zip file.'], 500);
        }

        \Log::info("downloadZipResults: Processing complete", [
            'filesAdded' => $filesAdded,
            'zipFilePath' => $zipFilePath
        ]);

        // Check if the file exists and is not empty
        if (!file_exists($zipFilePath) || filesize($zipFilePath) === 0) {
            \Log::error("downloadZipResults: ZIP file not created or is empty", ['zipFilePath' => $zipFilePath]);
            return response()->json(['error' => 'ZIP file could not be created or is empty.'], 500);
        }

        return response()->download($zipFilePath, $zipFileName, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => "attachment; filename=\"$zipFileName\"",
        ])->deleteFileAfterSend(true);
    }

    //Download Filtered Results as csv
    private function downloadCsvResults(Request $request, int $jobId)
    {
        $user = $request->user();
        
        // Use base function for validation and file retrieval
        $result = $this->validateJobAndGetFiles($jobId, $user);
        if (!$result['success']) {
            return response()->json(['error' => $result['error']], $result['status']);
        }
        
        $job = $result['job'];
        $files = $result['files'];

        $modelName = $job->aiModel ? str_replace([' ', '/', '\\'], '_', $job->aiModel->name) : 'Unknown_Model';
        $dateTime = $job->created_at ? $job->created_at->format('Y-m-d_H-i-s') : now()->format('Y-m-d_H-i-s');
        $csvFileName = "AI_Results_{$modelName}_Job{$job->id}_{$dateTime}.csv";
        $csvDir = storage_path("app/temp");
        $csvFilePath = $csvDir . "/{$csvFileName}";

        // Ensure temp directory exists and is writable
        if (!file_exists($csvDir)) {
            if (!mkdir($csvDir, 0777, true) && !is_dir($csvDir)) {
                \Log::error("downloadCsvResults: Failed to create temp directory", ['dir' => $csvDir]);
                return response()->json(['error' => 'Failed to create temp directory.'], 500);
            }
        }
        if (!is_writable($csvDir)) {
            \Log::error("downloadCsvResults: Temp directory not writable", ['dir' => $csvDir]);
            return response()->json(['error' => 'Temp directory is not writable.'], 500);
        }

        $handle = fopen($csvFilePath, 'w');
        if (!$handle) {
            \Log::error("downloadCsvResults: Failed to open CSV file for writing", ['csvFilePath' => $csvFilePath]);
            return response()->json(['error' => 'Failed to create CSV file.'], 500);
        }
        fputcsv($handle, ['Label', 'File Path', 'File Type','Model Name']);

        $filesAdded = 0;
        
        foreach ($files as $fileData) {
            $fileName = $fileData['file']->name;
            $fileSize = $fileData['file']->size_in_bytes;
            $fileType = mime_content_type($fileData['path']);
            $publicUrl = $fileData['url'];

            $csvData = [
                $fileData['label'],
                $publicUrl,
                $fileType,
                $job->aiModel ? $job->aiModel->name : 'Unknown Model',
            ];
            fputcsv($handle, $csvData);
            $filesAdded++;
        }
        fclose($handle);

        \Log::info("downloadCsvResults: Processing complete", [
            'filesAdded' => $filesAdded,
            'csvFilePath' => $csvFilePath
        ]);

        // Check if the file exists and is not empty
        if (!file_exists($csvFilePath) || filesize($csvFilePath) === 0) {
            \Log::error("downloadCsvResults: CSV file not created or is empty", ['csvFilePath' => $csvFilePath]);
            return response()->json(['error' => 'CSV file could not be created or is empty.'], 500);
        }

        return response()->download($csvFilePath, $csvFileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$csvFileName\"",
        ])->deleteFileAfterSend(true);
    }

    /**
     * Get usage statistics
     */
    public function getUsage(Request $request)
    {
        try {
            $user = Auth::user();
            $subscription = $user->subscription;
            
            if (!$subscription) {
                return response()->json([
                    'error' => 'No active subscription'
                ], 403);
            }

            // Get current month usage using proper method
            $monthlyUsage = $user->getCurrentMonthUsage();

            $usage = [
                'current_month' => now()->format('Y-m'),
                'ai_operations' => [
                    'used' => $monthlyUsage->ai_operations,
                    'limit' => $subscription->isMonthlyAiOperationsUnlimited() ? 'unlimited' : $subscription->operation_limit,
                    'remaining' => $subscription->isMonthlyAiOperationsUnlimited() ? 'unlimited' : max(0, $subscription->operation_limit - $monthlyUsage->ai_operations)
                ],
                'files_uploaded' => [
                    'used' => $monthlyUsage->files_uploaded,
                    'display' => $monthlyUsage->files_uploaded . ' files'
                ],
                'storage' => [
                    'used' => $user->used_storage,
                    'limit' => $subscription->isStorageUnlimited() ? 'unlimited' : $subscription->storage_limit,
                    'used_display' => $user->getStorageUsedDisplay(),
                    'limit_display' => $subscription->getStorageLimitDisplay(),
                    'remaining' => $subscription->isStorageUnlimited() ? 'unlimited' : $user->remaining_storage
                ],
                'models_used' => [
                    'used' => $monthlyUsage->models_used,
                    'limit' => $subscription->ai_models_limit ?? 5
                ],
                'subscription' => [
                    'name' => $subscription->name,
                    'type' => $subscription->is_free ? 'free' : 'paid',
                    'features' => $subscription->features ?? [],
                    'ai_operations_display' => $subscription->getMonthlyAiOperationsDisplay(),
                    'storage_display' => $subscription->getStorageLimitDisplay(),
                    'available_models' => $subscription->getAvailableModelsDisplay()
                ]
            ];

            return response()->json([
                'success' => true,
                'usage' => $usage
            ]);

        } catch (Exception $e) {
            Log::error('Error fetching usage: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to fetch usage'
            ], 500);
        }
    }

    public function getAllTags(Request $request)
    {
        $user = $request->user();

        $tags = Tag::whereHas('files', function ($query) use ($user) {
            $query->where('file_tag.user_id', $user->id); 
        })->get(['id', 'name'])
        ->map(function($tag) use ($user) {
            $tag->files_count = $tag->files()->where('file_tag.user_id', $user->id)->count();
            return $tag;
        });

        return response()->json([
            'tags' => $tags
        ]);
    }

    /**
     * Get container logs for debugging
     */
    private function getContainerLogs($modelId)
    {
        $model = AiModel::find($modelId);
        if (!$model || !$model->container_id) {
            return "Container not found or no container ID";
        }

        return shell_exec("docker logs --tail 50 {$model->container_id} 2>&1");
    }

    private function getAllFolderAndSubfolderIds(array $folderIds, int $userId): array
    {
        $allIds = collect($folderIds);

        foreach ($folderIds as $folderId) {
            $children = Folder::where('parent_id', $folderId)
                ->where('user_id', $userId)
                ->pluck('id')
                ->all();
            if (!empty($children)) {
                $descendants = $this->getAllFolderAndSubfolderIds($children, $userId);
                $allIds = $allIds->merge($descendants);
            }
        }

        return $allIds->unique()->values()->all();
    }

    private function getDescendantFolderIds($parentId, $userId)
    {
        $children = Folder::where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->pluck('id');

        $all = collect($children);

        foreach ($children as $childId) {
            $all = $all->merge($this->getDescendantFolderIds($childId, $userId));
        }

        return $all;
    }

    /**
     * Get job information including storage details
     */
    public function getJob(Request $request)
    {
        $user = $request->user();
        $jobId = $request->input('job_id');

        if (!$jobId) {
            return response()->json(['error' => 'Job ID is required'], 422);
        }

        $job = Job::where('id', $jobId)
            ->where('user_id', $user->id)
            ->with(['aiModel'])
            ->first();

        if (!$job) {
            return response()->json(['error' => 'Job not found'], 404);
        }

        return response()->json([
            'job' => [
                'id' => $job->id,
                'status' => $job->status,
                'total_storage' => $job->total_storage,
                'total_storage_mb' => round($job->total_storage / (1024 * 1024), 1),
                'created_at' => $job->created_at,
                'model' => $job->aiModel ? [
                    'id' => $job->aiModel->id,
                    'name' => $job->aiModel->name
                ] : null,
                'input' => $job->input,
                'output' => $job->output,
                'retry_count' => $job->retry_count,
                'remaining_retries' => $job->getRemainingRetries(),
                'last_retry_at' => $job->last_retry_at,
                'can_retry' => $job->canRetry(),
                'share_id' => $job->share_id
            ]
        ]);
    }

    /**
     * Get all jobs for the current user
     */
    public function getJobs(Request $request)
    {
        $user = $request->user();
        
        $jobs = Job::where('user_id', $user->id)
            ->with(['aiModel'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($job) {
                try {
                    return [
                        'id' => $job->id,
                        'status' => $job->status,
                        'total_storage' => $job->total_storage,
                        'total_storage_mb' => round($job->total_storage / (1024 * 1024), 1),
                        'created_at' => $job->created_at,
                        'model' => $job->aiModel ? [
                            'id' => $job->aiModel->id,
                            'name' => $job->aiModel->name
                        ] : null,
                        'processed_files' => $this->countProcessedFiles($job),
                        'labels_found' => $this->countLabels($job),
                        'retry_count' => $job->retry_count,
                        'remaining_retries' => $job->getRemainingRetries(),
                        'can_retry' => $job->canRetry()
                    ];
                } catch (\Exception $e) {
                    // Log the error and return safe defaults
                    Log::error('Error processing job data', [
                        'job_id' => $job->id,
                        'error' => $e->getMessage(),
                        'output_type' => gettype($job->output),
                        'output' => $job->output
                    ]);
                    
                    return [
                        'id' => $job->id,
                        'status' => $job->status,
                        'total_storage' => $job->total_storage ?? 0,
                        'total_storage_mb' => 0,
                        'created_at' => $job->created_at,
                        'model' => $job->aiModel ? [
                            'id' => $job->aiModel->id,
                            'name' => $job->aiModel->name
                        ] : null,
                        'processed_files' => 0,
                        'labels_found' => 0,
                        'retry_count' => $job->retry_count ?? 0,
                        'remaining_retries' => $job->getRemainingRetries(),
                        'can_retry' => $job->canRetry()
                    ];
                }
            });

        return response()->json([
            'jobs' => $jobs
        ]);
    }

    /**
     * Get job status and progress
     */
    public function getJobStatus(Request $request)
    {
        $user = $request->user();
        $jobId = $request->input('job_id');

        if (!$jobId) {
            return response()->json(['error' => 'Job ID is required'], 422);
        }

        $job = Job::where('id', $jobId)
            ->where('user_id', $user->id)
            ->with(['aiModel'])
            ->first();

        if (!$job) {
            return response()->json(['error' => 'Job not found'], 404);
        }

        $response = [
            'id' => $job->id,
            'status' => $job->status,
            'created_at' => $job->created_at,
            'updated_at' => $job->updated_at,
            'model' => $job->aiModel ? [
                'id' => $job->aiModel->id,
                'name' => $job->aiModel->name
            ] : null,
            'total_storage' => $job->total_storage,
            'total_storage_mb' => round($job->total_storage / (1024 * 1024), 1),
            'retry_count' => $job->retry_count,
            'remaining_retries' => $job->getRemainingRetries(),
            'last_retry_at' => $job->last_retry_at,
        ];

        // Add additional info based on status
        switch ($job->status) {
            case 'queued':
                $response['message'] = 'Job is waiting in queue to be processed';
                $response['estimated_start'] = 'Within the next few minutes';
                break;
                
            case 'processing':
                $response['message'] = 'Job is currently being processed by AI model';
                $response['estimated_completion'] = 'Processing time depends on file count and model complexity';
                break;
                
            case 'completed':
                $response['message'] = 'Job completed successfully';
                try {
                    $response['processed_files'] = $this->countProcessedFiles($job);
                    $response['labels_found'] = $this->countLabels($job);
                    $response['results'] = $job->output;
                } catch (\Exception $e) {
                    Log::error('Error counting job results', [
                        'job_id' => $job->id,
                        'error' => $e->getMessage()
                    ]);
                    $response['processed_files'] = 0;
                    $response['labels_found'] = 0;
                    $response['results'] = [];
                }
                break;
                
            case 'failed':
                $response['message'] = 'Job failed during processing';
                if (is_array($job->output) && isset($job->output['error'])) {
                    $response['error'] = $job->output['error'];
                } elseif (is_string($job->output)) {
                    $response['error'] = $job->output;
                } else {
                    $response['error'] = 'Unknown error occurred';
                }
                break;
        }

        return response()->json($response);
    }

    /**
     * Count processed files in job
     */
    private function countProcessedFiles($job)
    {
        // Handle different output formats
        if (!$job->output) {
            return 0;
        }

        // If output is a string (error message), return 0
        if (is_string($job->output)) {
            return 0;
        }

        // If output is an array with error key, return 0
        if (is_array($job->output) && isset($job->output['error'])) {
            return 0;
        }

        // If output is not an array, return 0
        if (!is_array($job->output)) {
            return 0;
        }

        $count = 0;
        foreach ($job->output as $label => $filePaths) {
            if (is_array($filePaths)) {
                $count += count($filePaths);
            }
        }

        return $count;
    }

    /**
     * Count unique labels found
     */
    private function countLabels($job)
    {
        // Handle different output formats
        if (!$job->output) {
            return 0;
        }

        // If output is a string (error message), return 0
        if (is_string($job->output)) {
            return 0;
        }

        // If output is an array with error key, return 0
        if (is_array($job->output) && isset($job->output['error'])) {
            return 0;
        }

        // If output is not an array, return 0
        if (!is_array($job->output)) {
            return 0;
        }

        return count(array_keys($job->output));
    }

    /**
     * Retry a failed job
     */
    public function retryJob(Request $request)
    {
        $user = $request->user();
        $jobId = $request->input('job_id');

        if (!$jobId) {
            return response()->json(['error' => 'Job ID is required'], 422);
        }

        $job = Job::where('id', $jobId)
            ->where('user_id', $user->id)
            ->first();

        if (!$job) {
            return response()->json(['error' => 'Job not found'], 404);
        }

        if (!$job->canRetry()) {
            $remainingRetries = $job->getRemainingRetries();
            if ($remainingRetries === 0) {
                return response()->json([
                    'error' => 'Job has exceeded maximum retry attempts (3)',
                    'retry_count' => $job->retry_count,
                    'max_retries' => 3,
                    'last_retry_at' => $job->last_retry_at
                ], 422);
            } else {
                return response()->json([
                    'error' => 'Only failed jobs can be retried',
                    'current_status' => $job->status,
                    'remaining_retries' => $remainingRetries
                ], 422);
            }
        }

        try {
            // Increment retry count
            $job->incrementRetryCount();

            // Reset job status to queued
            $job->update([
                'status' => 'queued',
                'output' => []
            ]);

            // Dispatch the job again
            ProcessVisionAiJob::dispatch($user->id, $job->model_id, $job->input, $job->id);

            return response()->json([
                'message' => 'Job has been queued for retry',
                'job_id' => $job->id,
                'status' => 'queued',
                'retry_count' => $job->retry_count,
                'remaining_retries' => $job->getRemainingRetries()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to retry job', [
                'job_id' => $jobId,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Failed to retry job',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a job and its associated temp files
     */
    public function deleteJob(Request $request)
    {
        $user = $request->user();
        $jobId = $request->input('job_id');

        if (!$jobId) {
            return response()->json(['error' => 'Job ID is required'], 422);
        }

        $job = Job::where('id', $jobId)
            ->where('user_id', $user->id)
            ->first();

        if (!$job) {
            return response()->json(['error' => 'Job not found'], 404);
        }

        DB::beginTransaction();
        try {
            // Get temp folder
            $tempFolder = $user->tempFolder();
            if ($tempFolder) {
                // Delete all files in temp folder for this user
                $tempFiles = File::where('user_id', $user->id)
                    ->where('folder_id', $tempFolder->id)
                    ->get();

                $totalFreedStorage = 0;
                foreach ($tempFiles as $file) {
                    $totalFreedStorage += $file->size_in_bytes;
                    
                    // Delete physical file
                    $filePath = storage_path("app/public/" . $file->location);
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                    
                    // Delete from database
                    $file->delete();
                }

                // Decrement monthly usage
                if ($totalFreedStorage > 0) {
                    $user->decrementFileUpload($totalFreedStorage);
                }
            }

            // Delete the job
            $job->delete();

            DB::commit();

            return response()->json([
                'message' => 'Job and associated files deleted successfully',
                'freed_storage' => round($totalFreedStorage / (1024 * 1024), 1), // MB
                'usage' => [
                    'storage_used' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'files_uploaded' => $user->getCurrentMonthUsage()->files_uploaded
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to delete job',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve file path from URL or direct path
     */
    private function resolveFilePath($path, $user)
    {
        // 1. Absolute path and file exists
        if (is_string($path) && file_exists($path)) {
            return $path;
        }

        // 2. URL: extract the last segment and look up by location
        if (is_string($path) && filter_var($path, FILTER_VALIDATE_URL)) {
            $filename = basename(parse_url($path, PHP_URL_PATH));
            
            // Get temp folder for this user
            $tempFolder = $user->tempFolder();
            
            // First try to find in temp directory (most likely location for job results)
            if ($tempFolder) {
                $file = File::where('location', $filename)
                    ->where('user_id', $user->id)
                    ->where('folder_id', $tempFolder->id)
                    ->first();
                if ($file) {
                    $resolved = storage_path('app/public/' . $file->location);
                    if (file_exists($resolved)) {
                        return $resolved;
                    } else {
                        \Log::warning('resolveFilePath: File found in temp DB but not on disk', ['location' => $file->location, 'resolved' => $resolved]);
                    }
                }
                
                // Try by name in temp directory
                $file = File::where('name', $filename)
                    ->where('user_id', $user->id)
                    ->where('folder_id', $tempFolder->id)
                    ->first();
                if ($file) {
                    $resolved = storage_path('app/public/' . $file->location);
                    if (file_exists($resolved)) {
                        return $resolved;
                    } else {
                        \Log::warning('resolveFilePath: File found in temp DB by name but not on disk', ['name' => $filename, 'location' => $file->location, 'resolved' => $resolved]);
                    }
                }
            }
            
            // Fallback: try to find by location anywhere (legacy)
            $file = File::where('location', $filename)
                ->where('user_id', $user->id)
                ->first();
            if ($file) {
                $resolved = storage_path('app/public/' . $file->location);
                if (file_exists($resolved)) {
                    return $resolved;
                } else {
                    \Log::warning('resolveFilePath: File found in DB but not on disk', ['location' => $file->location, 'resolved' => $resolved]);
                }
            }
            
            // Fallback: try by name anywhere (legacy)
            $file = File::where('name', $filename)
                ->where('user_id', $user->id)
                ->first();
            if ($file) {
                $resolved = storage_path('app/public/' . $file->location);
                if (file_exists($resolved)) {
                    return $resolved;
                } else {
                    \Log::warning('resolveFilePath: File found in DB by name but not on disk', ['name' => $filename, 'location' => $file->location, 'resolved' => $resolved]);
                }
            }
        }

        // 3. Relative path (e.g., storage/xyz.jpg)
        if (is_string($path) && (str_starts_with($path, 'storage/') || str_starts_with($path, '/storage/'))) {
            $relativePath = ltrim(str_replace('storage/', '', $path), '/');
            $resolved = storage_path('app/public/' . $relativePath);
            if (file_exists($resolved)) {
                return $resolved;
            }
        }

        // 4. Just a filename: look up in DB by location
        if (is_string($path) && !str_contains($path, '/') && !str_contains($path, '\\')) {
            $file = File::where('location', $path)
                ->where('user_id', $user->id)
                ->first();
            if ($file) {
                $resolved = storage_path('app/public/' . $file->location);
                if (file_exists($resolved)) {
                    return $resolved;
                }
            }
            // Fallback: try by name
            $file = File::where('name', $path)
                ->where('user_id', $user->id)
                ->first();
            if ($file) {
                $resolved = storage_path('app/public/' . $file->location);
                if (file_exists($resolved)) {
                    return $resolved;
                }
            }
        }

        // 5. Not found
        \Log::warning('resolveFilePath: Could not resolve path', ['input' => $path, 'user_id' => $user->id]);
        return null;
    }

    /**
     * Simple file lookup by filename from URL - look for original files first
     */
    private function findFileByUrl($url, $user)
    {
        $filename = basename(parse_url($url, PHP_URL_PATH));
        
        // Look for file by location (which stores just the filename)
        $file = File::where('location', $filename)
            ->where('user_id', $user->id)
            ->first();
            
        if ($file) {
            $filePath = storage_path('app/public/' . $file->location);
            if (file_exists($filePath)) {
                return $filePath;
            } else {
                \Log::warning('findFileByUrl: File found in DB but not on disk', ['filename' => $filename, 'filePath' => $filePath]);
            }
        }
        
        // Try by name as fallback
        
        \Log::warning('findFileByUrl: File not found', [
            'location' => $filename, 
            'user_id' => $user->id,
            'url' => $url
        ]);
        
        return null;
    }

    /**
     * Find file in temp folder for save action
     */
    private function findFileInTempFolder($url, $user)
    {
        // Extract filename from URL: "https://domain.com/storage/filename.jpg" -> "filename.jpg"
        $filename = basename(parse_url($url, PHP_URL_PATH));
        
        // Get temp folder
        $tempFolder = $user->tempFolder();
        if (!$tempFolder) {
            return null;
        }
        
        // Look for file in temp folder by location
        $file = File::where('location', $filename)
            ->where('user_id', $user->id)
            ->where('folder_id', $tempFolder->id)
            ->first();
            
        if ($file) {
            $filePath = storage_path('app/public/' . $file->location);
            if (file_exists($filePath)) {
                return $filePath;
            }
        }
        
        return null;
    }



    /**
     * Retrieve files from temp folder for save action
     */
    private function getFilesFromTempFolder(Job $job, \App\Models\User $user)
    {
        $groupedResults = $job->output;
        if (!$groupedResults || !is_array($groupedResults)) {
            \Log::warning('getFilesFromTempFolder: No grouped results', ['job_id' => $job->id]);
            return [];
        }

        $tempFolder = $user->tempFolder();
        if (!$tempFolder) {
            \Log::warning('getFilesFromTempFolder: No temp folder found', ['user_id' => $user->id]);
            return [];
        }

        $files = [];
        
        foreach ($groupedResults as $label => $urls) {
            foreach ($urls as $url) {
                // Extract filename from URL
                $filename = basename(parse_url($url, PHP_URL_PATH));
                
                \Log::debug('getFilesFromTempFolder: Processing file', [
                    'label' => $label,
                    'url' => $url,
                    'filename' => $filename,
                    'temp_folder_id' => $tempFolder->id
                ]);
                
                // Find the file in temp folder
                $file = File::where('location', $filename)
                    ->where('user_id', $user->id)
                    ->where('folder_id', $tempFolder->id)
                    ->first();
                
                if ($file) {
                    $filePath = storage_path('app/public/' . $file->location);
                    if (file_exists($filePath)) {
                        $files[] = [
                            'label' => $label,
                            'file' => $file,
                            'url' => $url,
                            'path' => $filePath
                        ];
                        
                    } 
                }
            }
        }
        
        return $files;
    }

    /**
     * Base function to validate job and retrieve files
     */
    public function validateJobAndGetFiles(int $jobId, \App\Models\User $user)
    {
        $job = Job::find($jobId);
        if (!$job || !$job->output || !$user) {
            \Log::error("Job validation failed", [
                'jobId' => $jobId, 
                'userId' => $user ? $user->id : null,
                'jobExists' => $job ? true : false,
                'hasOutput' => $job && $job->output ? true : false
            ]);
            return [
                'success' => false,
                'error' => 'Job, output, or user not found.',
                'status' => 404
            ];
        }

        // Get files from temp folder
        $files = $this->getFilesFromTempFolder($job, $user);
            
        
        if (empty($files)) {
            \Log::warning("No files found", [
                'jobId' => $jobId
            ]);
            return [
                'success' => false,
                'error' => 'No files found.',
                'status' => 404
            ];
        }

        return [
            'success' => true,
            'job' => $job,
            'files' => $files
        ];
    }
}