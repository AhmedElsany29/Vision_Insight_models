<?php

namespace App\Http\Controllers;

use App\Http\Requests\FileManager\DeleteManyFilesRequest;
use App\Http\Requests\FileManager\CreateFolderRequest;
use App\Http\Requests\FileManager\FindAllRequest;
use App\Http\Requests\FileManager\StoreRequest;
use App\Models\File;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class FileManagerController extends Controller
{
    function __construct()
    {
        $this->middleware('jwt.auth');
        $this->middleware('role:user');
        $this->middleware('subscription.limits:files')->only(['store']);
        $this->middleware('subscription.limits:storage')->only(['store']);
    }

    public function index(FindAllRequest $request)
    {
        $user = $request->user();
        $path = $request->path ?? '/';
        $search = $request->search;
        $onlyFolder = filter_var($request->query('onlyfolder'), FILTER_VALIDATE_BOOLEAN);

        $parentFolder = Folder::getByPath($path);
        $parentFolderId = $parentFolder?->id;



        $folders = Folder::where('user_id', $user->id)
            ->where('parent_id', $parentFolderId)
            ->where('hidden', false)
            ->when($search, fn($query) => $query->where('name', 'LIKE', "%$search%"))
            ->orderBy('name', 'desc')
            ->get()
            ->map(function($folder){
                $folder->files_count = $this->getRecursiveFileCount($folder);
                return $folder;
            });
       
        // Eager load children and files for recursion efficiency
        $folders->load('children', 'files');

        $totalFileCount = $parentFolder ? $this->getRecursiveFileCount($parentFolder) : 0;

        if ($onlyFolder) {
            return response()->json([
                'folders' => $folders,
            ]);
        }

        $files = File::where('user_id', $user->id)
            ->where('folder_id', $parentFolderId)
            ->when($search, fn($query) => $query->where('name', 'LIKE', "%$search%"))
            ->orderBy('name', 'desc')
            ->get()
            ->map(function ($file) {
                $file['location'] = asset("storage/" . $file['location']);
                return $file;
            });

        return response()->json([
            'files' => $files,
            'folders' => $folders,
        ]);
    }


    public function store(StoreRequest $request)
    {
        $user = $request->user();
        $files = $request->file('files');
        $path = $request->path ?? '/';

        if (!$files || !is_array($files)) {
            return response()->json(['error' => 'No files uploaded'], 400);
        }

        $parentFolder = Folder::getByPath($path);
        $totalSize = 0;
        $fileCount = 0;

        DB::beginTransaction();
        try {
            // Calculate total size for all files (including ZIP files as-is)
            foreach ($files as $file) {
                $fileCount++;
                $totalSize += $file->getSize();
            }

            // Check if user can upload these files
            if (!$user->canUploadFile($totalSize)) {
                $subscription = $user->subscription;
                
                return response()->json([
                    'error' => 'Storage limit exceeded',
                    'message' => 'You have exceeded your storage limit',
                    'current_storage' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'storage_limit' => $subscription ? round($subscription->storage_limit / (1024 * 1024), 1) : 1024, // 1GB default in MB
                    'subscription_name' => $subscription ? $subscription->name : 'Free'
                ], 403);
            }

            // Store all files as-is (no automatic extraction)
            foreach ($files as $file) {
                $this->storeSingleFile($file, $user, $parentFolder?->id);
            }

            // Update monthly usage
            $user->incrementFileUpload($totalSize, $fileCount);

            DB::commit();
            return response()->json([
                'message' => 'Files uploaded successfully',
                'path' => $path,
                'usage' => [
                    'storage_used' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'files_uploaded' => $user->getCurrentMonthUsage()->files_uploaded
                ]
            ]);        
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Upload failed',
                'details' => $e->getMessage()
            ], 500);
        }
    }



    private function storeSingleFile($file, $user, $folderId)
    {
        $fileName = $file->getClientOriginalName();
        $i = 0;
        $base = pathinfo($fileName, PATHINFO_FILENAME);
        $ext = $file->getClientOriginalExtension();

        while (
            File::where('name', $fileName)
            ->where('folder_id', $folderId)
            ->where('user_id', $user->id)
            ->exists()
        ) {
            $i++;
            $fileName = "$base-$i.$ext";
        }

        File::create([
            'name' => $fileName,
            'size_in_bytes' => $file->getSize(),
            'folder_id' => $folderId,
            'location' => str_replace('public/', '', $file->store('public')),
            'user_id' => $user->id,
            'type' => $file->getMimeType(),
        ]);
    }



    private function resolveFolderTree(string $dirPath, ?int $rootFolderId, int $userId): ?int
    {
        if (trim($dirPath) === '' || $dirPath === '.') {
            return $rootFolderId;
        }

        $parts = explode(DIRECTORY_SEPARATOR, $dirPath);
        $parentId = $rootFolderId;

        foreach ($parts as $part) {
            if (!$part) continue;

            // Handle folder name conflicts like files
            $folderName = $part;
            $i = 0;
            $base = $part;

            while (
                Folder::where('name', $folderName)
                ->where('parent_id', $parentId)
                ->where('user_id', $userId)
                ->exists()
            ) {
                $i++;
                $folderName = "$base-$i";
            }

            // For the first folder, always use the provided rootFolderId as parent
            $folder = Folder::firstOrCreate([
                'name' => $folderName,
                'parent_id' => $parentId,
                'user_id' => $userId,
            ]);

            $parentId = $folder->id;
        }

        return $parentId;
    }

    public function deleteMany(DeleteManyFilesRequest $request)
    {
        $fileIds = $request->file_ids;
        $folderIds = $request->folder_ids;

        if ((isset($fileIds) && !is_array($fileIds)) || (isset($folderIds) && !is_array($folderIds))) {
            return response()->json(['message' => 'file_ids and folder_ids must be arrays'], 400);
        }

        $user = $request->user();
        $totalFreedStorage = 0;

        DB::beginTransaction();

        try {
            if ($fileIds) {
                foreach ($fileIds as $fileId) {
                    $file = File::find($fileId);
                    if ($file && $file->user_id === $user->id) {
                        $totalFreedStorage += $file->size_in_bytes;
                        $this->deleteFile($fileId);
                    }
                }
            }

            if ($folderIds) {
                foreach ($folderIds as $folderId) {
                    $folder = Folder::where('id', $folderId)->where('user_id', $user->id)->first();
                    if ($folder) {
                        $totalFreedStorage += $this->deleteFolderAndContents($folder);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Files and folders deleted successfully.',
                'freed_storage' => round($totalFreedStorage / (1024 * 1024), 1), // MB
                'usage' => [
                    'storage_used' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'files_uploaded' => $user->getCurrentMonthUsage()->files_uploaded
                ]
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error deleting files/folders.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    private function deleteFolderAndContents(Folder $folder)
    {
        $freed = 0;

        // Delete all files in this folder
        foreach ($folder->files as $file) {
            $freed += $file->size_in_bytes;
            $this->deleteFile($file->id);
        }

        // Recursively delete subfolders
        foreach ($folder->children as $subfolder) {
            $freed += $this->deleteFolderAndContents($subfolder);
        }

        // Delete folder itself
        $folder->delete();

        return $freed;
    }

    private function deleteFile(int $fileId)
    {
        $file = File::where('id', $fileId)->where('user_id', auth()->id())->first();
        
        if (!$file) {
            return;
        }

        // Decrement monthly usage before deleting the file
        $user = $file->user;
        $user->decrementFileUpload($file->size_in_bytes);

        // Delete the file from storage
        $filePath = storage_path("app/public/" . $file->location);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete from database
        $file->delete();
    }
    private function deleteFolder(int $folderId)
    {
        $innerFolders = Folder::where('parent_id', $folderId)->get();
        $files = File::where('folder_id', $folderId)->get();

        foreach ($files as $file) {
            $this->deleteFile($file->id);
        }
        foreach ($innerFolders as $folder) {
            $this->deleteFolder($folder->id);
        }
        Folder::where('id', $folderId)->delete();
    }


    public function createFolder(CreateFolderRequest $request)
    {
        $folderName = $request->get('name');
        $path = $request->get('path') ?? '';
        $parentFolder = Folder::getByPath($path);


        $isExist = Folder::where('name', $folderName)->where('parent_id', $parentFolder?->id)->where('user_id', auth()->id())->first();
        if ($isExist) {
            return response()->json(['message' => 'folder name is already exist'], 400);
        }

        Folder::create([
            "name" => $folderName,
            'user_id' => auth()->id(),
            'parent_id' => $parentFolder?->id,
        ]);
        return response()->json(['message' => 'Folder created successfully'], 200);
    }

    /**
     * Extract ZIP file contents to the same directory
     */
    public function unzipFile(Request $request)
    {
        $request->validate([
            'file_id' => 'required|integer|exists:files,id',
        ]);

        $user = $request->user();
        $file = File::where('id', $request->file_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }

        if (strtolower(pathinfo($file->name, PATHINFO_EXTENSION)) !== 'zip') {
            return response()->json(['error' => 'File is not a ZIP archive'], 400);
        }

        $filePath = storage_path("app/public/" . $file->location);
        if (!file_exists($filePath)) {
            return response()->json(['error' => 'ZIP file not found on disk'], 404);
        }

        DB::beginTransaction();
        try {
            $tempPath = storage_path('app/temp-zip-' . uniqid());
            mkdir($tempPath);

            $zip = new \ZipArchive;
            if ($zip->open($filePath) !== true) {
                throw new \Exception('Failed to open ZIP file.');
            }

            // Calculate total size of extracted files
            $totalExtractedSize = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'];
                $isDir = substr($name, -1) === '/' || (isset($stat['size']) && $stat['size'] === 0 && isset($stat['isdir']) && $stat['isdir']);
                if (!$isDir && isset($stat['size'])) {
                    $totalExtractedSize += $stat['size'];
                }
            }

            // Check if user has enough storage space
            if (!$user->canUploadFile($totalExtractedSize)) {
                $subscription = $user->subscription;
                return response()->json([
                    'error' => 'Storage limit exceeded',
                    'message' => 'Extracting this ZIP would exceed your storage limit',
                    'current_storage' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'storage_limit' => $subscription ? round($subscription->storage_limit / (1024 * 1024), 1) : 1024, // 1GB default in MB
                    'subscription_name' => $subscription ? $subscription->name : 'Free'
                ], 403);
            }

            $zip->extractTo($tempPath);
            $zip->close();

            // Create a folder with the same name as the ZIP file (without .zip extension)
            $zipBaseName = pathinfo($file->name, PATHINFO_FILENAME);
            $parentId = $file->folder_id;
            $zipFolder = Folder::create([
                'name' => $zipBaseName,
                'user_id' => $user->id,
                'parent_id' => $parentId,
            ]);
            $zipFolderId = $zipFolder->id;

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($tempPath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            $extractedCount = 0;
            $folderCache = [];
            foreach ($iterator as $entry) {
                $relativePath = str_replace($tempPath . DIRECTORY_SEPARATOR, '', $entry->getPathname());
                $dirPath = dirname($relativePath);

                if ($entry->isFile()) {
                    // Use a cache to avoid creating the same folder multiple times
                    if (!isset($folderCache[$dirPath])) {
                        $folderCache[$dirPath] = $this->resolveFolderTree($dirPath, $zipFolderId, $user->id);
                    }
                    $folderId = $folderCache[$dirPath];
                    $storedPath = Storage::putFile('public', new \Illuminate\Http\File($entry->getPathname()));
                    // Handle filename conflicts like in storeSingleFile
                    $fileName = $entry->getBasename();
                    $i = 0;
                    $base = pathinfo($fileName, PATHINFO_FILENAME);
                    $ext = pathinfo($fileName, PATHINFO_EXTENSION);

                    while (
                        File::where('name', $fileName)
                        ->where('folder_id', $folderId)
                        ->where('user_id', $user->id)
                        ->exists()
                    ) {
                        $i++;
                        $fileName = "$base-$i.$ext";
                    }

                    File::create([
                        'name' => $fileName,
                        'size_in_bytes' => $entry->getSize(),
                        'folder_id' => $folderId,
                        'location' => str_replace('public/', '', $storedPath),
                        'user_id' => $user->id,
                        'type' => mime_content_type($entry->getPathname()),
                    ]);
                    $extractedCount++;
                }
            }

            // Update monthly usage
            $user->incrementFileUpload($totalExtractedSize, $extractedCount);

            Storage::deleteDirectory($tempPath);

            DB::commit();
            return response()->json([
                'message' => 'ZIP file extracted successfully',
                'extracted_files' => $extractedCount,
                'zip_folder_id' => $zipFolderId,
                'zip_folder_name' => $zipBaseName,
                'usage' => [
                    'storage_used' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'files_uploaded' => $user->getCurrentMonthUsage()->files_uploaded
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            if (isset($tempPath) && is_dir($tempPath)) {
                Storage::deleteDirectory($tempPath);
            }
            return response()->json([
                'error' => 'Failed to extract ZIP file',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create ZIP file from selected files and folders
     */
    public function createZip(Request $request)
    {
        $request->validate([
            'file_ids' => 'nullable|array',
            'file_ids.*' => 'integer|exists:files,id',
            'folder_ids' => 'nullable|array',
            'folder_ids.*' => 'integer|exists:folders,id',
            'zip_name' => 'required|string|max:255',
            'path' => 'nullable|string', // Path where to store the ZIP file
        ]);

        $user = $request->user();
        $fileIds = $request->file_ids ?? [];
        $folderIds = $request->folder_ids ?? [];
        $zipName = $request->zip_name;
        $path = $request->path ?? '/';

        if (empty($fileIds) && empty($folderIds)) {
            return response()->json(['error' => 'No files or folders selected'], 400);
        }

        // Ensure zip extension
        if (strtolower(pathinfo($zipName, PATHINFO_EXTENSION)) !== 'zip') {
            $zipName .= '.zip';
        }

        DB::beginTransaction();
        try {
            $tempPath = storage_path('app/temp-zip-' . uniqid());
            mkdir($tempPath);

            $zip = new \ZipArchive;
            $zipPath = $tempPath . '/' . $zipName;
            
            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                throw new \Exception('Failed to create ZIP file.');
            }

            $addedFiles = 0;

            // Add files to ZIP
            foreach ($fileIds as $fileId) {
                $file = File::where('id', $fileId)
                    ->where('user_id', $user->id)
                    ->first();
                
                if ($file) {
                    $filePath = storage_path("app/public/" . $file->location);
                    if (file_exists($filePath)) {
                        $zip->addFile($filePath, $file->name);
                        $addedFiles++;
                    }
                }
            }

            // Add folders and their contents to ZIP
            foreach ($folderIds as $folderId) {
                $folder = Folder::where('id', $folderId)
                    ->where('user_id', $user->id)
                    ->first();
                
                if ($folder) {
                    $fullPath = $this->getFolderPath($folder);
                    $this->addFolderToZip($folder, $zip, $fullPath);
                }
            }

            $zip->close();

            // Store the ZIP file
            $storedPath = Storage::putFile('public', new \Illuminate\Http\File($zipPath));
            $zipFileSize = filesize($zipPath);

            // Check if user can upload the ZIP file
            if (!$user->canUploadFile($zipFileSize)) {
                $subscription = $user->subscription;
                Storage::deleteDirectory($tempPath);
                return response()->json([
                    'error' => 'Storage limit exceeded',
                    'message' => 'Creating this ZIP would exceed your storage limit',
                    'current_storage' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'storage_limit' => $subscription ? round($subscription->storage_limit / (1024 * 1024), 1) : 1024, // 1GB default in MB
                    'subscription_name' => $subscription ? $subscription->name : 'Free'
                ], 403);
            }

            // Get the target folder for storing the ZIP
            $parentFolder = Folder::getByPath($path);
            $folderId = $parentFolder?->id;

            File::create([
                'name' => $zipName,
                'size_in_bytes' => $zipFileSize,
                'folder_id' => $folderId, // Store in specified path
                'location' => str_replace('public/', '', $storedPath),
                'user_id' => $user->id,
                'type' => 'application/zip',
            ]);

            // Update monthly usage
            $user->incrementFileUpload($zipFileSize, 1);

            Storage::deleteDirectory($tempPath);

            DB::commit();
            return response()->json([
                'message' => 'ZIP file created successfully',
                'zip_name' => $zipName,
                'path' => $path,
                'folder_id' => $folderId,
                'files_added' => $addedFiles,
                'usage' => [
                    'storage_used' => round($user->used_storage / (1024 * 1024), 1), // MB
                    'files_uploaded' => $user->getCurrentMonthUsage()->files_uploaded
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            if (isset($tempPath) && is_dir($tempPath)) {
                Storage::deleteDirectory($tempPath);
            }
            return response()->json([
                'error' => 'Failed to create ZIP file',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to recursively add folder contents to ZIP
     */
    private function addFolderToZip(Folder $folder, \ZipArchive $zip, string $basePath)
    {
        // Add files in this folder
        foreach ($folder->files as $file) {
            $filePath = storage_path("app/public/" . $file->location);
            if (file_exists($filePath)) {
                $zip->addFile($filePath, $basePath . '/' . $file->name);
            }
        }

        // Recursively add subfolders
        foreach ($folder->children as $subfolder) {
            $this->addFolderToZip($subfolder, $zip, $basePath . '/' . $subfolder->name);
        }
    }

    /**
     * Helper method to get full folder path for ZIP structure
     */
    private function getFolderPath(Folder $folder): string
    {
        $path = $folder->name;
        $parent = $folder->parent;
        
        while ($parent) {
            $path = $parent->name . '/' . $path;
            $parent = $parent->parent;
        }
        
        return $path;
    }

    /**
     * Download multiple files as ZIP
     */
    public function downloadZIP(Request $request)
    {
        $request->validate([
            'file_ids' => 'nullable|array',
            'file_ids.*' => 'integer|exists:files,id',
            'folder_ids' => 'nullable|array',
            'folder_ids.*' => 'integer|exists:folders,id',
        ]);

        $user = $request->user();
        $fileIds = $request->file_ids ?? [];
        $folderIds = $request->folder_ids ?? [];

        if (empty($fileIds) && empty($folderIds)) {
            return response()->json(['error' => 'No files or folders selected'], 400);
        }

        // Create temporary ZIP file
        $tempPath = storage_path('app/temp-download-' . uniqid());
        mkdir($tempPath);

        $zip = new \ZipArchive;
        $zipFileName = 'download_' . now()->format('Ymd_His') . '.zip';
        $zipPath = $tempPath . '/' . $zipFileName;
        
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            return response()->json(['error' => 'Failed to create ZIP file'], 500);
        }

        $addedFiles = 0;

        // Add individual files to ZIP
        foreach ($fileIds as $fileId) {
            $file = File::where('id', $fileId)
                ->where('user_id', $user->id)
                ->first();
            
            if ($file) {
                $filePath = storage_path("app/public/" . $file->location);
                if (file_exists($filePath)) {
                    $zip->addFile($filePath, $file->name);
                    $addedFiles++;
                }
            }
        }

        // Add folders and their contents to ZIP
        foreach ($folderIds as $folderId) {
            $folder = Folder::where('id', $folderId)
                ->where('user_id', $user->id)
                ->first();
            
            if ($folder) {
                $this->addFolderToZip($folder, $zip, $folder->name);
            }
        }

        $zip->close();

        // Return the ZIP file for download
        return response()->download($zipPath, $zipFileName, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => "attachment; filename=\"$zipFileName\"",
        ])->deleteFileAfterSend(true);
    }

    /**
     * Download single file
     */
    public function downloadFile(Request $request)
    {
        $request->validate([
            'file_id' => 'required|integer|exists:files,id',
        ]);

        $user = $request->user();
        $file = File::where('id', $request->file_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }

        $filePath = storage_path("app/public/" . $file->location);
        if (!file_exists($filePath)) {
            return response()->json(['error' => 'File not found on disk'], 404);
        }

        return response()->download($filePath, $file->name, [
            'Content-Type' => $file->type,
            'Content-Disposition' => "attachment; filename=\"{$file->name}\"",
        ]);
    }

    private function getRecursiveFileCount(Folder $folder)
    {
        $count = $folder->files()->count();
        foreach ($folder->children as $child) {
            $count += $this->getRecursiveFileCount($child);
        }
        return $count;
    }
}