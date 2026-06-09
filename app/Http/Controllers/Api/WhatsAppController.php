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
use Illuminate\Http\JsonResponse;

class WhatsAppController extends Controller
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
    
        // Send OTP using WhatsApp service
        $response = $this->whatsappService->sendOtp($phone_num, $otp);

        \Log::info($response);
    
        if (isset($response['messages'][0]['message_status']) && $response['messages'][0]['message_status'] === 'accepted') {
            return response()->json([
                'status' => 200,
                'message' => 'OTP Sent',
                'data' => [
                    'min_expire' => $expire_min,
                ],
            ], 200);
        } else {
            \Log::info('response', $response);
            return response()->json([
                'status' => 404,
                'message' => 'Something went wrong',
                'data' => null,
            ], 404);
        }
    }
    
    public function validateOtp(Request $request)
    {
        // Validate the input
        $validator = Validator::make($request->all(), [
            'number' => 'required|regex:/^[0-9]{8,15}$/', // 8 to 15 digits for phone number
            'country_code' => 'required|regex:/^\d{1,4}$/', // 1 to 4 digits for country code, without '+'
            'whatsapp_otp' => 'required|digits:4', // Adjust OTP length as needed
        ], [
            'number.required' => 'please input valid phone number',
            'number.regex' => 'please input valid phone number',
            'country_code.required' => 'please input valid country code',
            'country_code.regex' => 'please input valid country code',
            'whatsapp_otp.required' => 'please input valid OTP',
            'whatsapp_otp.digits' => 'please input valid OTP',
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
        $otp = $request->input('whatsapp_otp');
    
        // Retrieve the stored OTP from the database
        $storedOtpEntry = OTPLogin::where('phone_number', $to)
        ->where('otp_code', $otp)
        ->where('expires_at', '>', now())
        ->first();

        //check id customer is active
        $customer = Customer::where('mobile_no', $to)->where('country_code', $country_code)->first();

        //if exists and is_active is 0
        if ($customer && $customer->is_active == 0) {
            return response()->json([
                'status' => 400,
                'message' => 'Account has been suspended',
                'data' => null,
            ], 400);
        }
    
        if ($storedOtpEntry) {

            // Advocado Start
                $advocadoResponse = $this->advocadoService->getToken();
                $advocadoToken = $advocadoResponse['access_token']['value'];
                $advocado_country_code = $country_code;
                $advocado_phone_number = $to;

                // Check if advocado user exists
                $checkAdvocadoUser = $this->advocadoService->getCustomerDataByNumber([
                    'countryCode'   => $advocado_country_code,
                    'mobileNo'  =>  $advocado_phone_number,
                    'token' => $advocadoToken
                ]);

                
                // Check if user exiss
                if ($checkAdvocadoUser['code'] == 200) {
                    // Advocado's Customer Data = $checkAdvocadoUser
                    \Log::info('checkAdvocadoUser');
                    \Log::info($checkAdvocadoUser);

                    $campaignID = config('app.env') == 'production' 
                    ? 'e35634f8-ca46-4392-a3bf-d5404fef68c9'  // Production loyalty campaign ID
                    : '69045ba2-f310-40cd-a110-a665a956b16e'; // Staging loyalty campaign ID

                    $points = 0;
                    if (isset($checkAdvocadoUser['data']['campaignBalances'])) {
                        foreach ($checkAdvocadoUser['data']['campaignBalances'] as $campaign) {
                            if ($campaign['campaignId'] === $campaignID && $campaign['campaignType'] === 'loyalty') {
                                $points = $campaign['points'];
                                break;
                            }
                        }
                    }
                    $points = $points * 100;
                  
                    $check_user = Customer::where('country_code', $advocado_country_code)->where('mobile_no', $advocado_phone_number)->first();
                    $customer_id = '';
                    $customer_email = '';
                    $customer_first_name = '';
                    $customer_last_name = '';
                    $customer_date_of_birth = '';

                    if (isset($check_user)) {
                        \Log::info('Customer: ' . json_encode($check_user));

                        $customer_id = $check_user->id;
                        $customer_email = $check_user->email;
                        $customer_first_name = $check_user->first_name;
                        $customer_last_name = $check_user->last_name;
                        

                    } else {
                       $customer_create = Customer::create([
                            'crm_id'  =>  !empty($checkAdvocadoUser['data']['id'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['id'] ?? '') ? $checkAdvocadoUser['data']['id'] : '',
                            'mobile_no'  =>  !empty($checkAdvocadoUser['data']['phoneNumber'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['phoneNumber'] ?? '') ? $checkAdvocadoUser['data']['phoneNumber'] : '',
                            'country_code'  =>  !empty($checkAdvocadoUser['data']['countryCallingCode'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['countryCallingCode'] ?? '') ? $checkAdvocadoUser['data']['countryCallingCode'] : '',
                            'first_name'  =>  !empty($checkAdvocadoUser['data']['firstName'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['firstName'] ?? '') ? $checkAdvocadoUser['data']['firstName'] : '',
                            'last_name'  =>  !empty($checkAdvocadoUser['data']['lastName'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['lastName'] ?? '') ? $checkAdvocadoUser['data']['lastName'] : '',
                            'email'  =>  !empty($checkAdvocadoUser['data']['email'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['email'] ?? '') ? $checkAdvocadoUser['data']['email'] : '', 
                            'date_of_birth'  =>  !empty($checkAdvocadoUser['data']['dateOfBirth'] ?? '') && !preg_match('/^\*+$/', $checkAdvocadoUser['data']['dateOfBirth'] ?? '') ? $checkAdvocadoUser['data']['dateOfBirth'] : '',
                            'cashback_reward_points' => $points
                        ]);

                        $customer_id = $customer_create->id;
                        $customer_email = $customer_create->email;
                        $customer_first_name = $customer_create->first_name;
                        $customer_last_name = $customer_create->last_name;
                        
                    }
                 
                    // Update Customer PDPA
                    $update_customer_pdpa = $this->advocadoService->updateCustomerPdpa([
                        'countryCallingCode' => $advocado_country_code,
                        'phoneNumber' => $advocado_phone_number,
                        'pdpa' => 1,
                        'token' =>  $advocadoToken
                    ]);

                    \Log::info('Advocado user already exists!');
                    
                } else {
                
                    // Create Customer in Advocado
                    $stored_customer = $this->advocadoService->storeCustomerData([
                        'countryCallingCode' => $advocado_country_code,
                        'phoneNumber' => $advocado_phone_number,
                        'pin' => 8888,
                        'token' =>  $advocadoToken
                    ]);

                    // Update Customer PDPA

                    $update_customer_pdpa = $this->advocadoService->updateCustomerPdpa([
                        'countryCallingCode' => $advocado_country_code,
                        'phoneNumber' => $advocado_phone_number,
                        'pdpa' => 1,
                        'token' =>  $advocadoToken
                    ]);

                    if ($stored_customer['code'] == 200) {
                        
                        $query_customer = Customer::where('mobile_no', $stored_customer['data']['phoneNumber'])->where('country_code', $stored_customer['data']['countryCallingCode'])->first();
                        $customer_id = '';
                        if (empty($query_customer)) {
                            $create_customer = new Customer();
                            $create_customer->crm_id = $stored_customer['data']['id']; 
                            $create_customer->country_code = $stored_customer['data']['countryCallingCode'];
                            $create_customer->mobile_no = $stored_customer['data']['phoneNumber'];
                            $create_customer->first_name =  !empty($stored_customer['data']['firstName'] ?? '') && !preg_match('/^\*+$/', $stored_customer['data']['firstName'] ?? '') ? $stored_customer['data']['firstName'] : '';
                            $create_customer->last_name =  !empty($stored_customer['data']['lastName'] ?? '') && !preg_match('/^\*+$/', $stored_customer['data']['lastName'] ?? '') ? $stored_customer['data']['lastName'] : '';
                            $create_customer->email =  !empty($stored_customer['data']['email'] ?? '') && !preg_match('/^\*+$/', $stored_customer['data']['email'] ?? '') ? $stored_customer['data']['email'] : '';
                            $create_customer->is_active =  1;
                            $create_customer->save();

                            $customer_id = $create_customer->id;
                            $customer_email = $create_customer->email;
                            $customer_first_name = $create_customer->first_name;
                            $customer_last_name = $create_customer->last_name;

                            \Log::info('this is it!');
                        } else {
                           Customer::where('country_code', $advocado_country_code)->where('mobile_no', $advocado_phone_number)->update([
                                'email'  =>  !empty($stored_customer['data']['email'] ?? '') && !preg_match('/^\*+$/', $stored_customer['data']['email'] ?? '') ? $stored_customer['data']['email'] : '', 
                            ]);

                            $customer_id = $query_customer->id;
                            $customer_email = $query_customer->email;
                            $customer_first_name = $query_customer->first_name;
                            $customer_last_name = $query_customer->last_name;
                        }
                        
                    }

                    \Log::info('Advocado user successfully created!');
                } 


            //  Advocado End

            // Generate single token
            $token = JwtHelper::generateToken(['id' => @$customer_id]);
    
            return response()->json([
                'status' => 200,
                'message' => 'OTP validated successfully',
                'data' => [
                    'token' => $token,  // Single token
                    'customer_info' => [
                        'id' => $customer_id,
                        'email' => $customer_email,
                        'first_name' => $customer_first_name,
                        'last_name' => $customer_last_name,
                    ]
                ],
            ], 200);
        } else {
            // OTP is invalid or expired
            return response()->json([
                'status' => 400,
                'message' => 'Invalid or expired OTP',
                'data' => null,
            ], 400);
        }
    }

    public function exchangeToken(Request $request)
    {
        $short_lived_token = $request->input('short_lived_token'); // Accept the short-lived token as a parameter

        return $response = $this->whatsappService->getToken($short_lived_token);
    }

    /**
     * Request WhatsApp registration
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function requestRegistration(Request $request)
    {
        $request->validate([
            'pin' => 'required|string|size:6',  // PIN is required for two-step verification
        ]);

        try {
            $result = $this->whatsappService->requestRegistration(
                pin: $request->pin
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function verifySetup()
    {
        try {
            $result = $this->whatsappService->verifySetup();
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkPermissions()
    {
        try {
            $result = $this->whatsappService->checkPermissions();
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
