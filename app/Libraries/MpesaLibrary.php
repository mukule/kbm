<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Client;
use CodeIgniter\Log\Logger;

class MpesaLibrary
{
    private $consumerKey;
    private $consumerSecret;
    private $businessShortCode;
    private $passKey;
    private $callbackURL;
    private $statusURL;
    private $client;
    private $logger;
    private $isProduction;

    public function __construct()
    {
        $this->consumerKey = env('CONSUMER_KEY');
        $this->consumerSecret = env('CONSUMER_SECRET');
        $this->businessShortCode = env('SHORTCODE');
        $this->passKey = env('PASS_KEY');
        $this->callbackURL = self::callbackEndpoint()['url'] ?? null;
        $this->statusURL = env('STATUS_URL');
        // Which Safaricom system the keys in .env belong to: MPESA_ENV = sandbox | production.
        // Kept apart from CI_ENVIRONMENT, so a production site can still use test keys.
        $mpesaEnv = strtolower(trim((string) env('MPESA_ENV', '')));
        $this->isProduction = ($mpesaEnv !== '' ? $mpesaEnv : env('CI_ENVIRONMENT')) === 'production';

        $this->client = service('curlrequest');
        $this->logger = service('logger');
    }

    /**
     * Secret carried in the callback URL. Only Safaricom learns the URL (we send it
     * with each STK push), so a callback without it is not from them.
     * Set MPESA_CALLBACK_TOKEN to choose it; otherwise it is derived from the API secrets.
     */
    public static function callbackToken(): string
    {
        $token = trim((string) env('MPESA_CALLBACK_TOKEN', ''));

        return $token !== ''
            ? $token
            : substr(hash_hmac('sha256', 'kbm-mpesa-callback', (string) env('CONSUMER_SECRET') . '|' . (string) env('PASS_KEY')), 0, 32);
    }

    /**
     * Where Safaricom posts payment results, as ['url' => ..., 'base' => ..., 'source' => 'config'|'ngrok'],
     * or null when there is no public address (payments then can't be confirmed).
     *  - CALLBACK_BASE_URL in .env: the site's public https address (production).
     *  - otherwise the running ngrok tunnel (`ngrok http 8080`), read from ngrok's local API.
     * The path avoids words Daraja rejects in callback URLs ("mpesa", "safaricom", ...).
     */
    public static function callbackEndpoint(bool $refresh = false): ?array
    {
        static $cached = false;
        if ($cached !== false && ! $refresh) {
            return $cached;
        }

        $base   = rtrim(trim((string) env('CALLBACK_BASE_URL', '')), '/');
        $source = 'config';

        if ($base === '') {
            $base   = self::ngrokUrl() ?? '';
            $source = 'ngrok';
            if ($base !== '') {
                // Keep any sub-folder the app is served from (e.g. http://localhost/kbm/).
                $path = trim((string) parse_url(config('App')->baseURL, PHP_URL_PATH), '/');
                $base .= $path !== '' ? '/' . $path : '';
            }
        }

        if ($base === '' || ! str_starts_with($base, 'https://')) {
            return $cached = null;
        }

        return $cached = [
            'url'    => $base . '/payments/notify?t=' . self::callbackToken(),
            'base'   => $base,
            'source' => $source,
        ];
    }

    /** Public https address of the local ngrok tunnel to this app, if ngrok is running. */
    public static function ngrokUrl(): ?string
    {
        $ctx  = stream_context_create(['http' => ['timeout' => 1]]);
        $json = @file_get_contents((string) env('NGROK_API', 'http://127.0.0.1:4040') . '/api/tunnels', false, $ctx);
        $data = $json ? json_decode($json, true) : null;
        if (empty($data['tunnels'])) {
            return null;
        }

        // Prefer the tunnel pointing at this app's port.
        $port  = (string) (parse_url(config('App')->baseURL, PHP_URL_PORT) ?: 80);
        $found = null;
        foreach ($data['tunnels'] as $t) {
            $url = (string) ($t['public_url'] ?? '');
            if (! str_starts_with($url, 'https://')) {
                continue;
            }
            $addr = (string) ($t['config']['addr'] ?? '');
            if (preg_match('/:' . preg_quote($port, '/') . '$/', $addr) || $addr === $port) {
                return rtrim($url, '/');
            }
            $found ??= rtrim($url, '/');
        }

        return $found;
    }

