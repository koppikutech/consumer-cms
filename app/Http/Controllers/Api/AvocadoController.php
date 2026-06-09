<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Http\Services\AdvocadoService;
use App\Http\Controllers\ZeoniqController;
use App\Services\ZeoniqService;
use App\Models\LocationServiceHour;
use App\Http\Controllers\ZeoniqDiscountController;
use App\Models\AdvocadoVouchers;
use App\Models\ZQVoucher;
use App\Models\WelcomeVoucherTransaction;


class AvocadoController extends Controller
{

    protected $whatsappService;

    public function __construct(AdvocadoService $advocadoService)
    {
        $this->advocadoService = $advocadoService;
    }

    public function generateToken() {

        $response = $this->advocadoService->getToken();
        $token = $response['access_token']['value'];
        return $token;
        
    }

    public function getCustomerDataByNumber(Request $request, $countryCode, $mobileNo) {

        $validator = \Validator::make($request->all(), [
            'token' => 'required|string',
        ]);

        // Check for validation failures
        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }


        $api_response = $this->advocadoService->getCustomerDataByNumber([
            'countryCode'   => $countryCode ,
            'mobileNo'  =>  $mobileNo,
            'token' => $request->token
        ]);

        return $api_response;
    }

    public function getCustomerDataByCustomerId($customerId) {

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];

        $api_response = $this->advocadoService->getCustomerDataByCustomerId([
            'customerId'  => $customerId,
            'token' => $token
        ]);

        return $api_response;

    }

    public function getMerchantPDPA(Request $request) {

        $validator = \Validator::make($request->all(), [
            'token' => 'required|string',
        ]);

        // Check for validation failures
        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }
        
        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/merchants/pdpa';

        $api_payload = [
            'api_endpoint'  =>  $api_endpoint,
            'method'    =>  'GET',
            'token' =>  $request->token,
            'payload'   =>  []
        ];

        $api_request = $this->apiRequest($api_payload);

        return $api_request;
    }

    public function storeCustomerData(Request $request) {


        // Avocado API Expects this payload
        // {
        //     "countryCallingCode": "65",
        //     "phoneNumber": "90036219",
        //     "email": "info@guevarawebgraphics.com",
        //     "firstName": "Bill",
        //     "lastName": "Pacman",
        //     "password": "password",
        //     "pin": "1234",
        //     "dateOfBirth": "1990-09-23",
        //     "token": "WBfdU5Az6r76t6KPIu6PlyzV40Heg7TzKjPBRJaFAIxEkflNFKA0ZmpOfVb1584U3Ec3BavHib3d2WrfNojs5Cu91BBn0Kqyfj68SmLNfwGDUtp5wCj8c7VTd4JbqCOqiyKwjAILPL0miGGMnmLqWAEjQwFrYr5bQXsq3V6Dr67bShW04z96tYjTVbfldQz8yZYxn5gHfy7r1U6krzvEIRT0SVfBz5KvUbzL5ZbXA0sa6d6F5mURJhHfiTJdM5G9"
        // }

        // Success
        // {
        //     "code": 200,
        //     "status": "success",
        //     "data": {
        //         "id": "8d8edb35-5570-42cc-b614-577a7aa0f271",
        //         "phoneNumber": "10036219",
        //         "countryCallingCode": 65,
        //         "firstName": "John",
        //         "lastName": "Doe",
        //         "email": "info customer1@guevarawebgraphics.com",
        //         "createdAt": "2024-11-03T23:42:06.804Z",
        //         "dateOfBirth": "1990-09-23"
        //     }
        // }

        // Fail
        // {"code":501,"status":"fail","data":"Already exist customer with phone number:65-90036219"}

        // Validation rules
        $validator = \Validator::make($request->all(), [
            'countryCallingCode' => 'required|string|max:5',
            'phoneNumber' => 'required|string|max:15',
            'email' => 'required|email',
            'firstName' => 'required|string|max:50',
            'lastName' => 'required|string|max:50',
            'password' => 'required|string|min:6',
            'pin' => 'required|digits:4',
            'dateOfBirth' => 'required|date',
            'token' => 'required|string',
        ]);

        // Check for validation failures
        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }

        $api_endpoint = 'https://api.advocadoapp.com/api/v1.1/customers';

        $payload = "countryCallingCode=".$request->countryCallingCode."&phoneNumber=".$request->phoneNumber."&email=".$request->email."&firstName=".$request->firstName."&lastName=".$request->lastName."&password=".$request->password."&pin=".$request->pin."&dateOfBirth=".$request->dateOfBirth;

        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => $api_endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Bearer ' . $request->token
        ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        // Decode JSON response to access the 'code' property
        $responseData = json_decode($response);

            if ($responseData && isset($responseData->code) && $responseData->code == 200) {
                $create_customer = new Customer();
                $create_customer->crm_id    =  $responseData->data->id; // Avocado's Field
                $create_customer->first_name    =  $request->firstName; // Avocado's Field
                $create_customer->middle_name   =  $request->middle_name ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->last_name =  $request->lastName; // Avocado's Field
                $create_customer->address1  =  $request->address1 ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->address2  =  $request->address2 ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->address3  =  $request->address3 ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->city  =  $request->city ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->postal_code   =  $request->postal_code ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->country_code  =  $request->countryCallingCode; // Avocado's Field
                $create_customer->state_code    =  $request->state_code ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->email =  $request->email; // Avocado's Field
                $create_customer->date_of_birth =  $request->dateOfBirth; // Avocado's Field
                $create_customer->mobile_no =  $request->phoneNumber; // Avocado's Field
                $create_customer->ref_no    =  $request->ref_no ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->latitude  =  $request->latitude ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->longitude =  $request->longitude ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->distance_km   =  $request->distance_km ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->remarks   =  $request->remarks ?? NULL; // Koppiku Customers Table Field (Optional)
                $create_customer->is_active =  1;
                $create_customer->save();
        }

        return $response;
    }

    public function updateCustomerPDPA(Request $request) {

        $validator = \Validator::make($request->all(), [
            'countryCallingCode' => 'required',
            'phoneNumber' => 'required',
        ]);

        // Check for validation failures
        if ($validator->fails()) {     
            return response()->json([
                'code' => 422,
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }

        $advocadoResponse = $this->advocadoService->getToken();
        $advocadoToken = $advocadoResponse['access_token']['value'];

        $data = [
            'countryCallingCode' => $request->countryCallingCode,
            'phoneNumber' => $request->phoneNumber,
            'pdpa' => 1,
            'token' => $advocadoToken
        ];
        
        $result = $this->advocadoService->updateCustomerPdpa($data);

        return $result;

    }

    public function getMulticommitID(){

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [];
        $data['token']  =   $token;
        $multicommit_id = $this->advocadoService->generateMulticommitID($data);
        return $multicommit_id;

    }

    public function topUpMulticommit(Request $request, $orderRefId) {
        
        // autogenerated multi-commit id now
        // $validator = \Validator::make($request->all(), [
        //     'customerId' => 'required',
        //     // 'multiCommitId' => 'required',
        //     'outletId' => 'required',
        //     'cashierName' =>    'required',
        //     'pin'   =>  'required',
        //     'receiptNo' =>  'required',
        //     'salesDateTime' =>  'required',
        //     'total' =>  'required',
        //     'cardNo'    =>  'nullable',
        //     'transactionsTopup' =>  'required',
        //     'transactionsRedemption'    =>  'required',
        //     'salesDetails'  =>  'required',
        //     'transactionsOffer' =>  'required',
        //     'terminalName'  =>  'required',
        //     'cardNo'    =>  'nullable'
        // ]);

        // // Check for validation failures
        // if ($validator->fails()) {
        //     return response()->json([
        //         'code' => 422,
        //         'status' => 'fail',
        //         'errors' => $validator->errors()
        //     ], 422);
        // }

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $input = $request->all();

        $commit_data = [];
        $commit_data['token']  =   $token;
        $multicommit_id_request = $this->advocadoService->generateMulticommitID($commit_data);
        $multicommit_id = $multicommit_id_request['data'];

        $orderRefId = $orderRefId;
    
        $data = [
            'token' => $token,
            'customerId' => $input['customerId'],
            'multiCommitId' => $multicommit_id,
            'outletId' => $input['outletId'],
            'cashierName' => $input['cashierName'],
            'pin' => $input['pin'],
            'receiptNo' => $input['receiptNo'],
            'salesDateTime' => $input['salesDateTime'],
            'total' => $input['total'],
            'terminalName' => $input['terminalName'],
            'cardNo' => $input['cardNo'] ?? '',
            'transactionsTopup' => $input['transactionsTopup'],
            // 'transactionsTopup' => json_encode(array_map(function ($transaction) use ($input) {
            //     $total_10_percent = $input['total'] * 0.10;
            //     $transaction['spendingAmount'] = $total_10_percent * 100;
            //     return $transaction;
            // }, json_decode($input['transactionsTopup'], true))), // Encode back to JSON format
            'transactionsRedemption' => $input['transactionsRedemption'],
            'salesDetails'  => $input['salesDetails'],
            'transactionsOffer' => $input['transactionsOffer'],
            'terminalName'  =>  $input['terminalName']
        ];

        \Log::info('Advacado data', $data);
        
        $response = $this->advocadoService->transactTopUpMulticommit($data);

        if ($response['code'] == 200 && $response['status'] == 'success') {
                // Decode transactionsTopup as an associative array
                $transactionsTopup = json_decode($input['transactionsTopup'], true);

                // Find the campaign details for matching `campaignId`
                $matchedCampaignDetails = [];

                $campaignBalances = $response['data']['campaignBalances'] ?? [];

                foreach ($transactionsTopup as $transaction) {
                    $matchedCampaign = null;

                    // Loop through campaignBalances to find the match
                    foreach ($campaignBalances as $campaign) {
                        
                        if ($campaign['campaignId'] === $transaction['campaignId']) {
                            $matchedCampaign = $campaign;
                            break; // Exit the loop once a match is found
                        }
                    }

                    if ($matchedCampaign) {
                        $matchedCampaignDetails[] = [
                            'campaignId' => $matchedCampaign['campaignId'],
                            // 'amounts' => $matchedCampaign['amounts'] ?? 0.00,//cashback
                            'points' => $matchedCampaign['points'] ?? 0.00,//loyalty
                            'prevBalance' => $matchedCampaign['prevBalance'] ?? 0.00,
                            'amtEarn' => $matchedCampaign['amtEarn'] ?? 0.00,
                            'campaignType' => $matchedCampaign['campaignType'] ?? 0.00,
                            'amtRedeem' => $matchedCampaign['amtRedeem'] ?? 0.00,
                        ];
                    }
                }

                foreach ($matchedCampaignDetails as $field) {
                    if ($field['campaignType'] === 'loyalty') {
                        Customer::where('crm_id', $input['customerId'])->update([
                            // 'cashback_reward_points' => $field['amounts'],//cashback
                            'cashback_reward_points' => $field['points'] * 100,//loyalty
                            'cashback_prev_reward_points' => $field['prevBalance'] * 100,
                        ]);

                        $order = \App\Models\Order::where('order_ref_id', $orderRefId)->first();
                        if ($order) {
                            $order->advcdo_earned_points = $field['amtEarn'] * 100;
                            $order->advcdo_redeemed_points = $field['amtRedeem'] * 100;
                            $order->save();
                        }
                    }
                }
            }

            // return $response;
        \Log::info($response);
    }

    
    public function redemptionMulticommit(Request $request) {

        $validator = \Validator::make($request->all(), [
            'customerId' => 'required',
            'multiCommitId' => 'required',
            'outletId' => 'required',
            'cashierName' =>    'required',
            'pin'   =>  'required',
            'receiptNo' =>  'required',
            'salesDateTime' =>  'required',
            'total' =>  'required',
            'terminalName'  =>  'required',
            'cardNo'    =>  'nullable',
            'transactionsTopup' =>  'required',
            'transactionsRedemption'    =>  'required',
            'salesDetails'  =>  'required',
            'transactionsOffer' =>  'required'
        ]);

        // Check for validation failures
        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }


        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $input = $request->all();

        $data = [
            'token' => $token,
            'customerId' => $input['customerId'],
            'multiCommitId' => $input['multiCommitId'],
            'outletId' => $input['outletId'],
            'cashierName' => $input['cashierName'],
            'pin' => $input['pin'],
            'receiptNo' => $input['receiptNo'],
            'salesDateTime' => $input['salesDateTime'],
            'total' => $input['total'],
            'terminalName' => $input['terminalName'],
            'cardNo' => $input['cardNo'] ?? '',
            'transactionsTopup' => $input['transactionsTopup'],
            'transactionsRedemption'    => $input['transactionsRedemption'],
            'salesDetails'  => $input['salesDetails'],
            'transactionsOffer' => $input['transactionsOffer']
        ];

        $response = $this->advocadoService->transactRedemptionMulticommit($data);

        return $response;
    }

    public function processCombinedTopUpRedemption( Request $request ) {

        $validator = \Validator::make($request->all(), [
            'customerId' => 'required',
            'multiCommitId' => 'required',
            'outletId' => 'required',
            'cashierName' =>    'required',
            'pin'   =>  'required',
            'receiptNo' =>  'required',
            'salesDateTime' =>  'required',
            'total' =>  'required',
            'terminalName'  =>  'required',
            'cardNo'    =>  'nullable',
            'transactionsTopup' =>  'required',
            'transactionsRedemption'    =>  'required',
            'salesDetails'  =>  'required',
            'transactionsOffer' =>  'required',
            'terminalName'  =>  'required',
            'cardNo'    =>  'nullable'
        ]);

        // Check for validation failures
        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $input = $request->all();

        $data = [
            'token' => $token,
            'customerId' => $input['customerId'],
            'multiCommitId' => $input['multiCommitId'],
            'outletId' => $input['outletId'],
            'cashierName' => $input['cashierName'],
            'pin' => $input['pin'],
            'receiptNo' => $input['receiptNo'],
            'salesDateTime' => $input['salesDateTime'],
            'total' => $input['total'],
            'terminalName' => $input['terminalName'],
            'cardNo' => $input['cardNo'] ?? '',
            'transactionsTopup' => $input['transactionsTopup'],
            'transactionsRedemption'    => $input['transactionsRedemption'],
            'salesDetails'  => $input['salesDetails'],
            'transactionsOffer' => $input['transactionsOffer']
        ];
        
        $response = $this->advocadoService->transactCombinedTopUpRedemption($data);

        return $response;

    }

    public function getMerchantCampaignList() {
        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];
        $response = $this->advocadoService->merchantCampaignList($data);

        return $response;
    }

    public function getRedeemList($customer_id) {
        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];
        $response = $this->advocadoService->merchantCampaignList($data);
    
        // Use the passed customer_id parameter instead of auth
        $customerId = $customer_id;
    
        // Filter the response to get only loyalty vouchers
        $loyaltyRedeems = array_filter($response['data'], function($item) {
            return $item['type'] === 'loyalty';
        });
    
        // Map to include only the specified fields and redeem items
        $filteredRedeemables = array_map(function($item) use ($customerId) {
            $redeemItems = $item['redeem'] ?? [];
            
            // Check each individual redeem item if it has been used and has a valid product
            $redeemItemsWithUsage = array_filter(array_map(function($redeemItem) use ($customerId) {
                $itemSku = $redeemItem['sku'][0]['itemSku'] ?? '';
                
                // Check if this redeem item has a matching product in our database
                $productItem = \App\Models\ProductItem::where('zeoniq_item_id', $itemSku)->first();
                
                // If product doesn't exist, skip this redeem item
                if (!$productItem) {
                    return null;
                }
                
                // Check if this specific redeem item has been used by this customer
                $isUsed = \App\Models\RedeemItem::where('customer_id', $customerId)
                    ->where('redeem_id', $redeemItem['id'])
                    ->exists();
                
                // Get image URL if available
                $productItemImage = \App\Models\ProductItemImage::where('product_item_id', $productItem->id)->first();
                $redeemItem['image_url'] = $productItemImage->image_url ?? '';
                
                $redeemItem['redeemPoint'] = $redeemItem['redeemPoint'] * 100;
               
                return $redeemItem;
            }, $redeemItems), function($item) {
                // Remove null items (ones without matching products)
                return $item !== null;
            });
            
            return [
                'redeem' => array_values($redeemItemsWithUsage), // Re-index array
            ];
        }, $loyaltyRedeems);
    
        $filteredRedeemables = array_values($filteredRedeemables);
        
        return response()->json([
            'status' => $response['code'],
            'message' => $response['status'],
            'data' => $filteredRedeemables,
        ], $response['code']);
    }

    public function getSingleRedeem(Request $request, $customer_id) {

        $validator = \Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $id = $request->id;

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];
        $response = $this->advocadoService->merchantCampaignList($data);

        //use getCustomerDataByCustomerId_onCustomerTable to get the customer data
        $customerDataResponse = $this->advocadoService->getCustomerDataByCustomerId_onCustomerTable($data, $customer_id);

        //check if customerDataResponse is not null
        if (!$customerDataResponse) {
            $getExpiredDate = '';
        }
        else{
            //get data from customerDataResponse
            $customerData = $customerDataResponse->json();
            $customerData = $customerData['data'];
            $getMembership = $customerData['membership'];
            $getExpiredDate = $getMembership[0]['expiredDate'] ?? '-';

            //expected result is 2026-03-15T14:02:43.791Z, covert to readable format with timezone
            if($getExpiredDate == '-'){
                $getExpiredDate = '-';
            }
            else{
                $getExpiredDate = date('Y-m-d H:i:s', strtotime($getExpiredDate));
            }

        }

  
   
        // Filter the response to get only loyalty redeem items
        $loyaltyRedeems = array_filter($response['data'], function($item) {
            return $item['type'] === 'loyalty';
        });

        //get the description of the loyalty redeem item
        $get_loyalty_description = $loyaltyRedeems[1]['description'] ?? 'No description';

        // Find the redeem item by ID
        $redeemItem = null;
        foreach ($loyaltyRedeems as $redeem) {
            
            $redeemItems = $redeem['redeem'] ?? [];
            $redeemItem = array_filter($redeemItems, function($item) use ($id) {
                return $item['id'] === $id;
            });

            if (!empty($redeemItem)) {
                $redeemItem = array_values($redeemItem)[0]; // Get the first matching redeem item
                break; // Exit the loop once we find the redeem item
            }
        }

        // Check if the redeem item exists
        if (empty($redeemItem)) {
            return response()->json([
                'status' => 404,
                'message' => 'Redeem item not found',
            ], 404);
        }

        //get image_url from productItemImage using product_item_id
        $productItem = \App\Models\ProductItem::where('zeoniq_item_id', $redeemItem['sku'][0]['itemSku'])->first();
        //add validation if productItem is not null
        if ($productItem) {
            $productItemImage = \App\Models\ProductItemImage::where('product_item_id', $productItem->id)->first();
            $redeemItem['image_url'] = $productItemImage->image_url ?? '';

                // Map to include only the specified fields
            $filteredRedeemItem = [
                'id' => $redeemItem['id'],
                'value' => $redeemItem['value'],
                'redeemPoint' => $redeemItem['redeemPoint'] * 100,
                'type' => $redeemItem['type'],
                'description' => $redeemItem['description'],
                'campaign_description' => $get_loyalty_description,
                'expired_date' => $getExpiredDate,
                'sku' => $redeemItem['sku'] ?? '',
                'image_url' => $redeemItem['image_url'] ?? '',
            ];

        }
        else{
            $redeemItem['image_url'] = '';
            return response()->json([
                'status' => 404,
                'message' => 'Redeem item not found',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Redeem item retrieved successfully',
            'data' => $filteredRedeemItem,
        ], 200);
    }

    public function redeemItem(Request $request) {
        $validator = \Validator::make($request->all(), [
            'redeem_id' => 'required',
            'customer_id' => 'required',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $id = $request->redeem_id;
        $customer_id = $request->customer_id;
        
        
        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];  
        $response = $this->advocadoService->merchantCampaignList($data);

        // Filter the response to get only loyalty redeem items
        $loyaltyRedeems = array_filter($response['data'], function($item) {
            return $item['type'] === 'loyalty';
        });

        // Find the redeem item by ID
        $redeemItem = null;
        foreach ($loyaltyRedeems as $redeem) {
            $redeemItems = $redeem['redeem'] ?? [];
            $redeemItem = array_filter($redeemItems, function($item) use ($id) {
                return $item['id'] === $id;
            });

            if (!empty($redeemItem)) {
                $redeemItem = array_values($redeemItem)[0]; // Get the first matching redeem item
                break; // Exit the loop once we find the redeem item
            }
        }

        // Check if the redeem item exists
        if (empty($redeemItem)) {
            return response()->json([
                'status' => 404,
                'message' => 'Redeem item not found',
            ], 404);
        }

        // Map to include only the specified fields
        $filteredRedeemItem = [
            'id' => $redeemItem['id'],
            'value' => $redeemItem['value'],
            'redeemPoint' => $redeemItem['redeemPoint'],
            'type' => $redeemItem['type'],
            'description' => $redeemItem['description'],
            'sku' => $redeemItem['sku'] ?? '',
        ];


        $redeem_point = $filteredRedeemItem['redeemPoint'] * 100;
            
        // Check if customer has enough points to redeem this item
        $customer = \App\Models\Customer::where('id', $customer_id)->first();
        if (!$customer || $customer->cashback_reward_points < $redeem_point) {
            return response()->json([
                'status' => 400,
                'message' => 'Insufficient points',
                'required_points' => ($filteredRedeemItem['redeemPoint']),//actual points so dont multiply by 100
                'current_points' => ($customer ? $customer->cashback_reward_points : 0) / 100
            ], 400);
        }

        //check if the current_loc_code of $customer is closed, then it shouldnt be able to redeem
        $current_loc = $customer->currentLocation;
        if ($current_loc) {
            $is_closed = $current_loc->isClosed();
            if ($is_closed) {
                return response()->json([
                    'status' => 400,
                    'message' => 'The outlet is currently closed',
                ], 400);
            }
        }

        // Extract item_sku from sku object if available
        $item_sku = '';
        if (isset($redeemItem['sku']) && is_array($redeemItem['sku']) && !empty($redeemItem['sku'])) {
            // Check if it's an array of objects with itemSku property
            if (isset($redeemItem['sku'][0]) && isset($redeemItem['sku'][0]['itemSku'])) {
                $item_sku = $redeemItem['sku'][0]['itemSku'];
            }
        }

        //get_token
        // $get_token = $request->header('Authorization');
        // $token = str_replace('Bearer ', '', $get_token);

        $data = [
            'customer_id' => $customer_id,
            'from_redeem' => true,
            // '_token' => $token
        ];

        $request = new Request($data);

        //create return product details here
        $product_id = $item_sku;
        // Instantiate ZeoniqController and call the topUpMulticommit method
        $zeoniqController = new ZeoniqController(
            new ZeoniqService(),
            new LocationServiceHour() // Or wherever this class is defined
        );
        $product_details = $zeoniqController->getProduct($request,$product_id);
        //convert to json
        $product_details = json_decode($product_details->content(), true);
        //if $product_details['error'] is existing, means there is an error
        if(isset($product_details['error'])) {   
            return response()->json([
                'status' => 400,
                'message' => $product_details['error']
            ], 400);
        } else {
            //if $product_details['status'] is error, means there is an error
            if($product_details['status'] == 'error') {
                return response()->json([
                    'status' => 400,
                    'message' => $product_details['message']
                ], 400);
            } else {
                $product_details = $product_details['data'];
                $product_details['price'] = "0.00";//this is redeem product, so price is 0
                $product_details['item_type'] = "redeem";//this is redeem product, so item_type is redeem
                $product_details['redeem_id'] = $id;
            }
        }

        // Save the redeemed item to the database
        $newRedeemItem = new \App\Models\RedeemItem();
        $newRedeemItem->redeem_id = $id;
        $newRedeemItem->customer_id = $customer_id;
        $newRedeemItem->value = $filteredRedeemItem['value'];
        $newRedeemItem->redeemPoint = $filteredRedeemItem['redeemPoint'];
        $newRedeemItem->type = $filteredRedeemItem['type'];
        $newRedeemItem->description = $filteredRedeemItem['description'];
        $newRedeemItem->json_array = json_encode($filteredRedeemItem);
        $newRedeemItem->item_sku = $item_sku; // Store the extracted itemSku
        $newRedeemItem->save();

        \Log::info('Redeem item saved');
    
        // Deduct the redeemed points from customer's balance
        // $customer->cashback_reward_points -= $redeem_point;
        // $customer->save();

        return response()->json([
            'status' => 200,
            'message' => 'Item redeemed successfully',
            'description' => 'Redirect to product details, please use product_details to redirect',
            'data' => $filteredRedeemItem,
            // 'points_deducted' => $filteredRedeemItem['redeemPoint'],
            // 'remaining_points' => $customer->cashback_reward_points / 100,
            'product_details' => $product_details
        ], 200);
    }

    public function checkCustomerWelcomeVoucher($customer_id) {

        $customer = \App\Models\Customer::where('id', $customer_id)->first();

        if (!$customer) {
            return response()->json([
                'status' => 400,
                'message' => 'Customer not found.',
            ], 400);
        }

        // Check if customer has already received welcome vouchers successfully
        if (WelcomeVoucherTransaction::hasReceivedWelcomeVouchers($customer_id)) {
            //log the message
            \Log::info('Welcome vouchers have already been credited to this customer.', ['customer_id' => $customer_id]);
            return response()->json([
                'status' => 400,
                'message' => 'Welcome vouchers have already been credited to this customer.',
            ], 400);
        }

        // Check if there's already a pending transaction for this customer
        $pendingTransaction = WelcomeVoucherTransaction::where('customer_id', $customer_id)
            ->where('status', 'pending')
            ->first();
            
        if ($pendingTransaction) {
            // Check if pending transaction is old (more than 5 minutes), consider it failed
            if ($pendingTransaction->created_at->diffInMinutes(now()) > 5) {
                $pendingTransaction->markAsFailed('Transaction timeout - exceeded 5 minutes');
                \Log::warning('Marking old pending transaction as failed for customer: ' . $customer_id);
                // Continue with new transaction below
            } else {
                \Log::info('Welcome voucher transaction is already in progress for this customer.', ['customer_id' => $customer_id]);
                return response()->json([
                    'status' => 400,
                    'message' => 'Welcome voucher transaction is already in progress for this customer.',
                    'created_at' => $pendingTransaction->created_at,
                    'minutes_elapsed' => $pendingTransaction->created_at->diffInMinutes(now())
                ], 400);
            }
        }
        else {  //perform TransactionTopUpMulticommit
           
            if(config('app.env') == 'production') {
                // $outletID = 'b48c4c7d-9b36-47cb-a658-5455e1e47bc5';//Koppiku Plaza Mont Kiara Outlet prod
                $campaignID = 'e35634f8-ca46-4392-a3bf-d5404fef68c9';//loyalty prod

                // $voucher_campaign_id = '95ed5cf2-2559-4576-890f-6a7e247fafc8';
    
                //top up id = 7b919b48-23b9-484f-860e-e8a10b514641
            } else {
                // $outletID = 'f838ad95-c6c6-42c4-b382-bf152cd47fa7';//Koppiku Demo Outlet staging
                $campaignID = '69045ba2-f310-40cd-a110-a665a956b16e';//loyalty staging

                // $voucher_campaign_id = 'f54eec0e-9ca8-4cb9-b0e1-ef52746ffd71';
            }

            $advocadoVoucher = AdvocadoVouchers::where('zdiscount_id', '!=', null)
            ->where('zdiscount_id', '!=', 0)
            ->where('is_welcome_voucher', 1)
            ->get();


            if(empty($advocadoVoucher)) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Welcome voucher not found',
                ], 404);
            }
            
            $transactionsTopup = [];

            foreach($advocadoVoucher as $advocadoVoucher) {

                $isValid = true;
                $get_optionId = $advocadoVoucher->top_up;

                // Instead of throwing exceptions, set a flag
                if (is_string($get_optionId)) {
                    $get_optionId = json_decode($get_optionId, true);
                } elseif (!is_array($get_optionId)) {
                    // Log::error('Invalid top_up format for voucher:' , $voucher_campaign_id);
                    $isValid = false;
                }


                $campaign_id = '';

                if ($isValid && !empty($get_optionId) && isset($get_optionId[0]['id'])) {
                    $get_optionId = $get_optionId[0]['id'];

                    $campaign_id = $advocadoVoucher->campaign_id;
                    //loop $advocadoVoucher->quantity times
                    for($i = 0; $i < $advocadoVoucher->quantity; $i++) {
                        $transactionsTopup[] = [
                            'campaignId' => $advocadoVoucher->campaign_id,
                            'optionId' => $get_optionId,
                            'campaignType' => 'voucher',
                        ];
                    }
                }
            }

            // Create a pending transaction log entry
            $welcomeTransaction = WelcomeVoucherTransaction::create([
                'customer_id' => $customer->id,
                'customer_crm_id' => $customer->crm_id,
                'advocado_vouchers' => $transactionsTopup,
                'status' => 'pending'
            ]);

            $advocadoResponse = $this->advocadoService->getToken();
            $token = $advocadoResponse['access_token']['value'];

            $commit_data = [];
            $commit_data['token'] = $token;
            $multicommit_id_request = $this->advocadoService->generateMulticommitID($commit_data);
            $multicommit_id = $multicommit_id_request['data'];
            
            // Store the multicommit ID in our transaction log
            $welcomeTransaction->update(['multicommit_id' => $multicommit_id]);
            
            //then get the campaign using $campaign_id || also create function from this controller to do this
            $outletID = $this->getLocationsByCampaignId($campaign_id, $commit_data, @$customer->currentLocation->name);

            $data = [
                'token' => $token,
                'customerId' => $customer->crm_id,
                'multiCommitId' => $multicommit_id,
                'outletId' => $outletID,
                'cashierName' => 'Koppiku Cashier',
                'pin' => '8888',
                'receiptNo' => $customer->id,
                'salesDateTime' => now()->toISOString(),
                'total' => 0,
                'terminalName' => 'Koppiku APP',
                'transactionsTopup' => json_encode($transactionsTopup),
                'transactionsRedemption' => json_encode([]),
                'salesDetails'  => json_encode([]),
                'transactionsOffer' => json_encode([]),
            ];

            //log data
            \Log::info('Transacting top up multicommit');
            \Log::info($data);

            $response = $this->advocadoService->transactTopUpMulticommit($data);
            $responseArray = $response->json();

            if ($responseArray['code'] == 200 && $responseArray['status'] == 'success') {
                // Mark transaction as successful
                $welcomeTransaction->markAsSuccess($responseArray);

                $customer->welcome_voucher = 1;
                $customer->save();

                \Log::info('Welcome voucher transaction successful for customer: ' . $customer->id);
                
                return response()->json([
                    'status' => 200,
                    'message' => 'Welcome voucher transacted successfully',
                    'transaction_id' => $welcomeTransaction->id
                ], 200);
            } else {
                // Mark transaction as failed
                $errorMessage = 'Error transacting top up multicommit: ' . ($responseArray['message'] ?? 'Unknown error');
                $welcomeTransaction->markAsFailed($errorMessage, $responseArray);
                
                //log error
                \Log::error('Error transacting top up multicommit for customer: ' . $customer->id);
                \Log::error($responseArray);

                return response()->json([
                    'status' => 400,
                    'message' => 'Error transacting top up multicommit',
                    'transaction_id' => $welcomeTransaction->id
                ], 400);
            }
        }
    }

    public function getVouchersList(Request $request, $customer_id) {

        //if request apply_method is existing, then use it, otherwise use default 'T'
        if($request->apply_method) {
            $apply_method = $request->apply_method;
        } else {
            $apply_method = 'T';
        }

        $advocadoResponse = $this->advocadoService->getToken();
        $advocadoResponseArray = $advocadoResponse->json();
        $token = $advocadoResponseArray['access_token']['value'];
        
        $customer = \App\Models\Customer::where('id', $customer_id)->first();
        if (!$customer) {
            return response()->json([
                'status' => 400,
                'message' => 'User not found',
            ], 400);
        }


        $api_response = $this->advocadoService->getCustomerDataByCustomerId([
            'customerId'  => $customer->crm_id,
            'token' => $token
        ]);

        $response = $api_response;

        // Check if we have a valid response
        if (!isset($response['code']) || $response['code'] != 200 || !isset($response['data']['campaignBalances'])) {
            return response()->json([
                'status' => $response['code'] ?? 500,
                'message' => 'Error fetching customer data or no campaign balances found',
                'data' => []
            ], $response['code'] ?? 500);
        }

        // Extract campaign balances
        $campaignBalances = $response['data']['campaignBalances'];
        // Filter the campaign balances to get only vouchers
        $vouchers = array_filter($campaignBalances, function($item) {
            return isset($item['campaignType']) && $item['campaignType'] === 'voucher';
        });


        // Map to include all fields from the voucher objects
        $filteredVouchers = array_map(function($item) use ($customer,$apply_method) {

            //check if campaignID is existing in advocado_vouchers table and has zdiscount_id value, if yes then continue, if not then break
            //where whereNotNull('zdiscount_id') or where zdiscount_id != 0
            $voucher = \App\Models\AdvocadoVouchers::where('campaign_id', $item['campaignId'])
            ->whereNotNull('zdiscount_id')
            ->where('zdiscount_id', '!=', 0)
            ->where('zdiscount_id', '!=', null)
            ->first();


            //check if $customer->advocado_active_voucher_id is existing and is equal to $item['campaignId'], if yes then continue then add is_active field
            if($customer->advocado_active_voucher_id == $item['campaignId']) {
                $activated = true;
            }
            else{
                $activated = false;
            }
            
            if($voucher && $voucher->zdiscount && $voucher->zdiscount->zq_vouchers && $voucher->zdiscount->zq_vouchers->apply_method == $apply_method) {
            
                if($item['vouchers'] != 0){
                    
                    return [
                        'campaignId' => $item['campaignId'],
                        'campaignType' => $item['campaignType'],
                        'name' => $item['name'],
                        'description' => $item['description'],  
                        'expireDate' => $item['expireDate'],
                        'vouchers' => $item['vouchers'],
                        'itemPrice' => $item['itemPrice'],
                        'activated' => $activated,
                        'discount_code' => $voucher->zdiscount->zq_vouchers->code ?? null,
                        // Include any other fields that might be available
                    ];  
                }

            }   
            
        }, $vouchers);

        //remove null from $filteredVouchers
        $filteredVouchers = array_filter($filteredVouchers, function($item) {
            return $item !== null;
        });

        // if(config('app.env') == 'production') {//show if production
        //     return response()->json([
        //         'status' => $response['code'],
        //         'message' => $response['status'],
        //         'data' => [], // Re-index the array
        //     ], $response['code']);
        // } else {//show if staging
            return response()->json([
                'status' => $response['code'],
                'message' => $response['status'],
                'data' => array_values($filteredVouchers), // Re-index the array
            ], $response['code']);
        // }

    }

    public function getSingleVoucher(Request $request, $customer_id = null) {

        $validator = \Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $id = $request->id;

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];
        $response = $this->advocadoService->merchantCampaignList($data);

        // Filter the response to get only vouchers
        $vouchers = array_filter($response['data'], function($item) {
            return $item['type'] === 'voucher';
        });

        // Find the voucher by ID
        $voucher = array_filter($vouchers, function($item) use ($id) {
            return $item['id'] === $id;
        });

        // Check if the voucher exists
        if (empty($voucher)) {
            return response()->json([
                'status' => 404,
                'message' => 'Voucher not found',
            ], 404);
        }

        // Get the first (and only) voucher from the filtered result
        $voucher = array_values($voucher)[0];

        //check if $filteredVoucher['id'] is existing in advocado_vouchers table and has zdiscount_id value, if yes then continue, if not then break
        $voucher_z = \App\Models\AdvocadoVouchers::where('campaign_id', $voucher['id'])->whereNotNull('zdiscount_id')->first();

        if(!$voucher_z) {
            return response()->json([
                'status' => 404,
                'message' => 'Voucher does not have discount id.',
            ], 404);
        }
        // Map to include only the specified fields
        $filteredVoucher = [
            'itemName' => $voucher['itemName'],
            'voucherType' => $voucher['voucherType'],
            'voucherValue' => $voucher['voucherValue'],
            'type' => $voucher['type'],
            'name' => $voucher['name'],
            'description' => $voucher['description'],
            'startDate' => $voucher['startDate'],
            'endDate' => $voucher['endDate'],
            'daysToExpire' => $voucher['daysToExpire'],
            'expiryDate' => $voucher['expiryDate'],
            'currency' => $voucher['currency'],
            'id' => $voucher['id'],
            'category' => $voucher['category'],
        ];

        return response()->json([
            'status' => 200,
            'message' => 'Voucher retrieved successfully',
            'data' => $filteredVoucher,
        ], 200);
    }

    public function activateVoucher(Request $request) {
        $validator = \Validator::make($request->all(), [
            'id' => 'required',
            'customer_id' => 'required|exists:customers,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $id = $request->id;

        $voucher = \App\Models\AdvocadoVouchers::where('campaign_id', $id)->whereNotNull('zdiscount_id')->first();

        if(!$voucher) {
            return response()->json([   
                'status' => 404,
                'message' => 'Voucher does not have discount id.',
            ], 404);
        }
        //check if customer has active voucher, if yes then return error
        $customer = \App\Models\Customer::where('id', $request->customer_id)->first();
        //check if same voucher is already activated then deactivate but if different then say already activated    

        $cart_check = \App\Models\Cart::where('user_id', $customer->id)->get();
        $cart_check_discount_code = [];
        
        foreach($cart_check as $cart){
            if($cart->discount_code != null){
                $cart_check_discount_code[] = $cart->discount_code;
            }
        }

        if($customer->advocado_active_voucher_id || count($cart_check_discount_code) > 0) {
            if($customer->advocado_active_voucher_id == $voucher->campaign_id) {
                // $customer->advocado_active_voucher_id = null;
                // $customer->save();

                $cart = \App\Models\Cart::where('user_id', $customer->id)
                ->whereNotNull('voucher_id')
                ->first();

                if($cart) {
                    //remove discount
                    $zeoniq = new ZeoniqDiscountController();
                    $currentDiscountCode = $cart->voucher->disc_code;
                    $zeoniq->removeDiscount(new Request(['customer_id' => $cart->user_id, 'discount_code' => $currentDiscountCode]));

                    //update saved_discount_code to null
                    $cart_with_voucher = \App\Models\Cart::where('user_id', $customer->id)
                    ->whereNotNull('saved_discount_code')
                    ->get();

                    if(count($cart_with_voucher) > 0){
                        foreach($cart_with_voucher as $cart_voucher){
                            $cart_voucher->saved_discount_code = '';
                            $cart_voucher->save();
                        }
                    }
                }

                return response()->json([
                    'status' => 200,
                    'message' => 'Voucher deactivated successfully',
                ], 200);
            }
            else{
                // Switching to a different voucher: remove current discount, then apply the new one
                $zeoniq = new ZeoniqDiscountController();
                $removeRequest = new Request(['customer_id' => $customer->id]);
                $removeResult = $zeoniq->removeDiscount($removeRequest);

                // Only treat as failure if it's an actual error (5xx); warning (no discount in cart) is ok
                if ($removeResult->getStatusCode() >= 500) {
                    return $removeResult;
                }

                // Apply the new voucher: redeem and update customer
                $discount_code = $voucher->zdiscount->disc_code;
                $discountRequest = new Request([
                    'customer_id' => $customer->id,
                    'discount_code' => $discount_code
                ]);
                $zeoniqDiscountController = new ZeoniqDiscountController();
                $discountResult = $zeoniqDiscountController->redeem($discountRequest);

                if ($discountResult->getStatusCode() !== 200) {
                    return $discountResult;
                }

                $customer->advocado_active_voucher_id = $voucher->campaign_id;
                $customer->save();

                return response()->json([
                    'status' => 200,
                    'message' => 'Voucher switched and recalculated successfully',
                ], 200);
            }
        }
        else{
            //validate the discount using findDiscountCode
            $discount_code = $voucher->zdiscount->disc_code;
            
            // Create a new request with required parameters
            $discountRequest = new Request([
                'customer_id' => $customer->id,
                'discount_code' => $discount_code
            ]);

            // Initialize ZeoniqDiscountController
            $zeoniqDiscountController = new ZeoniqDiscountController();
            
            // Call the redeem function
            $discountResult = $zeoniqDiscountController->redeem($discountRequest);
            
            // Check if the discount application was successful
            if ($discountResult->getStatusCode() !== 200) {
                return $discountResult;
            }

            // If successful, activate the voucher
            $customer->advocado_active_voucher_id = $voucher->campaign_id;
            $customer->save();
        }

        return response()->json([
            'status' => 200,
            'message' => 'Voucher activated successfully',
        ], 200);
    }

    public function getMerchantOutlet() {
        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];
        $response = $this->advocadoService->getMerchantOutletID($data);

        return $response;
    }

    public function getRewardPoints($mobile_no) {

        $query = Customer::select('id','mobile_no', 'cashback_reward_points', 'cashback_prev_reward_points')
        ->where('mobile_no', $mobile_no)
        ->first();

        if(!$query){
            return response()->json([
                'status' => 404,
                'message' => 'Customer not found',
            ], 404);
        }

        $advocadoResponse = $this->advocadoService->getToken();
        $token = $advocadoResponse['access_token']['value'];
        $data = [
            'token' => $token,
        ];
        $response = $this->advocadoService->merchantCampaignList($data);

        //use getCustomerDataByCustomerId_onCustomerTable to get the customer data
        $customerDataResponse = $this->advocadoService->getCustomerDataByCustomerId_onCustomerTable($data, $query->id);

         $getExpiredDate = '';
         $getPoints = '';
        //check if customerDataResponse is not null
        if (!$customerDataResponse) {
            $getExpiredDate = '';
        }
        else{
            //get data from customerDataResponse
            $customerData = $customerDataResponse->json();
            $customerData = $customerData['data'];
            $getMembership = $customerData['membership'];
            $campaignBalances = $customerData['campaignBalances'];

            //look through $campaignBalances and get the expired date
            foreach($campaignBalances as $campaignBalance){
                if($campaignBalance['campaignType'] == 'loyalty'){
                    $getExpiredDate = $campaignBalance['expireDate'];
                    $getPoints = $campaignBalance['points'];
                }
            }

            $getExpiredDate = $getExpiredDate ?? '-';
            $getPoints = $getPoints ?? 0;
            //expected result is 2026-03-15T14:02:43.791Z, covert to readable format with timezone
            if($getExpiredDate == '-'){
                $getExpiredDate = '-';
            }
            else{
                $getExpiredDate = date('Y-m-d H:i:s', strtotime($getExpiredDate));
            }

            //check if customer has cart and has redeem_id, if yes then get all the cart
            $carts = \App\Models\Cart::where('user_id', $query->id)
            ->whereNotNull('redeem_id')
            ->select('id', 'redeem_id')
            ->get();

            if(count($carts) > 0){
                foreach($carts as $cart){
                    //check if customer_id has redeemItem, if yes then get all the redeemItem
                    $redeemItem = \App\Models\RedeemItem::where('customer_id', $query->id)
                    ->where('redeem_id', $cart->redeem_id)
                    ->first();

                    if($redeemItem){
                        $getPoints -= $redeemItem->redeemPoint;
                    }
                }
            }

            //query save cashback_reward_points
            $query->cashback_reward_points = $getPoints * 100;
            $query->save();

        }

        return response()->json([
            'status' => 200,
            'message' => 'Success',
            'data' => $query,
            'points' => $getPoints
        ], 200);

    }

    private function apiRequest($request) {

        $url = $request['api_endpoint'];
        $method = $request['method'];
        $token = $request['token'];
        $payload = $request['payload'];

        $curl = curl_init();

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
            ],
        ];

        // Include payload for POST requests
        if ($method === 'POST' && isset($payload) &&  $payload != "[]") {
            $options[CURLOPT_POSTFIELDS] = $payload;
        }

        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            curl_close($curl);

            $error = [
                "code"  =>  500,
                "status"    =>  "failed",
                "data" =>   [
                    "message"   =>  $error_msg
                ]
            ];

            return $error;
        }

        curl_close($curl);

        return $response;
    }

    public function getLocationsByCampaignId($campaign_id, $commit_data, $currentLocation) {
        //get merchantCampaignList from advocado service
        $merchantCampaignList = $this->advocadoService->merchantCampaignList($commit_data);

        //then get the campaign using $campaign_id
        $campaign = array_filter($merchantCampaignList['data'], function($item) use ($campaign_id) {
            return $item['id'] === $campaign_id;
        });

        // Get the first element of the filtered array
        $campaign = reset($campaign);

        if (!$campaign || !isset($campaign['enabledOutlets'])) {
            if(config('app.env') == 'production') {
                $outletID = 'b48c4c7d-9b36-47cb-a658-5455e1e47bc5';//Koppiku Plaza Mont Kiara Outlet prod
            } else {
                $outletID = 'f838ad95-c6c6-42c4-b382-bf152cd47fa7';//Koppiku Demo Outlet staging
            }

            return $outletID;
        }

        // \Log::info('Current Location: ' . $currentLocation);
        // \Log::info('Available Outlets:', $campaign['enabledOutlets']);

        // Special case for IIUM/UIA
        if (stripos($currentLocation, 'iium') !== false || stripos($currentLocation, 'uia') !== false) {
            foreach ($campaign['enabledOutlets'] as $outlet) {
                if (stripos($outlet['outletName'], 'International Islamic University Malaysia') !== false) {

                    // dd($outlet['outletId'],$outlet['outletName'],$currentLocation,$campaign['enabledOutlets']);

                    return $outlet['outletId'];
                }
            }
        }

        $outletID = '';
        $outletName = '';
        $bestMatch = null;
        $bestMatchScore = 0;

        // Normalize the current location by removing extra spaces and converting to lowercase
        $currentLocation = strtolower(trim(preg_replace('/\s+/', ' ', $currentLocation)));
        $currentLocationWords = explode(' ', $currentLocation);

        // Find the outlet that best matches the current location name
        foreach ($campaign['enabledOutlets'] as $outlet) {
            // \Log::info('Checking outlet: ' . $outlet['outletName']);
            
            // Normalize the outlet name
            $outletName = strtolower(trim(preg_replace('/\s+/', ' ', $outlet['outletName'])));
            $outletWords = explode(' ', $outletName);
            
            // Calculate match score based on word matches
            $matchScore = 0;
            foreach ($currentLocationWords as $word) {
                if (strlen($word) < 3) continue; // Skip very short words
                foreach ($outletWords as $outletWord) {
                    if (strlen($outletWord) < 3) continue; // Skip very short words
                    if (stripos($outletWord, $word) !== false || stripos($word, $outletWord) !== false) {
                        $matchScore += 1;
                    }
                }
            }
            
            // Normalize score by dividing by the number of words
            $matchScore = $matchScore / max(count($currentLocationWords), count($outletWords));
            
            // \Log::info('Match score for ' . $outlet['outletName'] . ': ' . $matchScore);
            
            if ($matchScore > $bestMatchScore) {
                $bestMatchScore = $matchScore;
                $bestMatch = $outlet;
            }
        }

        if ($bestMatch && $bestMatchScore > 0.5) { // Require at least 50% match
            $outletID = $bestMatch['outletId'];
            $outletName = $bestMatch['outletName'];
            // \Log::info('Best match found: ' . $outletName . ' with score: ' . $bestMatchScore);
        } else {
            // \Log::info('No good match found, looking for Koppiku Plaza Mont Kiara');
            // if no match, look for Koppiku Plaza Mont Kiara
            foreach ($campaign['enabledOutlets'] as $outlet) {
                if (stripos($outlet['outletName'], 'Koppiku Plaza Mont Kiara') !== false) {
                    $outletID = $outlet['outletId'];
                    $outletName = $outlet['outletName'];
                    // \Log::info('Fallback match found: ' . $outletName);
                    break;
                }
            }
        }

        if($outletID == ''){
            if(config('app.env') == 'production') {
                $outletID = 'b48c4c7d-9b36-47cb-a658-5455e1e47bc5';//Koppiku Plaza Mont Kiara Outlet prod
            } else {
                $outletID = 'f838ad95-c6c6-42c4-b382-bf152cd47fa7';//Koppiku Demo Outlet staging
            }

            return $outletID;
        }

        // \Log::info('Final result - ID: ' . $outletID . ', Name: ' . $outletName);
        // dd($outletID, $outletName, $currentLocation, $campaign['enabledOutlets']);

        return $outletID;
    }

    /**
     * Void welcome voucher transactions by range
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function voidWelcomeVoucherTransactions(Request $request)
    {
        try {
            // Validate request parameters
            $request->validate([
                'type' => 'required|in:id_range,multicommit_ids',
                'start_id' => 'required_if:type,id_range|integer|min:1',
                'end_id' => 'required_if:type,id_range|integer|min:1|gte:start_id',
                'multicommit_ids' => 'required_if:type,multicommit_ids|array|min:1',
                'multicommit_ids.*' => 'string',
                'reason' => 'nullable|string|max:255',
            ]);

            // Get transactions based on type
            if ($request->type === 'id_range') {
                $transactions = \App\Models\WelcomeVoucherTransaction::getByIdRange(
                    $request->start_id,
                    $request->end_id
                );
            } else {
                $transactions = \App\Models\WelcomeVoucherTransaction::getByMulticommitIds(
                    $request->multicommit_ids
                );
            }

            if ($transactions->isEmpty()) {
                return response()->json([
                    'status' => 404,
                    'message' => 'No eligible transactions found for voiding',
                    'data' => [
                        'type' => $request->type,
                        'criteria' => $request->type === 'id_range' 
                            ? ['start_id' => $request->start_id, 'end_id' => $request->end_id]
                            : ['multicommit_ids' => $request->multicommit_ids]
                    ]
                ], 404);
            }

            // Get Advocado token
            $advocadoResponse = $this->advocadoService->getToken();
            $advocadoResponseArray = $advocadoResponse->json();
            
            if (!isset($advocadoResponseArray['access_token']['value'])) {
                return response()->json([
                    'status' => 500,
                    'message' => 'Failed to get Advocado authentication token',
                ], 500);
            }

            $token = $advocadoResponseArray['access_token']['value'];
            $results = [];
            $successCount = 0;
            $failureCount = 0;
            $redeemedCount = 0;

            // Process each transaction
            foreach ($transactions as $transaction) {
                try {
                    $voidData = [
                        'token' => $token,
                        'multiCommitId' => $transaction->multicommit_id,
                        'cashierName' => 'Koppiku Admin',
                    ];

                    \Log::info('Voiding transaction', [
                        'transaction_id' => $transaction->id,
                        'multicommit_id' => $transaction->multicommit_id,
                        'customer_id' => $transaction->customer_id
                    ]);

                    $response = $this->advocadoService->voidTransaction($voidData);
                    $responseArray = $response->json();

                    if ($responseArray['code'] == 200 && $responseArray['status'] == 'success') {
                        // Mark transaction as voided and save the void response
                        $transaction->markAsVoided($responseArray, $request->reason);
                        $successCount++;
                        
                        $results[] = [
                            'transaction_id' => $transaction->id,
                            'multicommit_id' => $transaction->multicommit_id,
                            'customer_id' => $transaction->customer_id,
                            'status' => 'voided',
                            'message' => 'Successfully voided',
                            'void_response' => $responseArray
                        ];
                    } else {
                        // Check if the error indicates the transaction is already redeemed
                        $errorMessage = $responseArray['message'] ?? '';
                        $isRedeemed = $this->isAlreadyRedeemedError($errorMessage, $responseArray);
                        
                        if ($isRedeemed) {
                            // Mark as redeemed (cannot be voided)
                            $enhancedRedeemedResponse = array_merge($responseArray, [
                                'void_metadata' => [
                                    'void_attempted_at' => now()->toISOString(),
                                    'reason' => $request->reason,
                                    'void_type' => 'manual_void',
                                    'void_status' => 'redeemed',
                                    'detected_reason' => 'Transaction already redeemed'
                                ]
                            ]);
                            
                            $transaction->markVoidRedeemed($enhancedRedeemedResponse, $request->reason);
                            $redeemedCount++;
                            
                            $results[] = [
                                'transaction_id' => $transaction->id,
                                'multicommit_id' => $transaction->multicommit_id,
                                'customer_id' => $transaction->customer_id,
                                'status' => 'redeemed',
                                'message' => 'Transaction already redeemed - cannot be voided',
                                'void_response' => $enhancedRedeemedResponse
                            ];
                        } else {
                            // Regular failed void
                            $enhancedFailedResponse = array_merge($responseArray, [
                                'void_metadata' => [
                                    'void_attempted_at' => now()->toISOString(),
                                    'reason' => $request->reason,
                                    'void_type' => 'manual_void',
                                    'void_status' => 'failed'
                                ]
                            ]);
                            
                            $transaction->markVoidFailed($enhancedFailedResponse, $request->reason);
                            $failureCount++;
                            
                            $results[] = [
                                'transaction_id' => $transaction->id,
                                'multicommit_id' => $transaction->multicommit_id,
                                'customer_id' => $transaction->customer_id,
                                'status' => 'failed',
                                'message' => $errorMessage,
                                'void_response' => $enhancedFailedResponse
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    // Save the exception details as a void response
                    $exceptionResponse = [
                        'code' => 500,
                        'status' => 'error',
                        'message' => 'Exception occurred: ' . $e->getMessage(),
                        'exception' => [
                            'message' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'trace' => $e->getTraceAsString()
                        ],
                        'void_metadata' => [
                            'void_attempted_at' => now()->toISOString(),
                            'reason' => $request->reason,
                            'void_type' => 'manual_void',
                            'void_status' => 'exception'
                        ],
                        'timestamp' => now()->toISOString()
                    ];
                    
                    $transaction->markVoidException($exceptionResponse, $request->reason);
                    
                    $failureCount++;
                    $results[] = [
                        'transaction_id' => $transaction->id,
                        'multicommit_id' => $transaction->multicommit_id,
                        'customer_id' => $transaction->customer_id,
                        'status' => 'failed',
                        'message' => 'Exception occurred: ' . $e->getMessage(),
                        'void_response' => $exceptionResponse
                    ];
                    
                    \Log::error('Error voiding transaction', [
                        'transaction_id' => $transaction->id,
                        'multicommit_id' => $transaction->multicommit_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return response()->json([
                'status' => 200,
                'message' => "Void operation completed. Success: {$successCount}, Failed: {$failureCount}, Already Redeemed: {$redeemedCount}",
                'data' => [
                    'summary' => [
                        'total_processed' => $transactions->count(),
                        'successful' => $successCount,
                        'failed' => $failureCount,
                        'already_redeemed' => $redeemedCount
                    ],
                    'results' => $results
                ]
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error in voidWelcomeVoucherTransactions', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'Internal server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if the error response indicates the transaction is already redeemed
     *
     * @param string $errorMessage
     * @param array $responseArray
     * @return bool
     */
    private function isAlreadyRedeemedError(string $errorMessage, array $responseArray): bool
    {
        // Common error messages that indicate already redeemed transactions
        $redeemedIndicators = [
            'already redeemed',
            'already used',
            'already consumed',
            'transaction already processed',
            'voucher already redeemed',
            'points already redeemed',
            'balance already used',
            'cannot void redeemed',
            'redeemed transaction',
            'transaction is redeemed',
            'voucher is redeemed',
            'already spent',
            'already utilized',
            'transaction consumed',
            'voucher consumed',
            'points consumed',
            'balance consumed',
            'not allow to void already redeemed voucher transactions',
            'not allow to void already redeemed',
            'cannot void already redeemed',
            'void not allowed for redeemed'
        ];

        $errorMessageLower = strtolower($errorMessage);
        
        // Check if any redeemed indicator is in the error message
        foreach ($redeemedIndicators as $indicator) {
            if (strpos($errorMessageLower, $indicator) !== false) {
                return true;
            }
        }

        // Check for specific error codes that might indicate redeemed status
        $code = $responseArray['code'] ?? null;
        $status = $responseArray['status'] ?? '';
        
        // Some APIs return specific codes for already redeemed transactions
        if (in_array($code, [409, 422, 423]) && strpos($errorMessageLower, 'already') !== false) {
            return true;
        }

        // Check for specific Advocado error patterns
        if (isset($responseArray['data']['error']) && 
            strpos(strtolower($responseArray['data']['error']), 'redeemed') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Export welcome voucher transactions to CSV
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function exportWelcomeVoucherTransactionsCsv(Request $request)
    {
        // Get query parameters for filtering
        $fromId = $request->input('from_id');
        $toId = $request->input('to_id');
        
        // Build the query
        $query = WelcomeVoucherTransaction::with('customer');
        
        // Exclude failed transactions
        $query->where('status', '!=', 'failed');
        
        // Apply ID range filtering if provided
        if ($fromId !== null) {
            $query->where('id', '>=', $fromId);
        }
        
        if ($toId !== null) {
            $query->where('id', '<=', $toId);
        }
        
        // Get transactions ordered by ID for consistent results
        $transactions = $query->orderBy('id', 'asc')->get();
        
        // Count unique customers
        $uniqueCustomerCount = $transactions->pluck('customer_id')->unique()->count();
        
        // Generate filename with filter info if applicable
        $filename = 'welcome_voucher_transactions_export_' . now()->format('Ymd_His');
        if ($fromId !== null || $toId !== null) {
            $filename .= '_filtered';
        }
        $filename .= '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            'Transaction ID',
            'Customer ID',
            'CRM ID',
            'Country Code',
            'Mobile No',
            'Customer Name',
            'Advocado Vouchers',
            'Multi Commit ID',
            'Status',
            'Void Status',
            'Void Reason',
            'Void Response',
            'Processed At',
            'Voided At',
            'Created At',
            'Updated At'
        ];

        $callback = function () use ($transactions, $columns, $uniqueCustomerCount, $fromId, $toId) {
            $file = fopen('php://output', 'w');
            
            // Add header information
            fputcsv($file, ['Welcome Voucher Transactions Export']);
            fputcsv($file, ['Generated on: ' . now()->format('d/m/Y h:i a')]);
            fputcsv($file, ['Total Records: ' . $transactions->count()]);
            fputcsv($file, ['Total Customers: ' . $uniqueCustomerCount]);
            
            // Add filter information if applied
            if ($fromId !== null || $toId !== null) {
                $filterInfo = 'Filter: Transaction ID';
                if ($fromId !== null && $toId !== null) {
                    $filterInfo .= " from {$fromId} to {$toId}";
                } elseif ($fromId !== null) {
                    $filterInfo .= " >= {$fromId}";
                } elseif ($toId !== null) {
                    $filterInfo .= " <= {$toId}";
                }
                fputcsv($file, [$filterInfo]);
            }
            
            fputcsv($file, []); // Empty line
            
            // Output the table header
            fputcsv($file, $columns);

            foreach ($transactions as $transaction) {
                $customer = $transaction->customer;
                
                fputcsv($file, [
                    $transaction->id,
                    $transaction->customer_id,
                    $customer ? $customer->crm_id : 'N/A',
                    $customer ? $customer->country_code : 'N/A',
                    $customer ? $customer->mobile_no : 'N/A',
                    $customer ? trim($customer->first_name . ' ' . $customer->last_name) : 'N/A',
                    $transaction->advocado_vouchers ? json_encode($transaction->advocado_vouchers) : 'N/A',
                    $transaction->multicommit_id ?? 'N/A',
                    $transaction->status ?? 'N/A',
                    $transaction->void_status ?? 'N/A',
                    $transaction->void_reason ?? 'N/A',
                    $transaction->void_response ? json_encode($transaction->void_response) : 'N/A',
                    $transaction->processed_at ? $transaction->processed_at->format('Y-m-d H:i:s') : 'N/A',
                    $transaction->voided_at ? $transaction->voided_at->format('Y-m-d H:i:s') : 'N/A',
                    $transaction->created_at->format('Y-m-d H:i:s'),
                    $transaction->updated_at->format('Y-m-d H:i:s')
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

}
