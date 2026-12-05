<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicFiles\DownloadFilesRequest;
use App\Models\Share;
use App\Models\Folder;
use App\Models\User;
use App\Models\Job; 
use App\Models\AiModel;
use ZipArchive;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;



class ShareController extends Controller
{
    private $visionController;

    function __construct()
    {
        $this->middleware('jwt.auth')->except(['copyFilesToFilemanager']);
        $this->middleware('role:user')->except(['copyFilesToFilemanager']);
        $this->middleware('auth')->only(['copyFilesToFilemanager']);
        
        // Initialize VisionAiController to use its methods
        $this->visionController = new \App\Http\Controllers\VisionAiController();
    }

    public function index(Request $request) 
    {
        // Return all shares as a flat list (not grouped by user)
        $shares = Share::with(['user', 'job'])->get();

        if ($shares->isEmpty()) {
            return response()->json(['message'=>'No public shares found']);
        }

        $flatShares = $shares->map(function ($share) {
            return [
                'id' => $share->id,
                'name' => $share->name,
                'description' => $share->description,
                'job_id' => $share->job_id,
                'created_at' => $share->created_at,
                'user' => [
                    'id' => $share->user->id,
                    'username' => $share->user->name,
                ],
                'statistics' => $share->statistics,
                'output' => $share->job_id ? Job::find($share->job_id)?->output : null,
            ];
        });

        return response()->json([
            'shares' => $flatShares,
            'total_shares' => $flatShares->count(),
        ]);
    }
    
    public function show($id)
    {
        $share = Share::with(['user', 'job'])->findOrFail($id);
        $share->incrementViewCount();
        return response()->json([
            'share' => [
                'id' => $share->id,
                'name' => $share->name,
                'description' => $share->description,
                'job_id' => $share->job_id,
                'created_at' => $share->created_at,
                'user' => [
                    'id' => $share->user->id,
                    'username' => $share->user->name,
                ],
                'statistics' => $share->statistics,
                'output' => $share->job_id ? ($share->job ? $share->job->output : null) : null,
            ]
        ]);
    }

