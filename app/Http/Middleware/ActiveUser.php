<?php

// Middleware Definitions
// app/Http/Middleware/ActiveUser.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && auth()->user()->status !== 'active') {
            auth()->user()->currentAccessToken()->delete();
            
            return response()->json([
                'success' => false,
                'message' => 'Account suspended. Please contact support.'
            ], 403);
        }

        return $next($request);
    }
}