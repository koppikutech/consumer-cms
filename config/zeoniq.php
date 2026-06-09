<?php

return [
    'subscription_id' => env('ZEONIQ_SUBSCRIPTION_ID'),
    'webhook_token' => env('ZEONIQ_WEBHOOK_TOKEN'),
    
    'fullopenapi' => [
        'url' => env('ZEONIQ_OPENAPI_URL'),
        'key' => env('ZEONIQ_OPENAPI_KEY'),
        'mod_code' => env('ZEONIQ_OPENAPI_MOD_CODE'),
    ],
    'external_order' => [
        'url' => env('ZEONIQ_EXTERNAL_ORDER_URL'),
        'key' => env('ZEONIQ_EXTERNAL_ORDER_KEY'),
        'mod_code' => env('ZEONIQ_EXTERNAL_ORDER_MOD_CODE'),
    ],
    'menu_notify' => [
        'url' => env('ZEONIQ_MENU_NOTIFY_URL'),
        'key' => env('ZEONIQ_MENU_NOTIFY_KEY'),
        'mod_code' => env('ZEONIQ_MENU_NOTIFY_MOD_CODE'),
    ],
];
