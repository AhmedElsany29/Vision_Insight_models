<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use App\Models\MonthlyUsage;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('jwt.auth');
        $this->middleware('role:user');
    }

    public function currentUser(Request $request): JsonResponse
    {
        $user = $request->user();
        $monthlyUsage = $user->getCurrentMonthUsage();
        $subscription = $user->subscription;

        // Helper function to calculate percentage safely
        $calculatePercentage = function($used, $limit) {
            if ($limit === 0 || $limit === null) {
                return 0; // Unlimited
            }
            return round(($used / $limit) * 100, 2);
        };


         // Helper function to convert bytes to MB
        $bytesToMB = function($bytes) {
            return round($bytes / (1024 * 1024), 1);
        };

        $tempFolder = $user->tempFolder();
        $temp_folder_id = $tempFolder ? $tempFolder->id : null;


        $files_uploaded = $user->files()
        ->where(function($query) use ($temp_folder_id) {
            if ($temp_folder_id) {
                $query->where('folder_id', '!=', $temp_folder_id)
                      ->orWhereNull('folder_id');
            }
        })
        ->whereMonth('created_at', now()->month)
        ->whereYear('created_at', now()->year)
        ->count();

        // Create user data without the subscription relationship
        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'subscription_id' => $user->subscription_id,
            'subscription_start_date' => $user->subscription_start_date,
            'role' => $user->role,
            'avatar' => $user->avatar ? url(Storage::url($user->avatar)) : null,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'subscription_name' => $subscription ? $subscription->name : null,
        ];

                

        return response()->json([
            'user' => $userData,
            'usage' => [
                'storage_used' => $bytesToMB($monthlyUsage->storage_used), // Current month storage
                'lifetime_storage_used' => $bytesToMB($user->used_storage), // Total lifetime storage
                'storage_limit' => $subscription ? $bytesToMB($subscription->storage_limit) : 1024, // 1GB default in MB
                'storage_percentage' => $subscription ? $calculatePercentage($user->used_storage, $subscription->storage_limit) : 0, // Based on lifetime storage vs limit
                'ai_operations_used' => $monthlyUsage->ai_operations,
                'ai_operations_limit' => $subscription ? $subscription->operation_limit : 1000,
                'ai_operations_percentage' => $subscription ? $calculatePercentage($monthlyUsage->ai_operations, $subscription->operation_limit) : 0,
                'models_used' => $monthlyUsage->models_used,
                'models_limit' => $subscription ? $subscription->ai_models_limit : 0,
                'models_percentage' => $subscription ? $calculatePercentage($monthlyUsage->models_used, $subscription->ai_models_limit) : 0,
                "files_uploaded" => $files_uploaded,
            ]
        ]);
    }

    public function updateCurrentUser(UpdateUserRequest $request)
    {
        $user = $request->user();

        $user->name = $request->input('name');

        if ($request->hasFile('avatar')) {
            // Optional: delete old avatar
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user,
        ]);
    }

    public function deleteUser(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Delete user and all associated data
        $user->delete();

        return response()->json([
            'message' => 'User account deleted successfully'
        ]);
    }
}
