<?php

namespace App\Helpers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Illuminate\Support\Facades\Config;
use Exception;
use Illuminate\Support\Facades\Log;

class JwtHelper
{
    public static function generateToken($data)
    {
        $payload = [
            'iss' => "laminar-koppiku", // Issuer of the token
            'user_id' => $data['id'], // Subject of the token (user ID)
            'iat' => time(), // Issued at time
            'exp' => time() + (Config::get('services.jwt.ttl') * 60 * 48), // Expiration time: Default 60 min * 48 = 48 hours (2 days)
            // 'exp' => time() + 60 * 5, // Expiration time: 5 minutes
        ];

        return JWT::encode($payload, Config::get('services.jwt.secret'), 'HS256');
    }

    public static function validateToken($token)
    {
        try {
            return JWT::decode($token, new Key(Config::get('services.jwt.secret'), 'HS256'));
        } catch (ExpiredException $e) {
            // Token is expired but was valid
            throw new ExpiredException('Token has expired but valid');
        } catch (\Exception $e) {
            // Token is invalid
            throw new \Exception('Invalid token');
        }
    }

    //create route to refresh expired token
    public static function refreshExpiredToken($token)
    {
        try {
            $decoded = JWT::decode($token, new Key(Config::get('services.jwt.secret'), 'HS256'));
            $user_id = $decoded->user_id;
            $newToken = self::generateToken(['id' => $user_id]);
            return ['token' => $newToken, 'user_id' => $user_id ,'status' => 200];
        } catch (ExpiredException $e) {
            // If token is expired, still decode it and generate new one
            Log::info('line 50');
            Log::error($e->getMessage());

            $tks = explode('.', $token);
            if (count($tks) != 3) {
                return ['status' => 401, 'message' => 'Invalid token format'];
                // throw new \Exception('Invalid token format');
            }
            $payload = json_decode(base64_decode($tks[1]));

            $newToken = self::generateToken(['id' => $payload->user_id]);
            $user_id = $payload->user_id;

            return ['token' => $newToken, 'user_id' => $user_id, 'status' => 200];
        } catch (\Exception $e) {
            //return invalid    
            //log error
            // log line number
            //log info
            Log::info('line 66');
            Log::error($e->getMessage());
            return ['status' => 401, 'message' => 'Invalid token'];
        }
    }
}
