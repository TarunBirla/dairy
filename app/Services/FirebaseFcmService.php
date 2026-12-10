<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseFcmService
{
    /**
     * Send a push notification to a User's saved FCM device token.
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): bool
    {
        if (empty($user->fcm_token)) {
            return false;
        }

        $result = $this->sendToToken($user->fcm_token, $title, $body, $data);

        // Clear stale/unregistered tokens so we don't keep retrying dead devices.
        if (!($result['success'] ?? false) && ($result['unregistered'] ?? false)) {
            $user->forceFill([
                'fcm_token' => null,
                'fcm_token_updated_at' => null,
            ])->saveQuietly();
        }

        return (bool) ($result['success'] ?? false);
    }

    /**
     * Send a push notification via FCM HTTP v1 API to a specific device token.
     */
    public function sendToToken(string $fcmToken, string $title, string $body, array $data = []): array
    {
        $credentials = $this->loadCredentials();
        if (!$credentials) {
            return ['success' => false, 'error' => 'Firebase credentials not found or invalid.'];
        }

        $projectId = $credentials['project_id'] ?? null;
        if (!$projectId) {
            return ['success' => false, 'error' => 'Firebase project_id missing in credentials.'];
        }

        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'Failed to obtain Firebase OAuth2 access token.'];
        }

        // FCM HTTP v1 requires all data map values to be strings.
        $stringData = [];
        foreach ($data as $key => $value) {
            $stringData[(string) $key] = is_scalar($value) || $value === null
                ? (string) $value
                : json_encode($value);
        }

        $payload = [
            'message' => [
                'token' => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $stringData,
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => 'smartdairy_collections',
                        'sound' => 'default',
                    ],
                ],
            ],
        ];

        try {
            $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message_id' => $response->json('name'),
                ];
            }

            $errorCode = $response->json('error.details.0.errorCode')
                ?? $response->json('error.status')
                ?? 'UNKNOWN';

            $unregistered = in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true)
                || $response->status() === 404;

            Log::warning('FCM send failed', [
                'status' => $response->status(),
                'error_code' => $errorCode,
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'unregistered' => $unregistered,
                'error' => $response->json('error.message') ?? $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('FCM send exception: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Load Firebase service account JSON from configured path.
     */
    protected function loadCredentials(): ?array
    {
        $configuredPath = config('services.firebase.credentials');
        if (!$configuredPath) {
            return null;
        }

        $path = $this->resolvePath($configuredPath);
        if (!is_file($path)) {
            Log::warning('Firebase credentials file missing at: ' . $path);
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            Log::warning('Firebase credentials JSON is malformed.');
            return null;
        }

        return $decoded;
    }

    protected function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
            return $path;
        }
        return base_path($path);
    }

    /**
     * Obtain and cache a Google OAuth2 access token using JWT assertion.
     */
    protected function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'firebase_fcm_oauth_token_' . md5($credentials['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claims}";
            $signature = '';
            $signed = openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

            if (!$signed) {
                Log::error('Failed to sign Firebase JWT assertion with OpenSSL.');
                return null;
            }

            $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(8)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (!$response->successful()) {
                Log::error('Failed to exchange Firebase JWT for OAuth2 token', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            return $response->json('access_token');
        });
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
