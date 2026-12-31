<?php

namespace App\Services;

use App\Models\Pegawai;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Push notification via FCM HTTP v1. */
class FcmService
{
    /** Tidak pernah melempar exception: notifikasi tidak boleh menggagalkan absensi. */
    public function send(Pegawai $pegawai, string $title, string $body, array $data = []): bool
    {
        $token = $pegawai->fcm_token;
        $credentials = $this->credentials();

        if (! $token || ! $credentials) {
            return false;
        }

        try {
            $message = ['token' => $token, 'notification' => compact('title', 'body')];
            if ($data) {
                $message['data'] = array_map('strval', $data);
            }

            $response = Http::withToken($this->accessToken($credentials))
                ->timeout(5)
                ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                    'message' => $message,
                ]);

            if ($response->successful()) {
                return true;
            }

            if ($response->json('error.details.0.errorCode') === 'UNREGISTERED') {
                $pegawai->update(['fcm_token' => null]);
            }

            Log::warning('FCM gagal', ['status' => $response->status(), 'error' => $response->json('error.message')]);
        } catch (Throwable $e) {
            Log::warning('FCM error: '.$e->getMessage());
        }

        return false;
    }

    private function credentials(): ?array
    {
        $raw = trim((string) config('services.firebase.credentials'));

        if ($raw !== '' && ! str_starts_with($raw, '{')) {
            $raw = is_file($raw) ? (string) file_get_contents($raw) : '';
        }

        $json = json_decode($raw, true);

        return isset($json['project_id'], $json['client_email'], $json['private_key']) ? $json : null;
    }

    private function accessToken(array $credentials): string
    {
        return Cache::remember('fcm_token_'.md5($credentials['client_email']), 3300, function () use ($credentials) {
            $encode = fn (string $v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
            $now = time();

            $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            if (! openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Private key Firebase tidak valid.');
            }

            return Http::asForm()->timeout(5)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$encode($signature),
            ])->throw()->json('access_token');
        });
    }
}