    private function getBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    public function getAccessToken()
    {
        try {
            $url = $this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials';
            $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);

            $response = $this->client->request('GET', $url, [
                'headers' => [
                    'Authorization' => 'Basic ' . $credentials
                ]
            ]);

            $result = json_decode($response->getBody(), true);
            if (isset($result['access_token'])) {
                return $result['access_token'];
            }

            log_message('error', 'Failed to get access token: ' . json_encode($result));
            return null;
        } catch (\Exception $e) {
            log_message('error', 'Access Token Error: ' . $e->getMessage());
            return null;
        }
    }

    private function generatePassword()
    {
        $timestamp = date('YmdHis');
        $passwordString = $this->businessShortCode . $this->passKey . $timestamp;
        return [
            'password' => base64_encode($passwordString),
            'timestamp' => $timestamp
        ];
    }

   
    public function initiateStkPush($amount, $phone, $accountReference)
{
    if (! $this->callbackURL) {
        // Without a public address Safaricom can't tell us the payment went through.
        log_message('error', 'STK push not sent: no public callback URL. Start ngrok (ngrok http 8080) or set CALLBACK_BASE_URL.');
        return ['error' => 'no_callback'];
    }

    $accessToken = $this->getAccessToken();
    if (!$accessToken) {
        return ['error' => 'Access token unavailable'];
    }

    $passwordData = $this->generatePassword();
    $password = $passwordData['password'];
    $timestamp = $passwordData['timestamp'];

    // Normalize Safaricom phone number
    if (preg_match('/^0[17][0-9]{8}$/', $phone)) {
        $phone = '254' . substr($phone, 1);
    } elseif (!preg_match('/^254[17][0-9]{8}$/', $phone)) {
        return ['error' => 'Invalid phone number format. Use 07XXXXXXXX or 2547XXXXXXXX'];
    }

    // The amount is decided by Settings → Payments (test mode = KSh 1); whole shillings only.
    $amountToUse = max(1, (int) $amount);

    $url = $this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest';

    $payload = [
        'BusinessShortCode' => $this->businessShortCode,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => $amountToUse,
        'PartyA' => $phone,
        'PartyB' => $this->businessShortCode,
        'PhoneNumber' => $phone,
        'CallBackURL' => $this->callbackURL,
        'AccountReference' => $accountReference,
        'TransactionDesc' => "Payment for {$accountReference}"
    ];

    // Log without the callback secret.
    log_message('info', 'STK Push Request: ' . json_encode(['CallBackURL' => strtok($this->callbackURL, '?')] + $payload));

    try {
        $response = $this->client->request('POST', $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json'
            ],
            'json' => $payload
        ]);

        $result = json_decode($response->getBody(), true);
        log_message('info', 'STK Push Response: ' . json_encode($result));

        return isset($result['ResponseCode']) && $result['ResponseCode'] === '0'
            ? $result + ['AmountSent' => $amountToUse]
            : ['error' => 'STK Push failed', 'details' => $result];
    } catch (\Exception $e) {
        log_message('error', 'Exception in STK Push: ' . $e->getMessage());
        return ['error' => 'An error occurred while processing payment'];
    }
}


    public function queryStkPushStatus(string $checkoutRequestID): array
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return ['error' => 'Access token unavailable'];
        }

        $timestamp = date('YmdHis');
        $password = base64_encode($this->businessShortCode . $this->passKey . $timestamp);

        $url = $this->getBaseUrl() . '/mpesa/stkpushquery/v1/query';

        $payload = [
            'BusinessShortCode' => $this->businessShortCode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestID
        ];

        log_message('info', 'STK Push Query Payload: ' . json_encode($payload));

        try {
            $response = $this->client->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json'
                ],
                'json' => $payload
            ]);

            $result = json_decode($response->getBody(), true);
            log_message('info', 'STK Push Query Response: ' . json_encode($result));

            return $result;
        } catch (\Exception $e) {
            log_message('error', 'STK Push Query Exception: ' . $e->getMessage());
            return ['error' => 'Query failed', 'details' => $e->getMessage()];
        }
    }
}
