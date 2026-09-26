<?php

namespace App\Services\Siak;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SiakApiClient
{
    /**
     * Mengambil data SIAK dengan bearer token yang dikelola otomatis.
     *
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        $response = $this->authenticatedRequest()->get($path, $query);

        if ($response->status() === 401) {
            Cache::forget($this->tokenCacheKey());
            $response = $this->authenticatedRequest()->get($path, $query);
        }

        if ($response->failed()) {
            throw new RuntimeException(sprintf('Permintaan ke SIAK gagal (HTTP %d).', $response->status()));
        }

        return $response->json();
    }

    /**
     * Mengambil token valid dari cache atau melakukan login ke SIAK.
     */
    public function token(): string
    {
        $cacheKey = $this->tokenCacheKey();
        $token = Cache::get($cacheKey);

        if (is_string($token) && $token !== '') {
            return $token;
        }

        $this->ensureConfiguration();

        $response = $this->baseRequest()->post((string) config('services.siak.login_path'), [
            'username' => config('services.siak.username'),
            'password' => config('services.siak.password'),
        ]);

        $token = $response->json('token');

        if ($response->failed() || ! is_string($token) || $token === '') {
            throw new RuntimeException('Login ke SIAK gagal. Periksa konfigurasi dan kredensial SIAK.');
        }

        Cache::put($cacheKey, $token, now()->addSeconds($this->tokenTtl($token)));

        return $token;
    }

    private function authenticatedRequest(): PendingRequest
    {
        return $this->baseRequest()->withToken($this->token());
    }

    private function baseRequest(): PendingRequest
    {
        $this->ensureConfiguration();

        return Http::baseUrl(rtrim((string) config('services.siak.url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.siak.timeout', 15));
    }

    private function ensureConfiguration(): void
    {
        foreach (['url', 'username', 'password'] as $key) {
            if (! filled(config("services.siak.{$key}"))) {
                throw new RuntimeException("Konfigurasi services.siak.{$key} belum diatur.");
            }
        }
    }

    private function tokenCacheKey(): string
    {
        return (string) config('services.siak.token_cache_key', 'siak.access_token');
    }

    private function tokenTtl(string $token): int
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return 300;
        }

        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/'), true) ?: '', true);
        $expiresAt = is_array($payload) ? ($payload['exp'] ?? null) : null;

        if (! is_int($expiresAt)) {
            return 300;
        }

        return max(1, min(3600, $expiresAt - now()->timestamp - 60));
    }
}
