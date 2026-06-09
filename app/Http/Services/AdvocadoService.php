<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Http;
use App\Models\Customer;

class AdvocadoService
{
    protected $username;
    protected $password;

    public function __construct()
    {
        $this->username = config('services.avocado.username');
        $this->password = config('services.avocado.password');
    }

    public function getToken() {

        try {
            // Log the token request for debugging
            \Log::info('Advocado token request', [
                'endpoint' => 'https://api.advocadoapp.com/api/oauth2/tokenCredential',
                'username' => $this->username ? 'SET' : 'NOT_SET',
                'password' => $this->password ? 'SET' : 'NOT_SET',
            ]);

            $response = Http::withBasicAuth(
                $this->username,
                $this->password
            )->asForm()->post('https://api.advocadoapp.com/api/oauth2/tokenCredential', [
                'grant_type' => 'client_credentials',
            ]);

            // Log the token response for debugging
            \Log::info('Advocado token response', [
                'status' => $response->status(),
                'body' => $response->json(),
                'headers' => $response->headers()
            ]);

            return $response;

        } catch (\Exception $e) {
            \Log::error('Advocado token generation failed', [
                'error' => $e->getMessage(),
                'username' => $this->username ? 'SET' : 'NOT_SET',
                'password' => $this->password ? 'SET' : 'NOT_SET',
            ]);
            
            return response()->json([
                'status' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }


    public function getCustomerDataByNumber($data) {
        // Build the API endpoint URL
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers/phone-number/' . $data['countryCode'] . '/' . $data['mobileNo'] . '/compact';

        // Make the GET request with the token as a Bearer token
        $response = Http::withToken($data['token'])->get($api_endpoint);
        
        return $response;
    }

    public function getCustomerDataByCustomerId($data) {
        // Build the API endpoint URL
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers/' . $data['customerId'];

        $response = Http::withToken($data['token'])->get($api_endpoint);

        return $response;
    }

    public function getCustomerDataByCustomerId_onCustomerTable($data, $customer_id) {
        // Build the API endpoint URL

        //get Customer Table
        $customer = Customer::where('id', $customer_id)->first();
        //get crm_id from customer table

        //check if customer is not null
        if (!$customer) {
            return null;
        }

        $crm_id = $customer->crm_id;

        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers/' . $crm_id;

        $response = Http::withToken($data['token'])->get($api_endpoint);

        return $response;
    }

    public function updateCustomerPdpa($data) {
        //check customer user getCustomerDataByNumber if pdpa is 0 then update, if 1 then do nothing
        $data_customer = [
            'countryCode' => $data['countryCallingCode'],
            'mobileNo' => $data['phoneNumber'],
            'token' => $data['token']
        ];

        $customer_data = $this->getCustomerDataByNumber($data_customer);

        $result = json_decode($customer_data, true);

        if (@$result['data']['pdpa'] == 0) {
            $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers/pdpa';
        } else {
            return 'no action.. pdpa is already 1';
        }

        $response = Http::withToken($data['token'])
                ->asForm() // Sends the payload as application/x-www-form-urlencoded
                ->post($api_endpoint, $data);

        return $response;
    }

    public function storeCustomerData($data) {
         // Define the API endpoint
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers';

        // Send POST request with Bearer token and form data

        $input = [];
        $input['countryCallingCode'] = $data['countryCallingCode'];
        $input['phoneNumber'] =  $data['phoneNumber'];
        $input['pin'] =  $data['pin'];

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->post($api_endpoint, $input);
                    
        // Decode JSON response to check for success or failure
        return $response;
    }


    public function generateMulticommitID($data){

        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/transactions/Generate-multi-commit-id';

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->post($api_endpoint, $data);
                        
        return $response;

    }


    public function transactTopUpMulticommit($data)
    {
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/transactions/multi-commit';

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->post($api_endpoint, [
                            'customerId' => $data['customerId'],
                            'multiCommitId' => $data['multiCommitId'],
                            'outletId' => $data['outletId'],
                            'cashierName' => $data['cashierName'],
                            'pin' => $data['pin'],
                            'receiptNo' => $data['receiptNo'],
                            'salesDateTime' => $data['salesDateTime'],
                            'total' => $data['total'],
                            'transactionsTopup' => $data['transactionsTopup'],
                            'transactionsRedemption' => $data['transactionsRedemption'],
                            'salesDetails' => $data['salesDetails'],
                            'transactionsOffer' => $data['transactionsOffer'],
                            'terminalName' => $data['terminalName'],
                            'cardNo' => $data['cardNo'] ?? '',
                        ]);

        return $response;
    }

    public function transactRedemptionMulticommit($data)
    {
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/transactions/multi-commit';

        $response = Http::withToken($data['token'])
                    ->asForm()
                    ->post($api_endpoint, [
                        'customerId' => $data['customerId'],
                        'multiCommitId' => $data['multiCommitId'],
                        'outletId' => $data['outletId'],
                        'cashierName' => $data['cashierName'],
                        'pin' => $data['pin'],
                        'receiptNo' => $data['receiptNo'],
                        'salesDateTime' => $data['salesDateTime'],
                        'total' => $data['total'],
                        'transactionsTopup' => '[]', // Empty for this redemption call
                        'transactionsRedemption' => json_encode([
                            [
                                'campaignId' => '',
                                'campaignType' => 'stored-value',
                                'value' => '20',
                                'isSend' => true
                            ],
                            [
                                'campaignId' => '',
                                'campaignType' => 'voucher',
                                'value' => '1',
                                'isSend' => true
                            ]
                        ]),
                        'salesDetails' => json_encode([
                            [
                                'categoryCode' => 'BVCE',
                                'itemCode' => 'BVCECF0005',
                                'description' => 'House Blend',
                                'qty' => '1',
                                'price' => '60',
                                'discountedPrice' => '4.5',
                                'method' => 'take-out'
                            ],
                            [
                                'categoryCode' => 'BVCE',
                                'itemCode' => 'BVCECF0006',
                                'description' => 'House Blend2',
                                'qty' => '1',
                                'price' => '40',
                                'discountedPrice' => '4.05',
                                'method' => 'take-out',
                                'points' => '5.35',
                                'sku_code' => 'ADV0001',
                                'sku_name' => 'Hot Chocolate',
                                'sku_price' => '7.90',
                                'sku_qty' => '1',
                                'sku_description' => '60% Milk Hot Chocolate'
                            ]
                        ]),
                        'transactionsOffer' => '[]',
                        'terminalName' => $data['terminalName'],
                        'cardNo' => $data['cardNo'],
                    ]);

        return $response;
        
    }

    public function transactCombinedTopUpRedemption($data)
    {
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/transactions/multi-commit';

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->post($api_endpoint, [
                            'customerId' => $data['customerId'],
                            'multiCommitId' => $data['multiCommitId'],
                            'outletId' => $data['outletId'],
                            'cashierName' => $data['cashierName'],
                            'pin' => $data['pin'],
                            'receiptNo' => $data['receiptNo'],
                            'salesDateTime' => $data['salesDateTime'],
                            'total' => $data['total'],
                            'transactionsTopup' => json_encode([
                                [
                                    'campaignId' => '',
                                    'optionId' => '',
                                    'campaignType' => 'stored-value'
                                ],
                                [
                                    'campaignId' => '',
                                    'optionId' => '',
                                    'campaignType' => 'voucher'
                                ]
                            ]),
                            'transactionsRedemption' => json_encode([
                                [
                                    'campaignId' => '',
                                    'campaignType' => 'stored-value',
                                    'value' => '20',
                                    'isSend' => true
                                ],
                                [
                                    'campaignId' => '',
                                    'campaignType' => 'voucher',
                                    'value' => '1',
                                    'isSend' => true
                                ]
                            ]),
                            'salesDetails' => json_encode([
                                [
                                    'categoryCode' => 'BVCE',
                                    'itemCode' => 'BVCECF0005',
                                    'description' => 'House Blend',
                                    'qty' => '1',
                                    'price' => '60',
                                    'discountedPrice' => '4.5',
                                    'method' => 'take-out'
                                ],
                                [
                                    'categoryCode' => 'BVCE',
                                    'itemCode' => 'BVCECF0006',
                                    'description' => 'House Blend2',
                                    'qty' => '1',
                                    'price' => '40',
                                    'discountedPrice' => '4.05',
                                    'method' => 'take-out',
                                    'points' => '5.35',
                                    'sku_code' => 'ADV0001',
                                    'sku_name' => 'Hot Chocolate',
                                    'sku_price' => '7.90',
                                    'sku_qty' => '1',
                                    'sku_description' => '60% Milk Hot Chocolate'
                                ]
                            ]),
                            'transactionsOffer' => '[]',
                            'terminalName' => $data['terminalName'],
                            'cardNo' => $data['cardNo'],
                        ]);

        return $response; // Return the parsed JSON response
    }

    public function merchantCampaignList($data){
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/campaigns/list';

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->get($api_endpoint, []);

        return $response; // Return the parsed JSON response
    }

    public function getVouchersList($data) {
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/vouchers/list';

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->get($api_endpoint, []);

        return $response; // Return the parsed JSON response
    }

    public function getMerchantOutletID($data) {

        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers/outlets';

        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->get($api_endpoint, []);

        return $response;

    }

    /**
     * Void a transaction using multicommit_id
     *
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     */
    public function voidTransaction($data)
    {
        // Use the correct Advocado API endpoint for voiding transactions
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/transactions/void-transactions-multi-commit';

        $payload = [
            'multiCommitId' => $data['multiCommitId'], // Required parameter
            'cashierName' => $data['cashierName'] ?? 'Koppiku Admin', // Required parameter
        ];

        // Log the request for debugging
        \Log::info('Advocado void request', [
            'endpoint' => $api_endpoint,
            'payload' => $payload,
            'multiCommitId' => $data['multiCommitId'], // Log the specific multiCommitId being voided
            'token' => substr($data['token'], 0, 20) . '...' // Log partial token for security
        ]);
        
        $response = Http::withToken($data['token'])
                        ->asForm()
                        ->post($api_endpoint, $payload);

        // Log the response for debugging
        \Log::info('Advocado void response', [
            'status' => $response->status(),
            'body' => $response->json(),
            'headers' => $response->headers()
        ]);

        return $response;
    }

}