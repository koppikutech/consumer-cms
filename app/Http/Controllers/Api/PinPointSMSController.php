<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Services\WhatsAppService;
use App\Http\Services\AdvocadoService;
use App\Http\Services\PinpointService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Models\OTPLogin;
use App\Helpers\JwtHelper;
use App\Models\Customer;
use Illuminate\Support\Facades\Validator;

class PinPointSMSController extends Controller
{
    protected $whatsappService;

    public function __construct(WhatsAppService $whatsappService, AdvocadoService $advocadoService, PinpointService $pinpointService)
    {
        $this->whatsappService = $whatsappService;
        $this->advocadoService = $advocadoService;
        $this->pinpointService = $pinpointService;
    }

    public function getOtp(Request $request)
    {
        // Validate the input
        $validator = Validator::make($request->all(), [
            'number' => 'required|regex:/^[0-9]{8,15}$/', // 8 to 15 digits for phone number
            'country_code' => 'required|regex:/^\d{1,4}$/', // 1 to 4 digits for country code, without '+'
        ], [
            'number.required' => 'please input valid phone number',
            'number.regex' => 'please input valid phone number',
            'country_code.required' => 'please input valid country code',
            'country_code.regex' => 'please input valid country code',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 400);
        }
    
        $to = $request->input('number');
        $country_code = $request->input('country_code');
        $otp = otpGenerator();
        $expire_min = 1;
    
        \Log::info($to);
        \Log::info($country_code);
    
        // Check if the phone number already exists in the database
        $existingEntry = OTPLogin::where('phone_number', $to)->first();
    
        if ($existingEntry) {
            $existingEntry->update([
                'otp_code' => $otp,
                'country_code' => $country_code,
                'expires_at' => now()->addMinutes($expire_min),
            ]);
        } else {
            OTPLogin::create([
                'phone_number' => $to,
                'otp_code' => $otp,
                'country_code' => $country_code,
                'expires_at' => now()->addMinutes($expire_min),
            ]);
        }
    
        // Concatenate the country code and phone number
        $phone_num = "{$country_code}{$to}";
    
        \Log::info($phone_num);
    

        // Send OTP using AWS Pinpoint service SMS
        $message = "Your Koppiku OTP is: {$otp}";
        $response = $this->pinpointService->sendSMS($phone_num, $message);

        \Log::info($response);
    
        if ($response == 'SUCCESSFUL') {
            \Log::info('success');
            return response()->json([
                'status' => 200,
                'message' => 'OTP Sent',
                'data' => [
                    'min_expire' => $expire_min,
                ],
            ], 200);
        } else {
         \Log::info('faield');
            // \Log::info('response', $response);
            return response()->json([
                'status' => 404,
                'message' => 'Something went wrong',
                'data' => null,
            ], 404);
        }
    }
}
