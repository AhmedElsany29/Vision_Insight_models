<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class JwtAuthenticate
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $token = $request->bearerToken();

            if (!$token) {
                Log::warning('JWT Authentication failed: Token not provided.');
                return response()->json([
                    'message' => 'Token not provided'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Authenticate the token
            $user = JWTAuth::setToken($token)->authenticate();

            if (!$user) {
                Log::warning('JWT Authentication failed: User not found.');
                return response()->json([
                    'message' => 'User not found'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Share user info with the request
            $request->merge(['user' => $user]);

        } catch (JWTException $e) {
            Log::error('JWT Authentication Exception', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Unauthorized',
                'error'   => $e->getMessage()
            ], Response::HTTP_UNAUTHORIZED);
        } catch (\Exception $e) {
            Log::error('General error in JWT middleware', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Unexpected error',
                'error'   => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $next($request);
    }
}
