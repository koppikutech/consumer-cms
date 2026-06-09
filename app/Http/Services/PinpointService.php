<?php

namespace App\Http\Services;

use Aws\Pinpoint\PinpointClient;

class PinpointService
{
    protected $client;

    public function __construct()
    {
        $this->client = new PinpointClient([
            'version' => 'latest',
            'region' => config('services.pinpoint.region'),
            'credentials' => [
                'key' => config('services.pinpoint.key'),
                'secret' => config('services.pinpoint.secret')
            ]
        ]);
    }

    public function sendSMS(string $phoneNumber, string $message)
    {
        try {
            $result = $this->client->sendMessages([
                'ApplicationId' => config('services.pinpoint.application_id'),
                'MessageRequest' => [
                    'Addresses' => [
                        $phoneNumber => [
                            'ChannelType' => 'SMS',
                        ],
                    ],
                    'MessageConfiguration' => [
                        'SMSMessage' => [
                            'Body' => $message,
                            'MessageType' => 'TRANSACTIONAL',
                        ],
                    ],
                ],
            ]);

            // Check the delivery statuss
            \Log::info($result);

            $deliveryStatus = $result->get('MessageResponse')['Result'][$phoneNumber]['DeliveryStatus'] ?? 'PERMANENT_FAILURE';

            if($deliveryStatus === 'SUCCESSFUL'){
                return $deliveryStatus;
            }
            else{
                return $deliveryStatus;
            }


        } catch (\Exception $e) {
            \Log::error('Pinpoint SMS Error: ' . $e->getMessage());
            return false;
        }
    }
}

