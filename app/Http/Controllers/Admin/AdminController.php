<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function __construct()
    {
        // Middleware is handled at the route level in web.php
    }

    /**
     * Display a listing of all admin users
     */
    public function index()
    {
        $admins = User::where('role', 'admin')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('admin.admins.index', compact('admins'));
    }

    /**
     * Show the form for creating a new admin
     */
    public function create()
    {
        return view('admin.admins.create');
    }

    /**
     * Store a newly created admin
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $adminData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'admin',
        ];

        // Handle email verification
        if ($request->has('email_verified') && $request->email_verified) {
            $adminData['email_verified_at'] = now();
        }

        $admin = User::create($adminData);

        return redirect()->route('admin.admins.index')
            ->with('success', 'Admin created successfully!');
    }

    /**
     * Show the form for editing the specified admin
     */
    public function edit(User $admin)
    {
        if ($admin->role !== 'admin') {
            return redirect()->route('admin.admins.index')
                ->with('error', 'User is not an admin.');
        }

        return view('admin.admins.edit', compact('admin'));
    }

    /**
     * Update the specified admin
     */
    public function update(Request $request, User $admin)
    {
        if ($admin->role !== 'admin') {
            return redirect()->route('admin.admins.index')
                ->with('error', 'User is not an admin.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $admin->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $admin->name = $request->name;
        $admin->email = $request->email;
        
        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
        }

        $admin->save();

        return redirect()->route('admin.admins.index')
            ->with('success', 'Admin updated successfully!');
    }

    /**
     * Remove the specified admin
     */
    public function destroy(User $admin)
    {
        if ($admin->role !== 'admin') {
            return redirect()->route('admin.admins.index')
                ->with('error', 'User is not an admin.');
        }

        // Prevent deleting the last admin
        $adminCount = User::where('role', 'admin')->count();
        if ($adminCount <= 1) {
            return redirect()->route('admin.admins.index')
                ->with('error', 'Cannot delete the last admin user.');
        }

        $admin->delete();

        return redirect()->route('admin.admins.index')
            ->with('success', 'Admin deleted successfully!');
    }

    /**
     * Demote admin to user
     */
    public function demoteToUser(User $admin)
    {
        if ($admin->role !== 'admin') {
            return redirect()->route('admin.admins.index')
                ->with('error', 'User is not an admin.');
        }

        // Prevent demoting the last admin
        $adminCount = User::where('role', 'admin')->count();
        if ($adminCount <= 1) {
            return redirect()->route('admin.admins.index')
                ->with('error', 'Cannot demote the last admin user.');
        }

        $admin->role = 'user';
        $admin->save();

        return redirect()->route('admin.admins.index')
            ->with('success', 'Admin demoted to user successfully!');
    }
} 