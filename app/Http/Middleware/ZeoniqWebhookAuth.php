<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ZeoniqWebhookAuth
{
    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization');
        $expectedToken = config('services.zeoniq.webhook_token');

        // Check if Authorization header exists
        if (!$authHeader) {
            Log::warning('Zeoniq webhook: Missing Authorization header');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Extract token from Bearer format
        $token = str_replace('Bearer ', '', $authHeader);

        // Validate token
        if ($token !== $expectedToken) {
            Log::warning('Zeoniq webhook: Invalid token provided');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}