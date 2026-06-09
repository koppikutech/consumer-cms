<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages
    | to have a conventional place to find your various credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
    ],

    'ses' => [
        'key' => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => 'us-east-1',
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'stripe' => [
        'model' => App\Models\User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'biometrics' => [
        'is_connected' => env('WITH_BIOMETRICS'),
    ],

    'avocado' => [
        'username' => env('AVOCADO_USERNAME'),
        'password' => env('AVOCADO_PASSWORD'),
        'token' => env('AVOCADO_TOKEN'),
    ],

    'jwt' => [
        'secret' => env('JWT_SECRET'),
        'ttl' => env('JWT_TTL', 60), // Token Time-to-Live in minutes
    ],

    'zeoniq' => [
        'base_url' => env('ZEONIQ_BASE_URL', 'https://koppikumyorder.zeoniq.com'),
        'subscription_id' => env('ZEONIQ_SUBSCRIPTION_ID'),
        'mod_code' => env('ZEONIQ_MOD_CODE'),
        'signature' => env('ZEONIQ_SIGNATURE'),
        'api_key' => env('ZEONIQ_API_KEY'),
    ],
    
    'pinpoint' => [
        'key' => env('PINPOINT_ACCESS_KEY_ID'),
        'secret' => env('PINPOINT_SECRET_ACCESS_KEY'),
        'region' => env('PINPOINT_REGION', 'ap-southeast-1'),
        'application_id' => env('PINPOINT_APPLICATION_ID'),
    ],

    'google' => [
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    'razorpay' => [
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
    ],

    'curlec' => [
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'environment' => env('RAZORPAY_ENVIRONMENT', 'sandbox'),
    ],

    's3' => [
        'key' => env('S3_ACCESS_KEY_ID'),
        'secret' => env('S3_SECRET_ACCESS_KEY'),
        'region' => env('S3_REGION', 'ap-southeast-1'),
        'bucket' => env('S3_BUCKET'),
    ],
];
