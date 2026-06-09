<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    protected $baseUrl;
    protected $token;

    public function __construct()
    {
        $this->baseUrl = 'https://graph.facebook.com/v21.0/'.config('whatsapp.auth.phone_id').'/messages';
        $this->token = config('whatsapp.auth.token');
    }

    public function sendOtp($to, $otp)
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $this->token
        ])->post($this->baseUrl, [
            "messaging_product" => "whatsapp",
            "to" => $to,
            "type" => "template",
            "template" => [
                "name" => "koppiku_v2",
                "language" => [
                    "code" => "en_US"
                ],
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $otp
                            ]
                        ]
                    ],
                    [
                        "type" => "button",
                        "sub_type" => "url",
                        "index" => 0,
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $otp
                            ]
                        ]
                    ]
                ]
            ]
        ]);

        return $response->json();
    }

    public function getToken($short_lived_token)
    {
        $client_id = config('whatsapp.auth.app_client_id');
        $client_secret = config('whatsapp.auth.secret_id');

        try {
            $response = Http::get('https://graph.facebook.com/v21.0/oauth/access_token', [
                'grant_type' => 'fb_exchange_token',
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'fb_exchange_token' => $short_lived_token,
            ]);

            if ($response->successful()) {
                return response()->json([
                    'long_lived_token' => $response->json()['access_token']
                ]);
            } else {
                return response()->json([
                    'error' => $response->json()
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request WhatsApp registration
     * 
     * @param string $method Either 'sms' or 'voice'
     * @param string|null $pin Required 6-digit PIN for two-step verification
     * @return array Response from WhatsApp API
     */
    public function requestRegistration(string $pin = null)
    {
        $phoneNumberId = config('whatsapp.auth.phone_id');
        $endpoint = config('whatsapp.api.base_url') . '/' . $phoneNumberId . config('whatsapp.api.registration_endpoint');
        
        $payload = [
            'messaging_product' => 'whatsapp',
            'pin' => $pin ?? '123456' // PIN is required according to docs
        ];
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('whatsapp.auth.token'),
            'Content-Type' => 'application/json'
        ])->post($endpoint, $payload);
        
        if ($response->successful()) {
            $data = $response->json();
            return [
                'status' => 'success',
                'message' => 'Registration request successful',
                'data' => $data
            ];
        }
        
        throw new \Exception('Registration request failed: ' . $response->body());
    }

    public function verifySetup()
    {
        $baseUrl = 'https://graph.facebook.com/v21.0';
        
        try {
            // First get the app details
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->token
            ])->get($baseUrl . '/' . config('whatsapp.auth.app_client_id'));

            \Log::info('App Details', [
                'response' => $response->json()
            ]);

            if (!$response->successful()) {
                throw new \Exception('Failed to get app details: ' . $response->body());
            }

            // Get the WhatsApp Business Account details using the business account ID
            $businessId = config('whatsapp.auth.business_account_id');
            $wbaResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->token
            ])->get($baseUrl . '/' . $businessId);

            \Log::info('WhatsApp Business Account Details', [
                'response' => $wbaResponse->json()
            ]);

            // Get phone numbers associated with the business account
            $phoneResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->token
            ])->get($baseUrl . '/' . $businessId . '/phone_numbers');

            \Log::info('Phone Numbers', [
                'response' => $phoneResponse->json()
            ]);

            // Get message templates
            $templatesResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->token
            ])->get($baseUrl . '/' . $businessId . '/message_templates');

            \Log::info('Message Templates', [
                'response' => $templatesResponse->json()
            ]);

            return [
                'app' => $response->json(),
                'business_account' => $wbaResponse->json(),
                'phone_numbers' => $phoneResponse->json(),
                'templates' => $templatesResponse->json()
            ];
        } catch (\Exception $e) {
            \Log::error('Verification failed', [
                'error' => $e->getMessage(),
                'config' => [
                    'app_id' => config('whatsapp.auth.app_client_id'),
                    'business_id' => config('whatsapp.auth.business_account_id')
                ]
            ]);
            throw new \Exception('Failed to verify setup: ' . $e->getMessage());
        }
    }

    public function checkPermissions()
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->token
        ])->get('https://graph.facebook.com/v21.0/me/permissions');
        
        \Log::info('Token Permissions', [
            'response' => $response->json()
        ]);
        
        return $response->json();
    }
}