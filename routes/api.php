<?php

use App\Http\Controllers\Admin\ModelController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FileManagerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\VisionAiController;
use App\Models\Visionai;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::group(['prefix' => 'auth'], function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    // TODO: forgot Password
    // TODO: Reset Password
    // TODO: Update Password
});

// Authenticated routes (require JWT token)
Route::group(['middleware' => ['jwt.auth', 'role:user']], function () {
    
    // User profile routes
    Route::group(['prefix' => 'profile'], function () {
        Route::get('/', [UserController::class, 'currentUser']);
        Route::post('/', [UserController::class, 'updateCurrentUser']);
        Route::delete('/', [UserController::class, 'deleteUser']);
    });

    // Usage routes
    Route::group(['prefix' => 'usage'], function () {
        Route::get('/', [UsageController::class, 'getUsageHistory']);
        Route::get('/detailed', [UsageController::class, 'getUserUsage']);
    });

    // File manager routes
    Route::group(['prefix' => 'filemanager'], function () {
        Route::get('/', [FileManagerController::class, 'index']);
        Route::post('/', [FileManagerController::class, 'store']);
        // NO FUNCTIONS TO HANDLE
        // Route::get('/{file}', [FileManagerController::class, 'show']);
        // Route::put('/{file}', [FileManagerController::class, 'update']);
        // Route::delete('/{file}', [FileManagerController::class, 'destroy']);
        
        // Bulk operations
        Route::delete('/delete-many', [FileManagerController::class, 'deleteMany']);
        Route::post('/create-folder', [FileManagerController::class, 'createFolder']);
        Route::patch('/change-visibility', [FileManagerController::class, 'changeVisibility']);
        Route::post('/download-zip', [FileManagerController::class, 'downloadZIP']);
        Route::get('/download-file', [FileManagerController::class, 'downloadFile']);
        Route::post('/unzip', [FileManagerController::class, 'unzipFile']);
        Route::post('/create-zip', [FileManagerController::class, 'createZip']);
    });

    // Vision AI routes
    Route::group(['prefix' => 'visionai'], function () {
        Route::get('/models', [VisionAiController::class, 'index']);
        Route::post('/jobs', [VisionAiController::class, 'filter']);
        Route::get('/jobs', [VisionAiController::class, 'getJobs']);
        Route::get('/job', [VisionAiController::class, 'getJob']);
        Route::get('/job/status', [VisionAiController::class, 'getJobStatus']);
        Route::post('/action', [VisionAiController::class, 'handlePredictionAction']);
        Route::post('/job/retry', [VisionAiController::class, 'retryJob']);
        Route::delete('/job', [VisionAiController::class, 'deleteJob']);
        Route::get('/tags', [VisionAiController::class, 'getAllTags']);
    });

    // Share routes
    Route::group(['prefix' => 'share'], function () {
        Route::get('/', [ShareController::class, 'index']);
        Route::get('/{id}', [ShareController::class, 'show']);
        Route::post('/publish', [ShareController::class, 'share']);
        Route::post('/download', [ShareController::class, 'downloadSharedFolder']);
        Route::post('/copy-to-filemanager', [ShareController::class, 'copyToFilemanager']);
    });

    // Subscription routes
    Route::group(['prefix' => 'subscriptions'], function () {
        Route::get('/', [SubscriptionController::class, 'index']);
        Route::get('/current', [SubscriptionController::class, 'current']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
        Route::patch('/', [SubscriptionController::class, 'update']);
    });

    // Logout route
    Route::post('/logout', function () {
        // For JWT authentication, we just return success
        // The client should remove the token from storage
        return response()->json(['message' => 'Logged out successfully']);
    });
});