    //Publish shared folder
    public function share(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'job_id' => 'required|exists:jobs,id',
        ]);

        $user = auth()->user();

        // Check if job belongs to user
        $job = Job::where('id', $request->job_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$job) {
            return response()->json(['error' => 'Job not found or unauthorized access.'], 404);
        }

        // Check if job has output
        if (!$job->output || !is_array($job->output)) {
            return response()->json(['error' => 'Job has no valid output to share.'], 422);
        }

        DB::beginTransaction();
        try {
            $share = Share::create([
                'name' => $request->name,
                'description' => $request->description,
                'job_id' => $request->job_id,
                'user_id' => $user->id,
            ]);

            // Update job with share_id
            $job->update(['share_id' => $share->id]);

            DB::commit();

            return response()->json([
                'message' => 'Folder shared successfully.',
                'share' => $share,
                'statistics' => $share->statistics,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to create share.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    //Downloading files
    public function downloadSharedFolder(Request $request)
    {
        $request->validate([
            'share_id' => 'required|exists:shares,id'
        ]);

        $share = Share::with('job')->findOrFail($request->share_id);

        if (!$share->job || !$share->job->output) {
            return response()->json(['error' => 'Job output not found.'], 404);
        }

        $output = $share->job->output;
        if (!$output || !is_array($output)) {
            return response()->json(['error' => 'Invalid output format.'], 400);
        }

        // Track download statistics
        $share->incrementDownloadCount();

        // Get the user who created the share
        $user = $share->user;
        if (!$user) {
            return response()->json(['error' => 'Share user not found.'], 404);
        }

        // Get temp folder for this user
        $tempFolder = $user->tempFolder();
        if (!$tempFolder) {
            return response()->json(['error' => 'Temp folder not found.'], 404);
        }

        // Get files from temp folder using the same logic as actions store
        $files = [];
        foreach ($output as $label => $urls) {
            foreach ($urls as $url) {
                // Extract filename from URL
                $filename = basename(parse_url($url, PHP_URL_PATH));
                
                \Log::debug('downloadSharedFolder: Processing file', [
                    'label' => $label,
                    'url' => $url,
                    'filename' => $filename,
                    'temp_folder_id' => $tempFolder->id
                ]);
                
                // Find the file in temp folder by location (same logic as actions store)
                $file = \App\Models\File::where('location', $filename)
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

        if (empty($files)) {
            return response()->json(['error' => 'No files found in temp folder.'], 404);
        }

        // Sanitize ZIP filename
        $zipName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $share->name ?? 'shared');
        $zipFileName = "{$zipName}_job_{$share->id}.zip";
        $zipDir = storage_path("app/temp");
        $zipFilePath = $zipDir . "/{$zipFileName}";

        // Ensure temp directory exists and is writable
        if (!file_exists($zipDir)) {
            if (!mkdir($zipDir, 0777, true) && !is_dir($zipDir)) {
                \Log::error("downloadSharedFolder: Failed to create temp directory", ['dir' => $zipDir]);
                return response()->json(['error' => 'Failed to create temp directory.'], 500);
            }
        }
        if (!is_writable($zipDir)) {
            \Log::error("downloadSharedFolder: Temp directory not writable", ['dir' => $zipDir]);
            return response()->json(['error' => 'Temp directory is not writable.'], 500);
        }

        $zip = new ZipArchive;
        $filesAdded = 0;
        
        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            foreach ($files as $fileData) {
                $zip->addFile($fileData['path'], $fileData['label'] . '/' . basename($fileData['path']));
                $filesAdded++;
            }
            $zip->close();
        } else {
            \Log::error("downloadSharedFolder: Failed to create zip file", ['zipFilePath' => $zipFilePath]);
            return response()->json(['error' => 'Failed to create zip file.'], 500);
        }

        \Log::info("downloadSharedFolder: Processing complete", [
            'filesAdded' => $filesAdded,
            'zipFilePath' => $zipFilePath
        ]);

        // Check if the file exists and is not empty
        if (!file_exists($zipFilePath) || filesize($zipFilePath) === 0) {
            \Log::error("downloadSharedFolder: ZIP file not created or is empty", ['zipFilePath' => $zipFilePath]);
            return response()->json(['error' => 'ZIP file could not be created or is empty.'], 500);
        }

        return response()->download($zipFilePath, $zipFileName, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => "attachment; filename=\"$zipFileName\"",
        ])->deleteFileAfterSend(true);
    }

    // copy to filemanager
    public function copyToFilemanager(Request $request)
    {
        $request->validate([
            'share_id' => 'required|exists:shares,id',
            'folder_id' => 'nullable|exists:folders,id'
        ]);

        $user = auth()->user();
        $share = Share::with('job')->findOrFail($request->share_id);

        $job = $share->job;

        if (!$share->job || !$share->job->output) {
            return response()->json(['error' => 'Job output not found.'], 404);
        }

        $output = $share->job->output;
        if (!$output || !is_array($output)) {
            return response()->json(['error' => 'Invalid output format.'], 400);
        }

        // Get the user who created the share
        $shareUser = $share->user;
        if (!$shareUser) {
            return response()->json(['error' => 'Share user not found.'], 404);
        }

        // Get temp folder for the share user
        $tempFolder = $shareUser->tempFolder();
        if (!$tempFolder) {
            return response()->json(['error' => 'Temp folder not found.'], 404);
        }

        // Use the share owner's user object for file lookup
        $result = $this->visionController->validateJobAndGetFiles($share->job->id, $shareUser);
        if (!$result['success']) {
            return response()->json(['error' => $result['error']], $result['status']);
        }
        
        $files = $result['files'];
        $model = AiModel::find($job->model_id);

        $parentId = $request->folder_id;

        DB::beginTransaction();

        try {
            // Create the main results folder
            $superFolder = Folder::create([
                'name' => $share->name,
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

                // Generate a new unique location for the copied file
                $fileName = $originalFile->name;

                // Duplicate the file to the new label folder
                $duplicatedFile = $originalFile->replicate();
                $duplicatedFile->folder_id = $labelFolder->id; // <-- This is critical!
                $duplicatedFile->user_id = $user->id; // Ensure the file belongs to the current user
                $duplicatedFile->created_at = now();
                $duplicatedFile->updated_at = now();
                $duplicatedFile->save();

                // Copy the physical file
                $originalPath = storage_path('app/public/' . $originalFile->location);
                $newPath = storage_path('app/public/' . $duplicatedFile->location);

                if (file_exists($originalPath) && !file_exists($newPath)) {
                    $newDir = dirname($newPath);
                    if (!is_dir($newDir)) {
                        mkdir($newDir, 0755, true);
                    }
                    copy($originalPath, $newPath);
                }

                // Increment usage for the duplicated file
                $user->incrementFileUpload($originalFile->size_in_bytes);
                $filesSaved++;
            }

            $share->incrementCopyCount();
            DB::commit();

            return response()->json([
                'message' => 'Files saved successfully.',
                'folder_id' => $superFolder->id,
                'folder_name' => $superFolder->name,
                'files_saved' => $filesSaved,
                'total_files' => count($files)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to save prediction results', [
                'user_id' => $user->id,
                'job_id' => $share->job->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Failed to save files.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

}
