<?php

namespace App\Services;

use Exception;

class ZeoniqService
{
    protected $subscriptionId;
    protected $fullOpenApiUrl;
    protected $fullOpenApiKey;
    protected $fullOpenApiModCode;
    protected $externalOrderUrl;
    protected $externalOrderKey;
    protected $externalOrderModCode;

    public function __construct()
    {
        $this->subscriptionId = config('zeoniq.subscription_id');
        
        // Full Open API configs
        $this->fullOpenApiUrl = config('zeoniq.fullopenapi.url');
        $this->fullOpenApiKey = config('zeoniq.fullopenapi.key');
        $this->fullOpenApiModCode = config('zeoniq.fullopenapi.mod_code');
        
        // External Order API configs
        $this->externalOrderUrl = config('zeoniq.external_order.url');
        $this->externalOrderKey = config('zeoniq.external_order.key');
        $this->externalOrderModCode = config('zeoniq.external_order.mod_code');
    }

    /****************/
    /* EXTERNAL ORDER API */
    /****************/

    /**
     * Get Menu from External Order API
     * 
     * @param string $locCode Location/Branch code
     * @return array
     * @throws Exception
     */
    public function getMenu(string $locCode): array
    {
        return $this->getExternalOrderCURL('/api/outletorder/getmenu', [
            'LocCode' => $locCode
        ]);
    }

    /**
     * Get Blocked Items from External Order API
     * 
     * @param string $locCode Location/Branch code
     * @return array Array of blocked item codes
     * @throws Exception
     */
    public function getBlockedItems(string $locCode): array
    {
        return $this->getExternalOrderCURL('/api/outletorder/getblockeditems', [
            'LocCode' => $locCode
        ]);
    }

    /**
     * Handle Menu Notification Webhook
     * 
     * @param string $storeId Platform Store Id
     * @param string $locCode Location/Branch code
     * @param string $notifyChangesFlag MenuUpdate or ItemBlocked
     * @return array
     * @throws Exception
     */
    public function handleMenuNotify(
        string $storeId,
        string $locCode,
        string $notifyChangesFlag
    ): array {
        $data = [
            'StoreId' => $storeId,
            'LocCode' => $locCode,
            'NotifyChangesFlag' => $notifyChangesFlag
        ];

        return $this->postExternalOrderCURL('/MenuNotify', $data);
    }

    /**
     * Submit Order to External Order API
     * 
     * @param array $orderData Order data following OutletOrder schema
     * @return array
     * @throws Exception
     */
    public function submitOrder(array $orderData): array
    {
        return $this->postExternalOrderCURL('/api/outletorder/submitorder', $orderData);
    }

    /****************/
    /* FULL OPEN API */
    /****************/
    
    /**
     * Get Product Items from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter
     * @param bool $includeProductItemImage
     * @param bool $includeProductItemSupplier
     * @return array
     * @throws Exception
     */
    public function getProductItems(
        ?string $rowVersion = null,
        ?array $filter = null,
        bool $includeProductItemImage = false,
        bool $includeProductItemSupplier = false
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'IncludeProductItemImage' => $includeProductItemImage,
            'IncludeProductItemSupplier' => $includeProductItemSupplier
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductitem', $data);
    }

    /**
     * Get Product Brands from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - BrandCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductBrands(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductbrand', $data);
    }

    /**
     * Get Product Categories from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - CatgCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductCategories(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductcategory', $data);
    }

    /**
     * Get Product Departments from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - DeptCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductDepartments(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductdepartment', $data);
    }

    /**
     * Get Product Groups from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - ProdGrpCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductGroups(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductgroup', $data);
    }

    /**
     * Get Product Classes from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - ClassCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductClasses(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductclass', $data);
    }

    /**
     * Get Product Seasons from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - SeasonCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductSeasons(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductseason', $data);
    }

    /**
     * Get Product Colors from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - ColorCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductColors(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductcolor', $data);
    }

    /**
     * Get Product Sizes from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - SizeGrpCode, SizeCode, InactiveFlag
     * @return array
     * @throws Exception
     */
    public function getProductSizes(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductsize', $data);
    }

    /**
     * Get Product UOMs from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - UOMCode
     * @return array
     * @throws Exception
     */
    public function getProductUOMs(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductuom', $data);
    }

    /**
     * Get Product Attributes from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - AttrCode
     * @return array
     * @throws Exception
     */
    public function getProductAttributes(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductattribute', $data);
    }

    /**
     * Get Product User Defines from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - UDGCode
     * @return array
     * @throws Exception
     */
    public function getProductUserDefines(
        ?string $rowVersion = null,
        ?array $filter = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductUserDefine', $data);
    }

