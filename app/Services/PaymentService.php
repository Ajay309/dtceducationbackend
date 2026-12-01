<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    private const API = 'https://api.razorpay.com/v1';

    // amount paise me. Razorpay order ka ID return karta h
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): string
    {
        $key = config('services.razorpay.key_id');
        $secret = config('services.razorpay.key_secret');

        if (blank($key) || blank($secret)) {
            Log::error('Razorpay keys are not configured.');
            throw new PaymentGatewayException('Razorpay keys are not configured.');
        }

        try {
            $response = Http::withBasicAuth($key, $secret)
                ->acceptJson()
                ->timeout(15)
                ->post(self::API . '/orders', [
                    'amount'   => $amountPaise,
                    'currency' => 'INR',
                    'receipt'  => $receipt,   // max 40 characters
                    'notes'    => $notes,
                ]);
        } catch (ConnectionException $e) {
            Log::error('Razorpay unreachable', ['error' => $e->getMessage()]);
            throw new PaymentGatewayException('Could not reach Razorpay.', 0, $e);
        }

        if ($response->failed() || blank($response->json('id'))) {
            Log::error('Razorpay order create failed', ['status' => $response->status(), 'body' => $response->json()]);
            throw new PaymentGatewayException('Razorpay rejected the order.');
        }

        return $response->json('id');
    }

    /**
     * Razorpay webhook signature = HMAC-SHA256(raw body, webhook secret)
     */
    public function verifySignature(string $rawBody, ?string $signature): bool
    {
        $secret = config('services.razorpay.webhook_secret');

        if (empty($secret) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Checkout popup ke success ka signature = HMAC-SHA256("order_id|payment_id", KEY SECRET).
     * Ye webhook secret se alag h: yahan API key_secret lagta h.
     */
    public function verifyPaymentSignature(string $razorpayOrderId, string $paymentId, ?string $signature): bool
    {
        $secret = config('services.razorpay.key_secret');

        if (empty($secret) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $paymentId, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Razorpay se payment ki asli details (status, amount, order_id) mangao.
     * Client ki kisi value par bharosa nahi, amount aur status hamesha yahin se.
     */
    public function fetchPayment(string $paymentId): array
    {
        $key = config('services.razorpay.key_id');
        $secret = config('services.razorpay.key_secret');

        if (blank($key) || blank($secret)) {
            Log::error('Razorpay keys are not configured.');
            throw new PaymentGatewayException('Razorpay keys are not configured.');
        }

        try {
            $response = Http::withBasicAuth($key, $secret)
                ->acceptJson()
                ->timeout(15)
                ->get(self::API . '/payments/' . $paymentId);
        } catch (ConnectionException $e) {
            Log::error('Razorpay unreachable', ['error' => $e->getMessage()]);
            throw new PaymentGatewayException('Could not reach Razorpay.', 0, $e);
        }

        if ($response->failed() || blank($response->json('id'))) {
            Log::error('Razorpay payment fetch failed', ['status' => $response->status(), 'payment_id' => $paymentId]);
            throw new PaymentGatewayException('Could not fetch the payment.');
        }

        return $response->json();
    }
}