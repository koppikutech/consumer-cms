<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Helpers\JwtHelper;
use Firebase\JWT\ExpiredException;
use App\Models\Customer;
use Illuminate\Support\Facades\Log;

class JwtAuth
{
    public function handle(Request $request, Closure $next)
    {
        // Case 1: No token provided - User has to log in
        $authHeader = $request->header('Authorization');
        if (!$authHeader) {
            return response()->json([
                'status' => 401,
                'message' => 'No token provided - Please login',
                'data' => null
            ], 401);
        }

        $token = str_replace('Bearer ', '', $authHeader);

        try {
            // Validate the token
            $decoded = JwtHelper::validateToken($token);
            $request->attributes->add(['user' => (object) $decoded]);

            //check if customer is active
            $customer = Customer::where('id', $decoded->user_id)->first();
            if ($customer->is_active == 0) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Account has been suspended',
                    'data' => null
                ], 401);
            }

            return $next($request);

        } catch (ExpiredException $e) {
            return $next($request);

            // Case 3: Token is expired but was valid - Refresh token
            // try {
            //     $newToken = JwtHelper::refreshExpiredToken($token);
            //     //  return ['token' => $newToken, 'user_id' => $user_id ,'status' => 200];
            //     return response()->json([
            //         'status' => 401,
            //         'message' => 'Token refreshed',
            //         'data' => [
            //             'token' => $newToken['token'],
            //             'customer_id' => $newToken['user_id']
            //         ]
            //     ], 401);
            // } catch (\Exception $e) {
            // Log::info('line 59 auth middleware');
            // //log api endpoint
            // Log::info($request->url());
            // //log header token from $request
            // Log::info($request->header('Authorization'));
            // Log::error($e->getMessage());
            // return response()->json([
            //     'status' => 401,
            //     'message' => 'Invalid token - Please login',
            //     'data' => null
            // ], 401);
            // }
        } catch (\Exception $e) {
            // Case 2: Token is invalid - User has to log in
            Log::info('line 69 auth middleware');
            Log::error($e->getMessage());
            return response()->json([
                'status' => 401,
                'message' => 'Unauthorized - Invalid token - Please login',
                'data' => null
            ], 401);
        }
    }
}