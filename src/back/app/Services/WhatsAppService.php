<?php

namespace App\Services;

class WhatsAppService
{
    private $instanceId = '7103166449';
    private $token = '20b6231d113742e8bbe65520a9642739b024707e306d4286b6';
    private $baseUrl = 'https://7103.api.greenapi.com/waInstance';

    public function sendMessage($phone, $message)
    {
        try {
            // Format phone number (remove + and any spaces)
            $phone = preg_replace('/[^0-9]/', '', $phone);
            
            $url = "{$this->baseUrl}{$this->instanceId}/sendMessage/{$this->token}";
            
            $data = [
                'chatId' => $phone . '@c.us',
                'message' => $message
            ];

            $options = [
                'http' => [
                    'header' => "Content-Type: application/json\r\n",
                    'method' => 'POST',
                    'content' => json_encode($data)
                ]
            ];

            $context = stream_context_create($options);
            $response = file_get_contents($url, false, $context);
            
            return json_decode($response, true);
        } catch (\Exception $e) {
            \Log::error('WhatsApp Error: ' . $e->getMessage());
            return false;
        }
    }
}