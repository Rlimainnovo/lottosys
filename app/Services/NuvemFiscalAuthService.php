<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NuvemFiscalAuthService
{
    private string $cacheKey = 'nuvemfiscal.access_token';

    public function getAccessToken(): string
    {
        if ($token = Cache::get($this->cacheKey)) {
            return $token;
        }

        $response = Http::asForm()->timeout(20)->post(config('services.nuvemfiscal.auth_url'), [
            'grant_type'    => 'client_credentials',
            'client_id'     => config('services.nuvemfiscal.client_id'),
            'client_secret' => config('services.nuvemfiscal.client_secret'),
            'scope'         => config('services.nuvemfiscal.scopes'),
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Erro ao obter token Nuvem Fiscal: '.$response->status().' '.$response->body());
        }

        $json = $response->json();
        $token = $json['access_token'] ?? null;
        $expiresIn = (int)($json['expires_in'] ?? 3600);
        if (!$token) {
            throw new RuntimeException('Resposta de token sem access_token.');
        }

        $ttl = max(60, $expiresIn - 120); // renova 2 min antes
        Cache::put($this->cacheKey, $token, now()->addSeconds($ttl));

        return $token;
    }

    public function forceRefresh(): string
    {
        Cache::forget($this->cacheKey);
        return $this->getAccessToken();
    }
}
