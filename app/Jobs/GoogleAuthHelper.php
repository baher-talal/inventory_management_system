<?php
namespace App\Jobs;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Google Service Account authentication using pure PHP (no external JWT package).
 * Uses PHP's built-in openssl extension to sign RS256 JWT tokens.
 */
class GoogleAuthHelper
{
    /**
     * Get a valid Google OAuth2 access token.
     * Cached for 55 minutes (tokens expire after 60 min).
     */
    public static function getAccessToken(): ?string
    {
        $credPath = storage_path('app/google-credentials.json');
        if (!file_exists($credPath)) {
            return null;
        }

        return Cache::remember('google_sheets_token', 55 * 60, function () use ($credPath) {
            try {
                $creds = json_decode(file_get_contents($credPath), true);

                if (empty($creds['client_email']) || empty($creds['private_key'])) {
                    Log::error('Google credentials file is missing client_email or private_key');
                    return null;
                }

                $jwt = self::buildJwt(
                    $creds['client_email'],
                    $creds['private_key'],
                    'https://www.googleapis.com/auth/spreadsheets'
                );

                return self::exchangeJwtForToken($jwt);

            } catch (\Exception $e) {
                Log::error('Google Auth error: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Build a signed RS256 JWT using PHP's openssl extension.
     */
    private static function buildJwt(string $clientEmail, string $privateKey, string $scope): string
    {
        $now = time();

        // Header
        $header = self::base64UrlEncode(json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ]));

        // Payload (Claim Set)
        $payload = self::base64UrlEncode(json_encode([
            'iss'   => $clientEmail,
            'scope' => $scope,
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $signingInput = $header . '.' . $payload;

        // Sign with RS256 using openssl
        $key = openssl_pkey_get_private($privateKey);
        if (!$key) {
            throw new \Exception('Failed to load private key from credentials file');
        }

        $signature = '';
        $success   = openssl_sign($signingInput, $signature, $key, OPENSSL_ALGO_SHA256);

        // Free key resource (PHP 7 style)
        if (is_resource($key)) {
            openssl_free_key($key);
        }

        if (!$success) {
            throw new \Exception('Failed to sign JWT');
        }

        return $signingInput . '.' . self::base64UrlEncode($signature);
    }

    /**
     * Exchange a signed JWT for a Google OAuth2 access token.
     */
    private static function exchangeJwtForToken(string $jwt): ?string
    {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
            CURLOPT_HTTPHEADER  => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT     => 10,
        ]);

        $response = curl_exec($ch);
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status !== 200) {
            Log::error("Google token exchange failed ({$status}): {$response}");
            return null;
        }

        $data = json_decode($response, true);
        return $data['access_token'] ?? null;
    }

    /**
     * URL-safe base64 encode (RFC 4648).
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Append rows to a Google Sheet via REST API.
     */
    public static function appendToSheet(string $spreadsheetId, string $range, array $rows): bool
    {
        $token = self::getAccessToken();
        if (!$token) return false;

        $url  = sprintf(
            'https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s:append?valueInputOption=USER_ENTERED',
            $spreadsheetId,
            urlencode($range)
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['values' => $rows]),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status !== 200) {
            Log::error("Sheets append failed ({$status}): {$response}");
            return false;
        }

        return true;
    }
}
