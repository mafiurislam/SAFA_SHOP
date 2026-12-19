<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;

class ShiprocketService
{
    public function isConfigured(): bool
    {
        return store_setting('shiprocket_enabled', '0') === '1'
            && ! empty(store_setting('shiprocket_email'))
            && ! empty(store_setting('shiprocket_password'));
    }

    public function authenticate(?string $email = null, ?string $password = null): string
    {
        $email = $email ?: (string) store_setting('shiprocket_email', '');
        $password = $password ?: (string) store_setting('shiprocket_password', '');

        if (! $email || ! $password) {
            throw new \RuntimeException('Shiprocket credentials are missing.');
        }

        $response = Http::timeout(15)->post('https://apiv2.shiprocket.in/v1/external/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        if (! $response->successful() || ! $response->json('token')) {
            $err = $response->json('message') ?? 'Shiprocket authentication failed.';
            throw new \RuntimeException($err);
        }

        $token = (string) $response->json('token');
        SiteSetting::setValue('shiprocket_token', $token);

        return $token;
    }

    public function createOrder(Order $order): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Shiprocket integration is not enabled or configured.');
        }

        $token = (string) store_setting('shiprocket_token', '');
        if (! $token) {
            $token = $this->authenticate();
        }

        $order->loadMissing('items');
        $orderItems = $order->items->map(fn ($item) => [
            'name' => $item->product_name.' ('.$item->variant_label.')',
            'sku' => 'PM-'.($item->variant_id ?? $item->id),
            'units' => $item->quantity,
            'selling_price' => $item->unit_price,
            'discount' => 0,
            'tax' => 0,
        ])->values()->toArray();

        $payload = [
            'order_id' => $order->order_number,
            'order_date' => $order->created_at->format('Y-m-d H:i'),
            'pickup_location' => store_setting('shiprocket_pickup_location', 'Primary'),
            'billing_customer_name' => $order->customer_name,
            'billing_last_name' => '',
            'billing_address' => $order->delivery_address,
            'billing_city' => 'Kalna',
            'billing_pincode' => $order->delivery_pincode ?: '713409',
            'billing_state' => 'West Bengal',
            'billing_country' => 'India',
            'billing_email' => $order->user?->email ?: 'customer@safashop.in',
            'billing_phone' => $order->customer_phone,
            'shipping_is_billing' => true,
            'order_items' => $orderItems,
            'payment_method' => $order->payment_method === 'cod' ? 'COD' : 'Prepaid',
            'sub_total' => $order->total_amount,
            'length' => 20,
            'breadth' => 15,
            'height' => 10,
            'weight' => 0.5,
        ];

        $response = Http::withToken($token)
            ->timeout(20)
            ->post('https://apiv2.shiprocket.in/v1/external/orders/create/adhoc', $payload);

        if ($response->status() === 401) {
            $token = $this->authenticate();
            $response = Http::withToken($token)
                ->timeout(20)
                ->post('https://apiv2.shiprocket.in/v1/external/orders/create/adhoc', $payload);
        }

        if (! $response->successful()) {
            $msg = $response->json('message') ?? $response->body();
            throw new \RuntimeException('Shiprocket order sync failed: '.$msg);
        }

        $data = $response->json();
        $order->update([
            'shiprocket_order_id' => (string) ($data['order_id'] ?? ''),
            'shiprocket_shipment_id' => (string) ($data['shipment_id'] ?? ''),
            'shiprocket_awb' => (string) ($data['awb_code'] ?? ''),
            'shiprocket_courier' => (string) ($data['courier_name'] ?? ''),
            'shiprocket_status' => (string) ($data['status'] ?? 'CREATED'),
        ]);

        return $data;
    }
}
