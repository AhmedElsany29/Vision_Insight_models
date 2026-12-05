<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Subscription;
use App\Models\AiModel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends Controller
{
    public function __construct()
    {
        // Middleware is handled at the route level in web.php
    }

    /**
     * Display a listing of subscriptions
     */
    public function index()
    {
        $subscriptions = Subscription::with('aiModels')->get();
        $aiModels = AiModel::all();
        return view('admin.subscriptions.index', compact('subscriptions', 'aiModels'));
    }

    /**
     * Show the form for creating a new subscription
     */
    public function create()
    {
        $aiModels = AiModel::all();
        return view('admin.subscriptions.create', compact('aiModels'));
    }

    /**
     * Store a newly created subscription
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'storage_limit' => 'required|numeric|min:0',
            'ai_models' => 'array',
            'ai_models.*' => 'exists:ai_models,id',
            'operation_limit' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'is_free' => 'boolean',
        ]);

        // Convert GB to bytes for storage
        $storageLimit = $request->storage_limit == 0 ? 0 : $request->storage_limit * 1024 * 1024 * 1024;

        // Check if this is a free plan and handle existing free plan
        if ($request->is_free) {
            $existingFree = Subscription::where('is_free', true)->first();
            if ($existingFree) {
                // Switch all users from old free plan to new free plan
                $usersToSwitch = $existingFree->users()->count();
                $existingFree->users()->update([
                    'subscription_id' => null, // Will be set to new plan after creation
                    'subscription_start_date' => now()
                ]);
                
                // Mark old plan as non-free
                $existingFree->update(['is_free' => false]);
                
                session()->flash('info', "Switched {$usersToSwitch} users from old free plan to new free plan.");
            }
        }

        $subscription = Subscription::create([
            'name' => $request->name,
            'price' => $request->price,
            'storage_limit' => $storageLimit,
            'operation_limit' => $request->operation_limit,
            'description' => $request->description,
            'features' => $request->features,
            'is_free' => $request->boolean('is_free'),
        ]);

        // Attach selected AI models
        if ($request->has('ai_models')) {
            $subscription->aiModels()->attach($request->ai_models);
        }

        // If this is a free plan, assign all users without subscription to it
        if ($subscription->is_free) {
            $usersWithoutSubscription = User::whereNull('subscription_id')->count();
            User::whereNull('subscription_id')->update([
                'subscription_id' => $subscription->id,
                'subscription_start_date' => now()
            ]);
            
            if ($usersWithoutSubscription > 0) {
                session()->flash('info', "Assigned {$usersWithoutSubscription} users without subscription to the new free plan.");
            }
        }

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription created successfully!');
    }

    /**
     * Display the specified subscription
     */
    public function show(Subscription $subscription)
    {
        $users = $subscription->users()->with('subscription')->get();
        $aiModels = $subscription->aiModels()->get();
        return view('admin.subscriptions.show', compact('subscription', 'users', 'aiModels'));
    }

    /**
     * Show the form for editing the specified subscription
     */
    public function edit(Subscription $subscription)
    {
        $aiModels = AiModel::all();
        $selectedModels = $subscription->aiModels->pluck('id')->toArray();
        return view('admin.subscriptions.edit', compact('subscription', 'aiModels', 'selectedModels'));
    }

    /**
     * Update the specified subscription
     */
    public function update(Request $request, Subscription $subscription)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'storage_limit' => 'required|numeric|min:0',
            'ai_models' => 'array',
            'ai_models.*' => 'exists:ai_models,id',
            'operation_limit' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'is_free' => 'boolean',
        ]);

        // Convert GB to bytes for storage
        $storageLimit = $request->storage_limit == 0 ? 0 : $request->storage_limit * 1024 * 1024 * 1024;

        // Check if this is being set as a free plan and handle existing free plan
        if ($request->is_free && !$subscription->is_free) {
            $existingFree = Subscription::where('is_free', true)->where('id', '!=', $subscription->id)->first();
            if ($existingFree) {
                // Switch all users from old free plan to new free plan
                $usersToSwitch = $existingFree->users()->count();
                $existingFree->users()->update([
                    'subscription_id' => $subscription->id,
                    'subscription_start_date' => now()
                ]);
                
                // Mark old plan as non-free
                $existingFree->update(['is_free' => false]);
                
                session()->flash('info', "Switched {$usersToSwitch} users from old free plan to this plan.");
            }
            
            // Assign all users without subscription to this free plan
            $usersWithoutSubscription = User::whereNull('subscription_id')->count();
            User::whereNull('subscription_id')->update([
                'subscription_id' => $subscription->id,
                'subscription_start_date' => now()
            ]);
            
            if ($usersWithoutSubscription > 0) {
                session()->flash('info', "Assigned {$usersWithoutSubscription} users without subscription to this free plan.");
            }
        }

        $subscription->update([
            'name' => $request->name,
            'price' => $request->price,
            'storage_limit' => $storageLimit,
            'operation_limit' => $request->operation_limit,
            'description' => $request->description,
            'features' => $request->features,
            'is_free' => $request->boolean('is_free'),
        ]);

        // Sync AI models
        $subscription->aiModels()->sync($request->ai_models ?? []);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription updated successfully!');
    }

    /**
     * Remove the specified subscription
     */
    public function destroy(Subscription $subscription)
    {
        // Prevent deletion of free plans
        if ($subscription->is_free) {
            return redirect()->route('admin.subscriptions.index')
                ->with('error', 'Cannot delete the free plan. It is the default plan for users.');
        }

        // Check if any users are using this subscription
        if ($subscription->users()->count() > 0) {
            return redirect()->route('admin.subscriptions.index')
                ->with('error', 'Cannot delete subscription that has active users. Please reassign users first.');
        }

        $subscription->delete();

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription deleted successfully!');
    }
} 