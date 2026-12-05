<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Subscription;
use App\Models\AiModel;
use App\Models\File;
use App\Models\MonthlyUsage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __construct()
    {
        // Middleware is handled at the route level in web.php
    }

    /**
     * Display the admin dashboard
     */
    public function index()
    {
        try {
            // Basic statistics with error handling
            $stats = [
                'total_users' => User::where('role', 'user')->count() ?? 0,
                'total_admins' => User::where('role', 'admin')->count() ?? 0,
                'total_subscriptions' => Subscription::count() ?? 0,
                'total_ai_models' => AiModel::count() ?? 0,
                'active_ai_models' => AiModel::where('status', 'running')->count() ?? 0,
                'total_files' => File::count() ?? 0,
                'total_storage_used' => File::sum('size_in_bytes') ?? 0,
                'new_users_this_month' => User::where('created_at', '>=', Carbon::now()->startOfMonth())->count() ?? 0,
                'new_users_last_month' => User::whereBetween('created_at', [
                    Carbon::now()->subMonth()->startOfMonth(), 
                    Carbon::now()->subMonth()->endOfMonth()
                ])->count() ?? 0,
                'total_ai_operations' => MonthlyUsage::sum('ai_operations') ?? 0,
                'ai_operations_this_month' => MonthlyUsage::where('month_year', Carbon::now()->format('Y-m'))->sum('ai_operations') ?? 0,
            ];
            
            // Simple chart data
            $chartData = [
                'userGrowth' => [],
                'storageUsage' => [],
                'aiOperations' => [],
                'subscriptionDistribution' => [],
            ];
            
            // Simple recent activity
            $recentActivity = [
                'recentUsers' => User::with('subscription')->orderBy('created_at', 'desc')->take(5)->get() ?? collect(),
                'recentFiles' => File::with('user')->orderBy('created_at', 'desc')->take(5)->get() ?? collect(),
            ];
            
            // Simple top users
            $topUsers = User::with('subscription')->take(10)->get() ?? collect();
            
            // Simple subscription stats
            $subscriptionStats = collect();
            
            return view('admin.dashboard', compact(
                'stats', 
                'chartData', 
                'recentActivity', 
                'topUsers', 
                'subscriptionStats'
            ));
        } catch (\Exception $e) {
            // Return a simple error page for debugging
            return response()->json([
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    /**
     * Simple test method for debugging
     */
    public function test()
    {
        return response()->json(['message' => 'Dashboard controller is working!']);
    }

    /**
     * Get basic statistics
     */
    private function getBasicStats()
    {
        $now = Carbon::now();
        $lastMonth = $now->copy()->subMonth();
        
        return [
            'total_users' => User::where('role', 'user')->count(),
            'total_admins' => User::where('role', 'admin')->count(),
            'total_subscriptions' => Subscription::count(),
            'total_ai_models' => AiModel::count(),
            'active_ai_models' => AiModel::where('status', 'running')->count(),
            'total_files' => File::count(),
            'total_storage_used' => File::sum('size_in_bytes'),
            'new_users_this_month' => User::where('created_at', '>=', $now->startOfMonth())->count(),
            'new_users_last_month' => User::whereBetween('created_at', [
                $lastMonth->startOfMonth(), 
                $lastMonth->endOfMonth()
            ])->count(),
            'total_ai_operations' => MonthlyUsage::sum('ai_operations'),
            'ai_operations_this_month' => MonthlyUsage::where('month_year', $now->format('Y-m'))->sum('ai_operations'),
        ];
    }

    /**
     * Get chart data
     */
    private function getChartData()
    {
        $now = Carbon::now();
        
        // User growth over last 6 months
        $userGrowth = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $startOfMonth = $date->copy()->startOfMonth();
            $endOfMonth = $date->copy()->endOfMonth();
            
            $userGrowth[] = [
                'month' => $date->format('M Y'),
                'users' => User::whereBetween('created_at', [$startOfMonth, $endOfMonth])->count(),
                'admins' => User::where('role', 'admin')->whereBetween('created_at', [$startOfMonth, $endOfMonth])->count(),
            ];
        }

        // Storage usage over last 6 months
        $storageUsage = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $monthYear = $date->format('Y-m');
            
            $storageUsage[] = [
                'month' => $date->format('M Y'),
                'storage' => MonthlyUsage::where('month_year', $monthYear)->sum('storage_used') / (1024 * 1024), // Convert to MB
            ];
        }

        // AI operations over last 6 months
        $aiOperations = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $monthYear = $date->format('Y-m');
            
            $aiOperations[] = [
                'month' => $date->format('M Y'),
                'operations' => MonthlyUsage::where('month_year', $monthYear)->sum('ai_operations'),
            ];
        }

        // Subscription distribution
        $subscriptionDistribution = Subscription::withCount('users')->get()->map(function ($subscription) {
            return [
                'name' => $subscription->name,
                'users' => $subscription->users_count,
                'is_free' => $subscription->is_free,
            ];
        });

        return [
            'userGrowth' => $userGrowth,
            'storageUsage' => $storageUsage,
            'aiOperations' => $aiOperations,
            'subscriptionDistribution' => $subscriptionDistribution,
        ];
    }

    /**
     * Get recent activity
     */
    private function getRecentActivity()
    {
        $recentUsers = User::with('subscription')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $recentFiles = File::with('user')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return [
            'recentUsers' => $recentUsers,
            'recentFiles' => $recentFiles,
        ];
    }

    /**
     * Get top users by usage
     */
    private function getTopUsers()
    {
        return User::with('subscription')
            ->withSum('files', 'size_in_bytes')
            ->withCount('files')
            ->orderBy('files_sum_size_in_bytes', 'desc')
            ->take(10)
            ->get();
    }

    /**
     * Get subscription statistics
     */
    private function getSubscriptionStats()
    {
        $subscriptions = Subscription::withCount('users')->get();
        
        $totalUsers = $subscriptions->sum('users_count');
        
        return $subscriptions->map(function ($subscription) use ($totalUsers) {
            $percentage = $totalUsers > 0 ? ($subscription->users_count / $totalUsers) * 100 : 0;
            
            return [
                'name' => $subscription->name,
                'users' => $subscription->users_count,
                'percentage' => round($percentage, 1),
                'is_free' => $subscription->is_free,
                'price' => $subscription->price,
            ];
        });
    }
} 