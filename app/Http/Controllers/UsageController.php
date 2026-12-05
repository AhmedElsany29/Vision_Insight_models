<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Models\User;
use App\Models\MonthlyUsage;

class UsageController extends Controller
{
    public function __construct()
    {
        $this->middleware('jwt.auth');
        $this->middleware('role:user');
    }

    public function getUsageHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $monthlyUsages = $user->monthlyUsages()
            ->orderBy('month_year', 'desc')
            ->limit(12) // Last 12 months
            ->get();

        // Get current month usage for comparison
        $currentMonthUsage = $user->getCurrentMonthUsage();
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

        // Calculate summary statistics
        $totalStorageUsed = $monthlyUsages->sum('storage_used');
        $totalFilesUploaded = $monthlyUsages->sum('files_uploaded');
        $totalAiOperations = $monthlyUsages->sum('ai_operations');
        $totalModelsUsed = $monthlyUsages->sum('models_used');

        // Get average monthly usage
        $avgStorageUsed = $monthlyUsages->count() > 0 ? $totalStorageUsed / $monthlyUsages->count() : 0;
        $avgFilesUploaded = $monthlyUsages->count() > 0 ? $totalFilesUploaded / $monthlyUsages->count() : 0;
        $avgAiOperations = $monthlyUsages->count() > 0 ? $totalAiOperations / $monthlyUsages->count() : 0;

        // Get usage trends (current vs previous month)
        $currentMonth = now()->format('Y-m');
        $previousMonth = now()->subMonth()->format('Y-m');
        
        $currentMonthData = $monthlyUsages->where('month_year', $currentMonth)->first();
        $previousMonthData = $monthlyUsages->where('month_year', $previousMonth)->first();

        return response()->json([
            'summary' => [
                'total_months' => $monthlyUsages->count(),
                'total_storage_used' => $bytesToMB($totalStorageUsed),
                'total_files_uploaded' => $totalFilesUploaded,
                'total_ai_operations' => $totalAiOperations,
                'total_models_used' => $totalModelsUsed,
                'avg_storage_per_month' => $bytesToMB($avgStorageUsed),
                'avg_files_per_month' => round($avgFilesUploaded, 1),
                'avg_ai_operations_per_month' => round($avgAiOperations, 1),
            ],
            'trends' => [
                'storage_change' => $previousMonthData ? round((($currentMonthUsage->storage_used - $previousMonthData->storage_used) / $previousMonthData->storage_used) * 100, 1) : 0,
                'files_change' => $previousMonthData ? round((($currentMonthUsage->files_uploaded - $previousMonthData->files_uploaded) / max($previousMonthData->files_uploaded, 1)) * 100, 1) : 0,
                'ai_operations_change' => $previousMonthData ? round((($currentMonthUsage->ai_operations - $previousMonthData->ai_operations) / max($previousMonthData->ai_operations, 1)) * 100, 1) : 0,
            ],
            'usage_history' => $monthlyUsages->map(function ($usage) use ($bytesToMB, $subscription, $calculatePercentage) {
                return [
                    'month_year' => $usage->month_year,
                    'month_name' => \Carbon\Carbon::createFromFormat('Y-m', $usage->month_year)->format('M Y'),
                    'storage_used' => $bytesToMB($usage->storage_used),
                    'storage_limit' => $subscription ? $bytesToMB($subscription->storage_limit) : 1024,
                    'storage_percentage' => $subscription ? $calculatePercentage($usage->storage_used, $subscription->storage_limit) : 0,
                    'files_uploaded' => $usage->files_uploaded,
                    'ai_operations' => $usage->ai_operations,
                    'ai_operations_limit' => $subscription ? $subscription->operation_limit : 1000,
                    'ai_operations_percentage' => $subscription ? $calculatePercentage($usage->ai_operations, $subscription->operation_limit) : 0,
                    'models_used' => $usage->models_used,
                    'models_limit' => $subscription ? $subscription->ai_models_limit : 0,
                    'models_percentage' => $subscription ? $calculatePercentage($usage->models_used, $subscription->ai_models_limit) : 0
                ];
            }),
            'charts_data' => [
                'labels' => $monthlyUsages->pluck('month_year')->map(function ($monthYear) {
                    return \Carbon\Carbon::createFromFormat('Y-m', $monthYear)->format('M Y');
                })->reverse()->values(),
                'storage_data' => $monthlyUsages->pluck('storage_used')->map(function ($bytes) use ($bytesToMB) {
                    return $bytesToMB($bytes);
                })->reverse()->values(),
                'ai_operations_data' => $monthlyUsages->pluck('ai_operations')->reverse()->values(),
                'files_uploaded_data' => $monthlyUsages->pluck('files_uploaded')->reverse()->values(),
            ]
        ]);
    }

    public function getUserUsage(Request $request): JsonResponse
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

        // Get model usage statistics
        $modelUsageStats = $user->getModelUsageStats();

        return response()->json([
            'current_month' => [
                'month_year' => now()->format('Y-m'),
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
            ],
            'model_breakdown' => $modelUsageStats
        ]);
    }
}
