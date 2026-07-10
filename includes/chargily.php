<?php
/**
 * Minimal Chargily Pay v2 API client using cURL.
 * Docs: https://dev.chargily.com/checkout-api/introduction
 *
 * Requires CHARGILY_API_KEY (secret key) in config/.env
 */
require_once __DIR__ . '/../config/app.php';

define('CHARGILY_BASE_URL', 'https://pay.chargily.net/api/v2');

/**
 * Create a checkout session and return the decoded response (array),
 * or ['error' => '...'] on failure.
 */
function chargily_create_checkout(array $payload): array
{
    $apiKey = env('CHARGILY_API_KEY', '');
    if (!$apiKey) {
        return ['error' => 'CHARGILY_API_KEY is not set in config/.env'];
    }
    if (!function_exists('curl_init')) {
        return ['error' => 'The PHP cURL extension is not enabled on this server. Ask your host to enable ext-curl.'];
    }

    $ch = curl_init(CHARGILY_BASE_URL . '/checkouts');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 20,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        return ['error' => 'Connection error: ' . $curlErr];
    }

    $data = json_decode($response, true) ?: [];

    if ($httpCode >= 400) {
        return ['error' => $data['message'] ?? 'Chargily API error (HTTP ' . $httpCode . ')'];
    }

    return $data;
}

/**
 * Verify an incoming Chargily webhook signature.
 * Chargily signs the raw request body with HMAC-SHA256 using your webhook secret,
 * sent in the "signature" header.
 */
function chargily_verify_webhook_signature(string $rawBody, string $signatureHeader): bool
{
    $secret = env('CHARGILY_WEBHOOK_SECRET', '');
    if (!$secret) {
        return false;
    }
    $expected = hash_hmac('sha256', $rawBody, $secret);
    return hash_equals($expected, $signatureHeader);
}
