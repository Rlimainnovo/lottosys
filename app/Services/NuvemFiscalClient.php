<?php
namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class NuvemFiscalClient
{
    public function __construct(private NuvemFiscalAuthService $auth) {}

    /**
     * Constrói o cliente base com headers e timeouts.
     */
    protected function http(): PendingRequest
    {
        return Http::baseUrl(config('services.nuvemfiscal.base_url'))
            ->acceptJson()
            ->timeout(30)
            ->connectTimeout(10)
            // retry em falhas transitórias (429/5xx); o Laravel decide por status e exceptions
            ->retry(2, 250, function ($exception, $request, $response) {
                // re-tenta em 429, 500, 502, 503, 504
                return $response && in_array($response->status(), [429, 500, 502, 503, 504], true);
            });
    }

    /**
     * Envia requisição com token, e se 401, renova e tenta 1x de novo.
     */
    protected function withAuth(callable $fn): Response
    {
        $token = $this->auth->getAccessToken();
        $res = $fn($this->http()->withToken($token));

        if ($res->status() === 401) {
            // token expirou/invalidou: força refresh e tenta novamente
            $token = $this->auth->forceRefresh();
            $res = $fn($this->http()->withToken($token));
        }

        return $res;
    }

    /** Métodos HTTP genéricos **/

    public function get(string $uri, array $query = []): Response
    {
        return $this->withAuth(fn (PendingRequest $h) => $h->get($uri, $query));
    }

    public function post(string $uri, array $payload = []): Response
    {
        return $this->withAuth(fn (PendingRequest $h) => $h->post($uri, $payload));
    }

    public function put(string $uri, array $payload = []): Response
    {
        return $this->withAuth(fn (PendingRequest $h) => $h->put($uri, $payload));
    }

    public function patch(string $uri, array $payload = []): Response
    {
        return $this->withAuth(fn (PendingRequest $h) => $h->patch($uri, $payload));
    }

    public function delete(string $uri, array $payload = []): Response
    {
        return $this->withAuth(fn (PendingRequest $h) => $h->delete($uri, $payload));
    }

    /** Helpers úteis **/

    /**
     * Lança exceção com mensagem rica se a resposta falhar.
     */
    public static function throwIfFailed(Response $res, string $prefix = 'Falha na chamada Nuvem Fiscal'): void
    {
        if ($res->failed()) {
            $body = $res->json() ?? $res->body();
            throw new \RuntimeException(sprintf(
                "%s: HTTP %d | %s",
                $prefix,
                $res->status(),
                is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE)
            ));
        }
    }

    /**
     * Para downloads (XML/PDF) quando o endpoint retorna arquivo binário.
     */
    public function download(string $uri, string $saveToPath): string
    {
        return $this->withAuth(function (PendingRequest $h) use ($uri, $saveToPath) {
            $response = $h->withHeaders(['Accept' => '*/*'])->get($uri);
            self::throwIfFailed($response, 'Falha no download');
            file_put_contents($saveToPath, $response->body());
            return $saveToPath;
        });
    }
}
