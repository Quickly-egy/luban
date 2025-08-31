<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Client;
use Illuminate\Support\Facades\Http;

class TabbyService
{
    private string $apiKey;
    private string $baseUrl;
    private array $merchantUrls;

    public function __construct()
    {
        $this->apiKey = config('services.tabby.api_key');
        $this->baseUrl = config('services.tabby.base_url', 'https://api.tabby.ai/api/v2');
        $this->merchantUrls = [
            'success' => config('services.tabby.success_url'),
            'cancel' => config('services.tabby.cancel_url'),
            'failure' => config('services.tabby.failure_url')
        ];
    }

    public function createCheckoutSession(Order $order, Client $client)
    {
        $payload = [
            'payment' => [
                'amount' => (string) $order->final_amount,
                'currency' => 'SAR',
                'description' => "طلب رقم {$order->order_number}",
                'buyer' => [
                    'phone' => $client->phone,
                    'email' => $client->email,
                    'name' => $client->first_name . ' ' . $client->last_name
                ],
                'shipping_address' => [
                    'city' => $order->clientAddress->city,
                    'address' => $order->clientAddress->address_line1 . ' ' . $order->clientAddress->address_line2,
                    'zip' => $order->clientAddress->postal_code
                ],
                'order' => [
                    'reference_id' => $order->order_number,
                    'items' => $this->formatOrderItems($order)
                ],
                'buyer_history' => [
                    'registered_since' => $client->created_at->format('Y-m-d\TH:i:s\Z'),
                    'loyalty_level' => 0
                ],
                'attachment' => [
                    'content_type' => 'application/vnd.tabby.v1+json',
                    'body' => [
                        'insurance_details' => [
                            'client' => [
                                'first_name' => $client->first_name,
                                'last_name' => $client->last_name
                            ]
                        ]
                    ]
                ]
            ],
            'merchant_urls' => $this->merchantUrls
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json'
        ])->post($this->baseUrl . '/checkout', $payload);

        if ($response->successful()) {
            $data = $response->json();
            
            // تحديث الطلب مع بيانات تابي
            $order->update([
                'tabby_payment_id' => $data['payment']['id'],
                'tabby_checkout_url' => $data['configuration']['available_products']['installments'][0]['web_url'] ?? null
            ]);

            return [
                'success' => true,
                'payment_id' => $data['payment']['id'],
                'checkout_url' => $data['configuration']['available_products']['installments'][0]['web_url'] ?? null
            ];
        }

        return [
            'success' => false,
            'message' => 'فشل في إنشاء جلسة الدفع مع تابي',
            'errors' => $response->json()
        ];
    }

    private function formatOrderItems(Order $order): array
    {
        $items = [];

        // إضافة المنتجات
        foreach ($order->orderItems as $item) {
            $items[] = [
                'title' => $item->product->name,
                'quantity' => $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'category' => $item->product->category->name ?? 'other',
                'discount_amount' => '0.00'
            ];
        }

        // إضافة الباقات
        foreach ($order->orderPackages as $package) {
            $items[] = [
                'title' => $package->package->name,
                'quantity' => $package->quantity,
                'unit_price' => (string) $package->unit_price,
                'category' => 'packages',
                'discount_amount' => '0.00'
            ];
        }

        return $items;
    }
} 