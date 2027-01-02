<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Load Firebase Service Account credentials from environment or local file.
     */
    private static function loadCredentials(): ?array
    {
        $raw = config('services.fcm.credentials_json', env('FIREBASE_CREDENTIALS_JSON'));
        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['client_email']) && !empty($decoded['private_key'])) {
                return $decoded;
            }
            // Also support base64-encoded JSON
            $b64 = base64_decode($raw, true);
            if ($b64 !== false) {
                $decoded = json_decode($b64, true);
                if (is_array($decoded) && !empty($decoded['client_email']) && !empty($decoded['private_key'])) {
                    return $decoded;
                }
            }
        }

        $path = config('services.fcm.credentials_path', env('FIREBASE_CREDENTIALS_PATH'));
        if (!empty($path) && is_file($path)) {
            $decoded = json_decode(file_get_contents($path), true);
            if (is_array($decoded) && !empty($decoded['client_email']) && !empty($decoded['private_key'])) {
                return $decoded;
            }
        }

        return null;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Obtain a cached Google OAuth2 access token for FCM HTTP v1.
     */
    private static function getAccessToken(array $creds): ?string
    {
        return Cache::remember('fcm_oauth_token_' . md5($creds['client_email']), now()->addMinutes(50), function () use ($creds) {
            $now = time();
            $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = self::base64UrlEncode(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signatureInput = $header . '.' . $claims;
            $signature = '';
            $ok = openssl_sign($signatureInput, $signature, $creds['private_key'], 'sha256WithRSAEncryption');
            if (!$ok) {
                Log::warning('FCM: failed to sign JWT');
                return null;
            }

            $jwt = $signatureInput . '.' . self::base64UrlEncode($signature);

            $res = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (!$res->successful()) {
                Log::warning('FCM OAuth error: ' . $res->body());
                return null;
            }

            return $res->json('access_token');
        });
    }

    /**
     * Send a push notification to a single device FCM token.
     */
    public static function sendToToken(string $fcmToken, string $title, string $body, array $data = []): bool
    {
        if (empty($fcmToken)) {
            return false;
        }

        $creds = self::loadCredentials();
        if (!$creds) {
            return false;
        }

        $accessToken = self::getAccessToken($creds);
        if (!$accessToken) {
            return false;
        }

        $projectId = $creds['project_id'] ?? env('FIREBASE_PROJECT_ID', 'twomo-94c39');
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v);
        }

        try {
            $res = Http::withToken($accessToken)
                ->timeout(8)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $fcmToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'channel_id' => 'twomo_alerts',
                                'sound' => 'default',
                            ],
                        ],
                        'data' => $stringData,
                    ],
                ]);

            if (!$res->successful()) {
                Log::warning('FCM send failed: ' . $res->body());
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('FCM exception: ' . $e->getMessage());
            return false;
        }
    }
}
