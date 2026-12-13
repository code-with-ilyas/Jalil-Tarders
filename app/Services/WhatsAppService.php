<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected $token;
    protected $phoneNumberId;
    protected $templateName;
    protected $apiVersion;

    public function __construct()
    {
        $this->token         = config('whatsapp.token');
        $this->phoneNumberId = config('whatsapp.phone_number_id');
        $this->templateName  = config('whatsapp.template_name');
        $this->apiVersion    = config('whatsapp.api_version');
    }

    public function sendBaqayaReminder(Customer $customer, $amount)
    {
        // Number format theek karna (Pakistani format +92)
        $phone = preg_replace('/[^0-9]/', '', $customer->whatsapp_number ?? $customer->phone);
        
        if (str_starts_with($phone, '0')) {
            $phone = '92' . substr($phone, 1);
        } elseif (!str_starts_with($phone, '92') && strlen($phone) === 10) {
            $phone = '92' . $phone;
        }

        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $phone,
            'type'              => 'template',
            'template'          => [
                'name'     => $this->templateName,
                'language' => ['code' => 'en'], // Agar Urdu template banaya hai to 'ur' karein
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $customer->name], // {{1}} Customer Name
                            ['type' => 'text', 'text' => number_format($amount, 2)], // {{2}} Amount
                        ]
                    ]
                ]
            ]
        ];

        try {
            $response = Http::withToken($this->token)->post($url, $payload);
            $responseData = $response->json();

            // Database mein log save karna (Guide Point 9)
            WhatsappLog::create([
                'customer_id' => $customer->id,
                'phone'       => $phone,
                'message'     => json_encode($payload),
                'status'      => $response->successful() ? 'success' : 'failed',
                'response'    => json_encode($responseData),
            ]);

            if ($response->successful()) {
                // Customer ka last sent time update karna
                $customer->update([
                    'last_whatsapp_sent_at' => now(),
                    'baqaya_amount'         => $amount
                ]);
                return ['success' => true, 'message' => 'WhatsApp message sent successfully!'];
            }

            return ['success' => false, 'message' => $responseData['error']['message'] ?? 'Failed to send message.'];

        } catch (\Exception $e) {
            Log::error('WhatsApp API Error: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}