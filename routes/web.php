<?php
use App\Http\Controllers\TokenController;
use App\Services\ZeoniqService;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LocationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/zeoniq', [
    'uses' => '\App\Http\Controllers\ZeoniqController@test',
    'as' => 'api.zeoniq.test',
]);

Route::get('/test-curlec', function () {
    return view('test-curlec');
});

Route::get('/razorpay-test', function () {
    return view('razorpay-test');
});

Route::get('/get-joe-otp', [
    'uses' => '\App\Http\Controllers\ZeoniqController@joeOTP',
    'as' => 'api.zeoniq.joeotp',
]);

Route::post('/test-curlec', function (Request $request) {
    try {
        $keyId = config('services.curlec.key_id');
        $keySecret = config('services.curlec.key_secret');
        $base_url = config('services.curlec.base_url');
        
        // Log the request details
        \Log::info('Curlec Test Request', [
            'key_id' => $keyId,
            'key_secret' => substr($keySecret, 0, 5) . '...'
        ]);

        // Using the format from the documentation
        $payload = [
            'amount' => 50000, // RM 500.00
            'currency' => 'MYR',
            'receipt' => 'receipt#' . time(),
            'notes' => [
                'key1' => 'value3',
                'key2' => 'value2'
            ]
        ];

        \Log::info('Request Payload', $payload);

        // Using Basic Auth as shown in the documentation
        $response = Http::withBasicAuth($keyId, $keySecret)
            ->withHeaders([
                'content-type' => 'application/json'
            ])
            ->post($base_url.'/v1/orders', $payload);

        // Log the response
        \Log::info('Curlec Response', [
            'status' => $response->status(),
            'body' => $response->json(),
            'url' => $response->effectiveUri()->__toString()
        ]);

        return response()->json([
            'success' => $response->successful(),
            'status' => $response->status(),
            'data' => $response->json(),
            'request_url' => $response->effectiveUri()->__toString(),
            'request_payload' => $payload,
            'request_headers' => [
                'Authorization' => 'Basic Auth Used (Key ID and Key Secret)',
                'Content-Type' => 'application/json'
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Curlec Test Error', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
            'debug_info' => [
                'key_id_exists' => !empty($keyId),
                'key_secret_exists' => !empty($keySecret),
                'error_type' => get_class($e)
            ]
        ], 500);
    }
});
