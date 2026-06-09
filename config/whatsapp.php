<?php

return [

    'auth' => [
        'secret_id' => env('WHATSAPP_SECRET_ID'),
        'app_client_id' => env('WHATSAPP_APP_CLIENT_ID'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
        'token' => env('WHATSAPP_TOKEN'),
    ],

    'api' => [
        'base_url' => env('WHATSAPP_API_BASE_URL', 'https://graph.facebook.com/v21.0'),
        'registration_endpoint' => '/register',
    ],

    'phone' => [
        'country_code' => env('WHATSAPP_COUNTRY_CODE', '60'),
        'number' => env('WHATSAPP_PHONE_NUMBER','162001119'),
    ],

];