    /**
     * Get Locations from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getLocations(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        // If no filter is provided, create a default one that gets all active locations
        if (empty($filter)) {
            $filter = [
                'logic' => 'and',
                'filters' => [
                    [
                        'field' => 'StatusFlag',
                        'operator' => 'eq',
                        'value' => '1'
                    ]
                ]
            ];
        }

        $data = [
            'filter' => $filter
        ];

        // Only add these if they're provided
        if ($rowVersion !== null) {
            $data['RowVersion'] = $rowVersion;
        }
        if ($pageSize !== null) {
            $data['PageSize'] = $pageSize;
        }


        $response = $this->postFullOpenCURL('/api/external/general/getlocation', $data);


        return $response;
    }

    /**
     * Get discounts from Zeoniq API
     */
    public function getDiscounts(?string $rowVersion = null, ?array $filter = null, ?int $pageSize = null): array
    {
        $params = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getdiscount', $params);
    }

    /**
     * Get POS Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - POSId, LocCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getPos(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getpos', $data);
    }

    /**
     * Get POS User Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - POSUserId, GenderCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getPosUsers(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getposuser', $data);
    }

    /**
     * Get Customer Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - CustomerCode, RegionCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getCustomers(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getcustomer', $data);
    }

    /**
     * Get Supplier Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - SupplierCode, RegionCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getSuppliers(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getsupplier', $data);
    }

    /**
     * Get Payment Term Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - PayTermCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getPaymentTerms(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getpaymentterm', $data);
    }

    /**
     * Get Currency Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - CurrCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getCurrencies(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getcurrency', $data);
    }

    /**
     * Get Tender Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - TenderCode, CustCreditFlag
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getTenders(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        // Convert boolean values to strings for the API
        if ($filter && isset($filter['filters'])) {
            foreach ($filter['filters'] as &$filterItem) {
                if ($filterItem['field'] === 'CustCreditFlag') {
                    $filterItem['value'] = $filterItem['value'] ? 'true' : 'false';
                }
            }
        }

        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/gettender', $data);
    }

    /**
     * Get Tax Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - TaxCode, TypeFlag
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getTaxes(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/gettax', $data);
    }

    /**
     * Get Product Modifiers from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - ModifierCode, InactiveFlag
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getProductModifiers(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getproductmodifier', $data);
    }

    /**
     * Get Price List from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - PriceListCode, InactiveFlag
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getPriceLists(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getpricelist', $data);
    }

    /**
     * Get Price List Conditions from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - PriceListCode, ItemCode
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getPriceListConditions(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getpricelistcondition', $data);
    }

    /**
     * Get Voucher Type Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - VchTypeCode, InactiveFlag
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getVoucherTypes(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getvouchertype', $data);
    }

    /**
     * Get Voucher Master from Full Open API
     * 
     * @param string|null $rowVersion
     * @param array|null $filter Filter fields - VchNo, VchTypeCode, StatusFlag
     * @param int|null $pageSize
     * @return array
     * @throws Exception
     */
    public function getVouchers(
        ?string $rowVersion = null,
        ?array $filter = null,
        ?int $pageSize = null
    ): array {
        $data = array_filter([
            'RowVersion' => $rowVersion,
            'filter' => $filter,
            'PageSize' => $pageSize
        ]);

        return $this->postFullOpenCURL('/api/external/general/getvoucher', $data);
    }

    /****************/
    /* GENERAL ZEONIQ METHODS */
    /****************/
    /**
     * Make a POST request using CURL for Full Open API
     */
    protected function postFullOpenCURL(string $endpoint, array $data): array
    {
        return $this->postCURL(
            $this->fullOpenApiUrl . $endpoint,
            $data,
            $this->fullOpenApiKey,
            $this->fullOpenApiModCode
        );
    }

    /**
     * Make a GET request using CURL for Full Open API
     */
    protected function getFullOpenCURL(string $endpoint, array $params = []): array
    {
        return $this->getCURL(
            $this->fullOpenApiUrl . $endpoint,
            $params,
            $this->fullOpenApiKey,
            $this->fullOpenApiModCode
        );
    }

    /**
     * Make a POST request using CURL for External Order API
     */
    protected function postExternalOrderCURL(string $endpoint, array $data): array
    {
        return $this->postCURL(
            $this->externalOrderUrl . $endpoint,
            $data,
            $this->externalOrderKey,
            $this->externalOrderModCode
        );
    }

    /**
     * Make a GET request using CURL for External Order API
     */
    protected function getExternalOrderCURL(string $endpoint, array $params = []): array
    {
        return $this->getCURL(
            $this->externalOrderUrl . $endpoint,
            $params,
            $this->externalOrderKey,
            $this->externalOrderModCode
        );
    }

