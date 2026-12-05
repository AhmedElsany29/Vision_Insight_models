<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;

use App\Http\Controllers\GalleryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserDataController;
use App\Http\Controllers\UserHomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileDasController;

use App\Http\Controllers\FileManagerController;
use App\Http\Controllers\ModelControlController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\VisionAiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\AdminController as AdminAdminController;
use App\Http\Controllers\Admin\ModelController as AdminModelController;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\LoginController as AdminLoginController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [HomeController::class, 'index']);


// Web Authentication Routes for Admin Panel
Route::get('/login', [AdminLoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AdminLoginController::class, 'login'])->name('login.post');
Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');

// Route::get('/home', [UserHomeController::class, 'index']);
// Route::post('/homes', [UserHomeController::class, 'store']);

Route::get('/dashboard', [DashboardController::class, 'index']);

Route::get('/profiledas', [ProfileDasController::class, 'index']);

// Route::get('/userdata', [UserDataController::class, 'index']);
// Route::delete('/user/{id}', [UserDataController::class, 'destroy'])->name('delete.user'); // Changed from 'delete.profile' to 'delete.user'






Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'role:admin']], function () {
    // Admin Dashboard
    Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard.alternative');
    Route::get('/dashboard/test', [App\Http\Controllers\Admin\DashboardController::class, 'test'])->name('admin.dashboard.test');
    
    // Admin Subscription Management
    Route::resource('subscriptions', AdminSubscriptionController::class)->except(['create'])->names([
        'index' => 'admin.subscriptions.index',
        'store' => 'admin.subscriptions.store',
        'show' => 'admin.subscriptions.show',
        'edit' => 'admin.subscriptions.edit',
        'update' => 'admin.subscriptions.update',
        'destroy' => 'admin.subscriptions.destroy',
    ]);
    
    // Admin User Management
    Route::resource('users', AdminUserController::class)->except(['create'])->names([
        'index' => 'admin.users.index',
        'store' => 'admin.users.store',
        'show' => 'admin.users.show',
        'edit' => 'admin.users.edit',
        'update' => 'admin.users.update',
        'destroy' => 'admin.users.destroy',
    ]);
    
    Route::post('users/{user}/update-subscription', [AdminUserController::class, 'updateSubscription'])
        ->name('admin.users.update-subscription');
    Route::post('users/{user}/set-to-free', [AdminUserController::class, 'setToFree'])
        ->name('admin.users.set-to-free');
    
    // Admin Management
    Route::resource('admins', AdminAdminController::class)->except(['create'])->names([
        'index' => 'admin.admins.index',
        'store' => 'admin.admins.store',
        'edit' => 'admin.admins.edit',
        'update' => 'admin.admins.update',
        'destroy' => 'admin.admins.destroy',
    ]);
    
    Route::post('admins/{admin}/demote', [AdminAdminController::class, 'demoteToUser'])
        ->name('admin.admins.demote');
    
    // Admin AI Model Management
    Route::resource('models', AdminModelController::class)->except([])->names([
        'index' => 'admin.models.index',
        'store' => 'admin.models.store',
        'edit' => 'admin.models.edit',
        'update' => 'admin.models.update',
        'destroy' => 'admin.models.destroy',
    ]);

    Route::post('models/{model}/start', [AdminModelController::class, 'startModel'])
        ->name('admin.models.start');
    Route::post('models/{model}/stop', [AdminModelController::class, 'stopModel'])
        ->name('admin.models.stop');
    Route::post('models/{model}/rebuild', [AdminModelController::class, 'rebuild'])
        ->name('admin.models.rebuild');
    Route::get('models/{model}/logs', [AdminModelController::class, 'buildLogs'])
        ->name('admin.models.logs');
    Route::get('models/{model}/container-logs', [AdminModelController::class, 'containerLogs'])
        ->name('admin.models.container-logs');
    Route::get('docker/info', [AdminModelController::class, 'dockerInfo'])
        ->name('admin.docker.info');

    Route::post('models/{model}/stop-build', [AdminModelController::class, 'stopBuild'])
        ->name('admin.models.stop-build');
});

// Legacy routes (keep for backward compatibility)
Route::delete('delete-user/{user}', [SubscriptionController::class, 'deleteUser'])->name('admin.deleteUser');


// Route::get('/upload', [UploadController::class, 'index']);
// Route::post('/uploads', [UploadController::class, 'store']);
