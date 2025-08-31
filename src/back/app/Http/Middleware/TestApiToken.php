<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TestApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $testToken = "test_token_123456789";
        
        if ($request->bearerToken() !== $testToken) {
            return response()->json([
                'message' => 'Unauthorized. Please use the test token.',
                'test_token' => $testToken
            ], 401);
        }

        return $next($request);
    }
} 