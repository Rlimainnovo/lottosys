<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Proxies confiáveis.
     * Use '*' se o app estiver atrás de Cloudflare/ELB/Nginx proxy.
     * Se NÃO houver proxy/CDN, troque para null.
     */
    protected $proxies = '*';

    /**
     * Cabeçalhos usados para detectar o esquema/host originais.
     * Para Cloudflare/ELB use HEADER_X_FORWARDED_AWS_ELB.
     * Se não usa ELB/CF, pode trocar para HEADER_X_FORWARDED_ALL.
     */
    protected $headers = Request::HEADER_X_FORWARDED_AWS_ELB;
}
