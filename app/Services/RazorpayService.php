<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RazorpayService
{
    public function isConfigured(): bool
    {
        return store_setting('razorpay_enabled', '0') === '1'
            && ! empty(store_setting('razorpay_key_id'))
            && ! empty(store_setting('razorpay_key_secret'));
    }

    public function keyId(): string
    {
        return (string) store_setting('razorpay_key_id', '');
    }

    public function keySecret(): string
    {
        return (string) store_setting('razorpay_key_secret', '');
    }

    public function createOrder(float $amountInr, string $receipt): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Razorpay is not configured or enabled.');
        }

        $response = Http::withBasicAuth($this->keyId(), $this->keySecret())
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round($amountInr * 100),
                'currency' => 'INR',
                'receipt' => $receipt,
                'payment_capture' => 1,
            ]);

        if (! $response->successful()) {
            $err = $response->json('error.description') ?? $response->body();
            throw new \RuntimeException('Razorpay order creation failed: '.$err);
        }

        return $response->json();
    }

    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = $this->keySecret();
        if (! $secret || ! $orderId || ! $paymentId || ! $signature) {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function testCredentials(string $keyId, string $keySecret): array
    {
        $response = Http::withBasicAuth($keyId, $keySecret)
            ->timeout(12)
            ->get('https://api.razorpay.com/v1/orders?count=1');

        if ($response->successful()) {
            return ['ok' => true, 'message' => 'Razorpay API credentials verified successfully!'];
        }

        $err = $response->json('error.description') ?? 'Invalid Razorpay Key ID or Secret.';

        return ['ok' => false, 'message' => $err];
    }
}
