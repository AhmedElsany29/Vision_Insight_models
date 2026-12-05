<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Routing\Controller;
use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
{
    public function __construct()
    {
        $this->middleware('jwt.auth');
        $this->middleware('role:user');
    }

    /**
     * List all available subscription plans
     */
    public function index(Request $request): JsonResponse
    {
        $plans = Subscription::all()->map(function ($plan) {
            return [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'storage_limit' => round($plan->storage_limit / (1024 * 1024), 1), // Convert to MB
                'operation_limit' => $plan->operation_limit,
                'description' => $plan->description,
                'features' => $plan->features,
                'is_free' => $plan->is_free,
                'created_at' => $plan->created_at,
                'updated_at' => $plan->updated_at,
            ];
        });
        
        return response()->json($plans);
    }

    /**
     * Update the authenticated user's subscription
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'subscription_id' => 'required|exists:subscriptions,id',
        ]);

        $user = $request->user();
        $user->subscription_id = $request->subscription_id;
        $user->subscription_start_date = now();
        $user->save();

        return response()->json([
            'message' => 'Subscription updated successfully!', 
            'subscription_id' => $user->subscription_id
        ]);
    }

    /**
     * Remove the authenticated user from their subscription (set to Free)
     */
    public function removeUserFromSubscription(Request $request): JsonResponse
    {
        $user = $request->user();
        $freePlan = Subscription::getFree();
        
        if (!$freePlan) {
            return response()->json(['error' => 'Free plan not found'], 404);
        }
        
        $user->subscription_id = $freePlan->id;
        $user->save();

        return response()->json([
            'message' => 'User removed from subscription and set to Free plan', 
            'subscription_id' => $user->subscription_id
        ]);
    }

    /**
     * Get the current user's subscription details
     */
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = $user->subscription;
        if (!$subscription) {
            return response()->json([
                'subscription' => null,
                'is_free' => true,
            ]);
        }
        return response()->json([
            'subscription' => [
                'id' => $subscription->id,
                'name' => $subscription->name,
                'price' => $subscription->price,
                'storage_limit' => round($subscription->storage_limit / (1024 * 1024), 1),
                'operation_limit' => $subscription->operation_limit,
                'description' => $subscription->description,
                'features' => $subscription->features,
                'is_free' => $subscription->is_free,
                'created_at' => $subscription->created_at,
                'updated_at' => $subscription->updated_at,
            ],
            'is_free' => $subscription->is_free,
        ]);
    }

    /**
     * Cancel the current user's subscription (downgrade to free)
     */
    public function cancel(Request $request): JsonResponse
    {
        $user = $request->user();
        $freePlan = Subscription::getFree();
        if (!$freePlan) {
            return response()->json(['error' => 'Free plan not found'], 404);
        }
        $user->subscription_id = $freePlan->id;
        $user->subscription_start_date = now();
        $user->save();
        return response()->json([
            'message' => 'Subscription cancelled. You are now on the Free plan.',
            'subscription_id' => $freePlan->id,
            'subscription_name' => $freePlan->name,
            'is_free' => true
        ]);
    }
}