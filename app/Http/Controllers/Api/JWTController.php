<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\JwtHelper;

class JWTController extends Controller
{
    public function refreshToken(Request $request)
    {
        $token = $request->input('token');
        $newToken = JwtHelper::refreshExpiredToken($token);

        //check if invalid token
        if ($newToken['status'] == 401) {
            return response()->json([
                'status' => 401,
                'message' => $newToken['message'],
            ], 401);
        }
        
        if ($newToken['status'] == 200) {
            return response()->json([
                'status' => 200,
                'message' => 'Token refreshed successfully',
                'data' => [
                    'token' => $newToken['token'],
                    'customer_id' => $newToken['user_id'],
                ],
            ], 200);
        }
    }

    public function getToken(Request $request, $user_id)
    {
        //get token
        $token_header = $request->header('Authorization');
        $token_get = str_replace('Bearer ', '', $token_header);
        
        $token_get = base64_encode($token_get);

        if($token_get == 'UEBzc3dvcmQx'){

            $token = JwtHelper::generateToken(['id' => $user_id]);
            return response()->json([
                'status' => 200,
                'message' => 'Token generated successfully',
                'data' => [
                    'token' => $token,
                ],
            ], 200);
        }
        else{
            return response()->json([
                'status' => 401,
                'message' => 'Invalid token password',
            ], 401);
        }
        
    }
}