    /**
     * Base POST CURL method
     * 
     * @param string $url
     * @param array $data
     * @param string $apiKey
     * @param string $modCode
     * @return array
     * @throws Exception
     */
    private function postCURL(string $url, array $data, string $apiKey, string $modCode): array
    {
        try {
            $jsonData = json_encode($data);
            
            // Generate signature using API key + request body
            $signature = hash('sha256', $apiKey . $jsonData);
            
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $jsonData,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'SubscriptionId: ' . $this->subscriptionId,
                    'ModCode: ' . $modCode,
                    'Signature: ' . $signature
                ],
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $err = curl_error($curl);
            curl_close($curl);

            if ($err) {
                throw new Exception("CURL Error: " . $err);
            }


            // Decode JSON response
            $decodedResponse = json_decode($response, true);
            
            // Check if JSON decode failed
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON response: " . $response);
            }

            // If response is not an array or is null, wrap it in one
            if (!is_array($decodedResponse) || is_null($decodedResponse)) {
                return ['data' => $decodedResponse ?? $response];
            }

            return $decodedResponse;
        } catch (Exception $e) {
            throw new Exception("POST Request Failed: " . $e->getMessage());
        }
    }

    /**
     * Base GET CURL method
     * 
     * @param string $url
     * @param array $params
     * @param string $apiKey
     * @param string $modCode
     * @return array
     * @throws Exception
     */
    private function getCURL(string $url, array $params, string $apiKey, string $modCode): array
    {
        try {
            $queryString = http_build_query($params);
            $fullUrl = $url . ($queryString ? "?{$queryString}" : '');
            
            // Generate signature using only API key
            $signature = hash('sha256', $apiKey);
            
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $fullUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'SubscriptionId: ' . $this->subscriptionId,
                    'ModCode: ' . $modCode,
                    'Signature: ' . $signature
                ],
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $err = curl_error($curl);
            curl_close($curl);

            if ($err) {
                throw new Exception("CURL Error: " . $err);
            }


            // Decode JSON response
            $decodedResponse = json_decode($response, true);
            
            // Check if JSON decode failed
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON response: " . $response);
            }

            // If response is not an array, wrap it in one
            if (!is_array($decodedResponse)) {
                return ['data' => $decodedResponse];
            }

            return $decodedResponse;
        } catch (Exception $e) {
            throw new Exception("GET Request Failed: " . $e->getMessage());
        }
    }

    /**
     * Get Nearest Location from coordinates
     * 
     * @param float $latitude User's latitude
     * @param float $longitude User's longitude
     * @return array|null
     * @throws Exception
     */
    public function getNearestLocation(float $latitude, float $longitude): ?array
    {
        try {
            // Get all active locations
            $locations = $this->getLocations(filter: [
                'logic' => 'and',
                'filters' => [
                    [
                        'field' => 'StatusFlag',
                        'operator' => 'eq',
                        'value' => '1'
                    ]
                ]
            ]);



            if (empty($locations['Result'])) {
                return null;
            }

            $nearestLocation = null;
            $shortestDistance = PHP_FLOAT_MAX;

            foreach ($locations['Result'] as $location) {
                // Skip locations without proper address data
                if (empty($location['Address1']) || $location['Address1'] === '-') {
                    continue;
                }

                // Get coordinates for location address using Google Geocoding API
                $locationCoords = $this->getCoordinatesFromAddress(
                    $this->formatAddress($location)
                );


                if (!$locationCoords) {
                    continue;
                }

                // Calculate distance using Haversine formula
                $distance = $this->calculateDistance(
                    $latitude,
                    $longitude,
                    $locationCoords['lat'],
                    $locationCoords['lng']
                );

                if ($distance < $shortestDistance) {
                    $shortestDistance = $distance;
                    $nearestLocation = [
                        'location' => $location,
                        'distance' => round($distance, 2),
                        'coordinates' => $locationCoords
                    ];
                }
            }


            return $nearestLocation;
        } catch (Exception $e) {
            \Log::error('Get Nearest Location Error', [
                'message' => $e->getMessage()
            ]);
            throw new Exception("Failed to get nearest location: " . $e->getMessage());
        }
    }

    /**
     * Format full address from location data
     */
    private function formatAddress(array $location): string
    {
        $parts = array_filter([
            $location['Address1'],
            $location['Address2'],
            $location['Address3'],
            $location['AddCity'],
            $location['AddPostal'],
            $location['StateCode'] ?? '',
            $location['CountryCode'] ?? ''
        ], fn($part) => !empty($part) && $part !== '-');

        return implode(', ', $parts);
    }

    /**
     * Calculate distance between two points using Haversine formula
     */
    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371; // Radius of the earth in km

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta/2) * sin($latDelta/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta/2) * sin($lonDelta/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Get coordinates from address using Google Geocoding API
     */
    private function getCoordinatesFromAddress(string $address): ?array
    {
        $apiKey = config('services.google.maps_api_key');
        $address = urlencode($address);
        
        $url = "https://maps.googleapis.com/maps/api/geocode/json?address={$address}&key={$apiKey}";
        
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        
        if ($data['status'] === 'OK') {
            return $data['results'][0]['geometry']['location'];
        }
        
        return null;
    }

    public function getExternalOrderUrl()
    {
        return $this->externalOrderUrl;
    }
} 