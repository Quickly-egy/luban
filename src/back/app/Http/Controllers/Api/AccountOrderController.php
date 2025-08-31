<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AccountOrderController extends Controller
{
    private function loadOrderWithRelations($order)
    {
        return Order::with([
            'orderItems.product:id,name,sku',
            'orderPackages.package:id,name',
            'clientAddress'
        ])
            ->where('id', $order->id)
            ->first();
    }

    private function createOrderItems($order, $items)
    {
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $order->orderItems()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total_price' => $item['unit_price'] * $item['quantity']
            ]);
        }
    }

    private function createOrderPackages($order, $packages)
    {
        foreach ($packages as $packageItem) {
            $package = Package::findOrFail($packageItem['package_id']);
            $order->orderPackages()->create([
                'package_id' => $packageItem['package_id'],
                'quantity' => $packageItem['quantity'],
                'unit_price' => $packageItem['unit_price'],
                'total_price' => $packageItem['unit_price'] * $packageItem['quantity']
            ]);
        }
    }

    private function createOrder($client, $data, $address = null)
    {
        $order = new Order();
        $order->client_id = $client->id;
        $order->client_address_id = $address ? $address->id : null;
        $order->payment_method = $data['payment_method'];
        $order->status = 'pending';
        $order->order_number = Order::generateOrderNumber();
        $order->total_amount = $data['order']['total_amount'];
        $order->shipping_cost = $data['order']['shipping_cost'];
        $order->fees = $data['order']['fees'];
        $order->final_amount = $data['order']['final_amount'];
        $order->currency = $data['order']['currency'];
        $order->save();

        // Delete any existing relationships
        $order->orderItems()->delete();
        $order->orderPackages()->delete();

        // Add new items and packages
        if (!empty($data['order']['items'])) {
            $this->createOrderItems($order, $data['order']['items']);
        }

        if (!empty($data['order']['packages'])) {
            $this->createOrderPackages($order, $data['order']['packages']);
        }

        return $order;
    }

    public function verifyOtpAndCreateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
            'otp' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get cached OTP data
        $cachedData = \Cache::get('order_otp_' . $request->client_id);
        
        if (!$cachedData || $cachedData['otp'] != $request->otp) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or expired OTP'
            ], 400);
        }

        try {
            \DB::beginTransaction();

            $client = Client::findOrFail($request->client_id);
            $orderData = $cachedData['order_data'];

            // Create address if provided
            if (!empty($orderData['address'])) {
                $address = $client->addresses()->create([
                    'address_line1' => $orderData['address']['street'],
                    'address_line2' => $orderData['address']['detailed_address'],
                    'country' => $orderData['address']['country'],
                    'city' => $orderData['address']['city'],
                    'is_default' => true
                ]);
            }

            // Delete any existing orders and their relationships for this client
            Order::where('client_id', $client->id)->each(function($order) {
                $order->orderItems()->delete();
                $order->orderPackages()->delete();
                $order->delete();
            });

            // Create new order
            $order = $this->createOrder($client, $orderData, $address ?? null);

            // Send WhatsApp message
            try {
                $url = 'https://7103.api.greenapi.com/waInstance7103166449/sendMessage/20b6231d113742e8bbe65520a9642739b024707e306d4286b6';

                $message = "مرحباً {$client->first_name} {$client->last_name}،\n";
                $message .= "تم إنشاء طلبك بنجاح!\n";
                $message .= "رقم الطلب: {$order->order_number}\n";
                $message .= "المبلغ الإجمالي: {$order->total_amount} {$order->currency}\n";
                $message .= "تكلفة الشحن: {$order->shipping_cost} {$order->currency}\n";
                $message .= "الرسوم الإضافية: {$order->fees} {$order->currency}\n";
                $message .= "المبلغ النهائي: {$order->final_amount} {$order->currency}\n";
                $message .= "شكراً لك!";

                $data = array(
                    'chatId' => $client->phone . '@c.us',
                    'message' => $message
                );

                $options = array(
                    'http' => array(
                        'header' => "Content-Type: application/json\r\n",
                        'method' => 'POST',
                        'content' => json_encode($data)
                    )
                );

                $context = stream_context_create($options);
                $response = file_get_contents($url, false, $context);
                
                \Log::info('WhatsApp Response: ' . $response);
            } catch (\Exception $e) {
                \Log::error('WhatsApp Error: ' . $e->getMessage());
            }

            \DB::commit();

            // Clear the OTP from cache
            \Cache::forget('order_otp_' . $request->client_id);

            // Load fresh order data
            $order = $this->loadOrderWithRelations($order);

            return response()->json([
                'status' => 'success',
                'message' => 'Account and order created successfully',
                'data' => [
                    'client' => $client,
                    'address' => $address,
                    'order' => $order
                ]
            ], 201);

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function createAccountWithOrder(Request $request)
    {
        // Validate request data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            // Address validation
            'address' => 'required|array',
            'address.street' => 'required|string|max:255',
            'address.detailed_address' => 'required|string|max:255',
            'address.country' => 'required|string|max:100',
            'address.city' => 'required|string|max:100',
            // Order validation
            'order' => 'required|array',
            'order.items' => 'array',
            'order.items.*.product_id' => 'required_with:order.items|exists:products,id',
            'order.items.*.quantity' => 'required_with:order.items|integer|min:1',
            'order.items.*.unit_price' => 'required_with:order.items|numeric|min:0',
            'order.total_amount' => 'required|numeric|min:0',
            'order.shipping_cost' => 'required|numeric|min:0',
            'order.fees' => 'required|numeric|min:0',
            'order.final_amount' => 'required|numeric|min:0',
            'order.currency' => 'required|string|in:USD,OMR,BHD,KWD,QAR,AED,SAR',
            // Package validation
            'order.packages' => 'array',
            'order.packages.*.package_id' => 'required_with:order.packages|exists:packages,id,is_active,1,deleted_at,NULL',
            'order.packages.*.quantity' => 'required_with:order.packages|integer|min:1',
            'order.packages.*.unit_price' => 'required_with:order.packages|numeric|min:0',
            'payment_method' => 'required|string|in:cash,tabby,myfatoorah',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if email already exists
        $existingClient = Client::where('email', $request->email)->first();
        
        if ($existingClient) {
            // Generate OTP
            $otp = mt_rand(100000, 999999);
            
            // Store OTP in cache for 5 minutes
            \Cache::put('order_otp_' . $existingClient->id, [
                'otp' => $otp,
                'order_data' => $request->all()
            ], now()->addMinutes(5));

            return response()->json([
                'status' => 'requires_verification',
                'message' => 'Email already registered. Please verify with OTP.',
                'data' => [
                    'client_id' => $existingClient->id,
                    'otp' => $otp
                ]
            ], 200);
        }

        // Begin transaction to ensure both client and order are created or neither
        try {
            \DB::beginTransaction();

            // Generate random password
            $randomPassword = Str::random(12);

            // Split name into first and last name if not provided
            if (!$request->has('first_name') && !$request->has('last_name')) {
                $nameParts = explode(' ', $request->name, 2);
                $firstName = $nameParts[0];
                $lastName = $nameParts[1] ?? '';
            }

            // Create new client
            $client = Client::create([
                'first_name' => $request->first_name ?? $firstName,
                'last_name' => $request->last_name ?? $lastName,
                'email' => $request->email,
                'password' => Hash::make($randomPassword),
                'phone' => $request->phone,
                'country' => $request->address['country'] ?? 'مصر', // Use address country or default to Egypt
            ]);

            // Create client address
            $address = $client->addresses()->create([
                'address_line1' => $request->address['street'],
                'address_line2' => $request->address['detailed_address'],
                'country' => $request->address['country'],
                'city' => $request->address['city'],
                'is_default' => true
            ]);

            // Create new order
            $order = $this->createOrder($client, $request, $address);

            // Send WhatsApp message
            try {
                $url = 'https://7103.api.greenapi.com/waInstance7103166449/sendMessage/20b6231d113742e8bbe65520a9642739b024707e306d4286b6';

                $message = "مرحباً {$client->first_name} {$client->last_name}،\n";
                $message .= "تم إنشاء حسابك بنجاح!\n";
                $message .= "بيانات تسجيل الدخول:\n";
                $message .= "البريد الإلكتروني: {$client->email}\n";
                $message .= "كلمة المرور: {$randomPassword}\n";
                $message .= "المبلغ الإجمالي: {$order->total_amount} {$order->currency}\n";
                $message .= "تكلفة الشحن: {$order->shipping_cost} {$order->currency}\n";
                $message .= "الرسوم الإضافية: {$order->fees} {$order->currency}\n";
                $message .= "المبلغ النهائي: {$order->final_amount} {$order->currency}\n";
                $message .= "شكراً لتسجيلك معنا!";

                $data = array(
                    'chatId' => $client->phone . '@c.us',
                    'message' => $message
                );

                $options = array(
                    'http' => array(
                        'header' => "Content-Type: application/json\r\n",
                        'method' => 'POST',
                        'content' => json_encode($data)
                    )
                );

                $context = stream_context_create($options);
                $response = file_get_contents($url, false, $context);
                
                \Log::info('WhatsApp Response: ' . $response);
            } catch (\Exception $e) {
                \Log::error('WhatsApp Error: ' . $e->getMessage());
            }

            \DB::commit();

            // Load fresh order data
            $order = $this->loadOrderWithRelations($order);

            return response()->json([
                'status' => 'success',
                'message' => 'Account and order created successfully',
                'data' => [
                    'client' => $client,
                    'password' => $randomPassword,
                    'address' => $address,
                    'order' => $order
                ]
            ], 201);

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create account and order',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}