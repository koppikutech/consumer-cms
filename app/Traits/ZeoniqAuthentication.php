<?php

namespace App\Traits;

trait ZeoniqAuthentication
{
    protected function getZeoniqHeaders($type = 'external_order')
    {
        $config = config("zeoniq.{$type}");
        
        return [
            'SubscriptionId' => config('zeoniq.subscription_id'),
            'ModCode' => $config['mod_code'],
            'Authorization' => 'Bearer ' . config('zeoniq.webhook_token'),
        ];
    }
    
    protected function generateSignature($requestBody, $type = 'external_order')
    {
        $config = config("zeoniq.{$type}");
        return hash('sha256', $config['key'] . $requestBody);
    }
}