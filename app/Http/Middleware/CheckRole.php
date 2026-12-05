<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user(); 

        if (! $user || ! in_array($user->role, $roles)) {
            // Check if this is an API request
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Forbidden: You don\'t have the required role(s)'
                ], Response::HTTP_FORBIDDEN);
            }
            
            // For web requests, redirect to login
            return redirect()->route('login')->withErrors([
                'email' => 'Access denied. You don\'t have the required role(s).'
            ]);
        }

        return $next($request);
    }
}
