<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function __construct()
    {
        // Middleware is handled at the route level in web.php
    }

    /**
     * Display a listing of all users (non-admin)
     */
    public function index()
    {
        $users = User::where('role', '!=', 'admin')
            ->with('subscription')
            ->orderBy('created_at', 'desc')
            ->get();
        
        $subscriptions = Subscription::all();
        
        return view('admin.users.index', compact('users', 'subscriptions'));
    }

    /**
     * Show the form for creating a new user
     */
    public function create()
    {
        $subscriptions = Subscription::all();
        return view('admin.users.create', compact('subscriptions'));
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:user,admin',
            'subscription_id' => 'required|exists:subscriptions,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Ensure user has a subscription (fallback to free plan if needed)
        $subscriptionId = $request->subscription_id;
        if (!$subscriptionId) {
            $freePlan = Subscription::where('is_free', true)->first();
            if ($freePlan) {
                $subscriptionId = $freePlan->id;
            } else {
                return redirect()->back()
                    ->withErrors(['subscription_id' => 'No free plan available. Please create a free subscription plan first.'])
                    ->withInput();
            }
        }

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'subscription_id' => $subscriptionId,
            'subscription_start_date' => now(),
        ];

        // Handle email verification
        if ($request->has('email_verified') && $request->email_verified) {
            $userData['email_verified_at'] = now();
        }

        $user = User::create($userData);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully!');
    }

    /**
     * Show the form for editing the specified user
     */
    public function edit(User $user)
    {
        $subscriptions = Subscription::all();
        return view('admin.users.edit', compact('user', 'subscriptions'));
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|in:user,admin',
            'subscription_id' => 'required|exists:subscriptions,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Ensure user has a subscription (fallback to free plan if needed)
        $subscriptionId = $request->subscription_id;
        if (!$subscriptionId) {
            $freePlan = Subscription::where('is_free', true)->first();
            if ($freePlan) {
                $subscriptionId = $freePlan->id;
            } else {
                return redirect()->back()
                    ->withErrors(['subscription_id' => 'No free plan available. Please create a free subscription plan first.'])
                    ->withInput();
            }
        }

        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        if ($subscriptionId != $user->subscription_id) {
            $user->subscription_id = $subscriptionId;
            $user->subscription_start_date = now();
        }

        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully!');
    }

    /**
     * Remove the specified user
     */
    public function destroy(User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index')
                ->with('error', 'Cannot delete admin users from this page.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully!');
    }

    /**
     * Update user subscription
     */
    public function updateSubscription(Request $request, User $user)
    {
        $request->validate([
            'subscription_id' => 'required|exists:subscriptions,id',
        ]);

        $user->subscription_id = $request->subscription_id;
        $user->subscription_start_date = now();
        $user->save();

        return redirect()->back()
            ->with('success', 'User subscription updated successfully');
    }

    /**
     * Set user to free plan
     */
    public function setToFree(User $user)
    {
        $freePlan = Subscription::where('is_free', true)->first();
        if (!$freePlan) {
            return redirect()->back()
                ->with('error', 'Free plan not found');
        }

        $user->subscription_id = $freePlan->id;
        $user->subscription_start_date = now();
        $user->save();

        return redirect()->back()
            ->with('success', 'User set to Free plan successfully');
    }

    /**
     * Show the analytics/preview page for the specified user
     */
    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }
} 