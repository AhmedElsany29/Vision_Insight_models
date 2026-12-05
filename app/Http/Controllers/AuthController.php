<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cookie;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use Symfony\Component\HttpFoundation\Response;


class AuthController extends Controller
{

   public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        DB::beginTransaction();
         $freeSubscription = Subscription::getFree();

        try {
            $hash = Hash::make($data['password']);

            // Handle avatar upload if present
            $avatarPath = null;
            if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
                $avatarPath = $request->file('avatar')->store('avatars', 'public'); // stored in storage/app/public/avatars
            }

            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => $hash,
                'avatar'   => $avatarPath, 
                'subscription_id' => $freeSubscription?->id,
                'subscription_start_date' => now(),
            ]);

            // Generate JWT tokens
            $accessToken = JWTAuth::claims([
                'sub'   => $user->id,
                'email' => $user->email,
            ])->fromUser($user);

            $user->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Registration failed',
                'error'   => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'access_token'  => $accessToken,
            'user'          => $user->only(['id', 'name', 'email', 'avatar']),
            'subscription_name' => $freeSubscription?->name ?? 'Free',
            'is_free' => $freeSubscription?->is_free ?? true,
        ], Response::HTTP_CREATED);
    }
    
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email or password is wrong',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $accessToken  = JWTAuth::claims([
                'sub' =>$user->id,
                'email'=>$user->email,
            ])->fromUser($user);        

        return response()->json([
            'access_token'  => $accessToken,
            'user'          => $user->only(['id', 'name', 'email']),
        ]);
    }
    
    public function logout(Request $request): JsonResponse
    {
        // Clear the JWT cookie if present
        if ($request->cookies->has('jwt_token')) {
            // Queue a forget-cookie header
            Cookie::queue(Cookie::forget('jwt_token'));

            return response()->json([
                'message' => 'You are logged out'
            ]);
        }

        return response()->json([
            'message' => 'Logout failed, try again!'
        ], Response::HTTP_BAD_REQUEST);
    }

}
