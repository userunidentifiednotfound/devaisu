<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Razorpay payments client for event registrations.
 *
 * Talks to Razorpay's REST API over cURL (no SDK and no Composer package), so it
 * runs on shared cPanel hosting. Keys are read from Admin → Settings
 * (system_settings), with config/env fallbacks. Secrets are never logged, echoed
 * or returned to the browser.
 */
final class Razorpay
{
    private const API = 'https://api.razorpay.com/v1';

    public static function currency(): string
    {
        $currency = strtoupper(trim((string) Settings::get('payments.currency', config('payments.currency', 'INR'))));
        return $currency === '' ? 'INR' : $currency;
    }

    public static function keyId(): string
    {
        return trim((string) Settings::get('payments.razorpay_key_id', config('payments.razorpay.key_id', '')));
    }

    public static function keySecret(): string
    {
        return trim((string) Settings::get('payments.razorpay_key_secret', config('payments.razorpay.key_secret', '')));
    }

    public static function webhookSecret(): string
    {
        return trim((string) Settings::get('payments.razorpay_webhook_secret', config('payments.razorpay.webhook_secret', '')));
    }

    /** True only when both the key id and the key secret are present. */
    public static function configured(): bool
    {
        return self::keyId() !== '' && self::keySecret() !== '';
    }

    /**
     * Create an order. Amount is in the smallest currency unit (paise for INR).
     *
     * @param array<string, string|int> $notes
     * @return array{ok: bool, order: ?array, error: ?string}
     */
    public static function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        if (!self::configured()) {
            return ['ok' => false, 'order' => null, 'error' => 'Online payments are not configured yet.'];
        }
        $payload = [
            'amount'          => max(100, $amountPaise),
            'currency'        => self::currency(),
            'receipt'         => mb_substr($receipt, 0, 40),
            'payment_capture' => 1,
            'notes'           => array_map(static fn ($value): string => mb_substr((string) $value, 0, 200), $notes),
        ];
        $response = self::request('POST', '/orders', $payload);
        if (!$response['ok'] || !is_array($response['body'])) {
            return ['ok' => false, 'order' => null, 'error' => $response['error'] ?? 'Could not start the payment.'];
        }
        return ['ok' => true, 'order' => $response['body'], 'error' => null];
    }

    /** @return array{ok: bool, status: int, body: mixed, error: ?string} */
    public static function fetchPayment(string $paymentId): array
    {
        return self::request('GET', '/payments/' . rawurlencode($paymentId));
    }

    /** Checkout signature: HMAC-SHA256 of "order_id|payment_id" with the key secret. */
    public static function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = self::keySecret();
        if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $orderId . '|' . $paymentId, $secret), $signature);
    }

    /** Webhook signature: HMAC-SHA256 of the raw request body with the webhook secret. */
    public static function verifyWebhook(string $payload, ?string $signature): bool
    {
        $secret = self::webhookSecret();
        if ($secret === '' || !is_string($signature) || $signature === '' || $payload === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array{ok: bool, status: int, body: mixed, error: ?string}
     */
    private static function request(string $method, string $path, ?array $payload = null): array
    {
        if (self::keyId() === '' || self::keySecret() === '') {
            return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'Online payments are not configured yet.'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'The PHP cURL extension is required for online payments.'];
        }

        $curl = curl_init(self::API . $path);
        if ($curl === false) {
            return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'The payment gateway could not be reached.'];
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERPWD        => self::keyId() . ':' . self::keySecret(),
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($payload ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $options[CURLOPT_HTTPGET] = true;
        }
        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = (string) curl_error($curl);
        curl_close($curl);

        if ($raw === false) {
            error_log('[AISU] Razorpay request failed: ' . $curlError);
            return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'Could not reach the payment gateway. Please try again.'];
        }

        $body = json_decode((string) $raw, true);
        if ($status < 200 || $status >= 300) {
            $message = is_array($body) && isset($body['error']['description'])
                ? (string) $body['error']['description']
                : 'The payment gateway rejected the request.';
            error_log('[AISU] Razorpay HTTP ' . $status . ' on ' . $path . ': ' . $message);
            return ['ok' => false, 'status' => $status, 'body' => $body, 'error' => $message];
        }

        return ['ok' => true, 'status' => $status, 'body' => $body, 'error' => null];
    }
}
