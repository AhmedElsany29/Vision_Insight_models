<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionLimits
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $limitType = 'ai_operations'): Response
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'User not authenticated'
            ], 401);
        }

        $monthlyUsage = $user->getCurrentMonthUsage();
        $subscription = $user->subscription;

        switch ($limitType) {
            case 'storage':
                $currentStorageUsed = $user->used_storage; // Cumulative storage from actual files
                $limit = $subscription ? $subscription->storage_limit : (1024 * 1024 * 1024);
                
                if ($currentStorageUsed >= $limit) {
                    return response()->json([
                        'error' => 'Storage limit exceeded',
                        'message' => 'You have exceeded your storage limit',
                        'current_usage' => round($currentStorageUsed / (1024 * 1024), 1), // MB
                        'limit' => round($limit / (1024 * 1024), 1), // MB
                        'subscription_name' => $subscription ? $subscription->name : 'Free'
                    ], 403);
                }
                break;

            case 'files':
                // File limits have been removed - only storage limits apply
                break;

            case 'ai_operations':
                if ($monthlyUsage->hasExceededAIOperationsLimit()) {
                    return response()->json([
                        'error' => 'AI operations limit exceeded',
                        'message' => 'You have exceeded your monthly AI operations limit',
                        'current_usage' => $monthlyUsage->ai_operations,
                        'limit' => $subscription ? $subscription->operation_limit : 1000,
                        'subscription_name' => $subscription ? $subscription->name : 'Free'
                    ], 403);
                }
                break;

            case 'models':
                if ($monthlyUsage->hasExceededModelLimit()) {
                    return response()->json([
                        'error' => 'Model usage limit exceeded',
                        'message' => 'You have exceeded your monthly model usage limit',
                        'current_usage' => $monthlyUsage->models_used,
                        'limit' => $subscription ? $subscription->ai_models_limit : 5,
                        'subscription_name' => $subscription ? $subscription->name : 'Free'
                    ], 403);
                }
                break;
        }

        return $next($request);
    }
} 