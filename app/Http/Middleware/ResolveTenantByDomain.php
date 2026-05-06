<?php

namespace App\Http\Middleware;

use App\Models\TenantDomain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve qual tenant está sendo acessado pelo domínio customizado.
 * Seta request attribute 'resolved_tenant_id' para uso pelo sistema.
 * Não bloqueia a requisição — age apenas como identificação.
 */
class ResolveTenantByDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(rtrim(trim($request->getHost()), '.'));
        $appHost = strtolower(parse_url(config('app.url', ''), PHP_URL_HOST) ?? '');

        // Só tenta resolver se o host não for o domínio da aplicação
        if ($host !== '' && $host !== $appHost) {
            $tenantId = TenantDomain::findTenantIdByHost($host);
            if ($tenantId !== null) {
                $request->attributes->set('resolved_tenant_id', $tenantId);
            }
        }

        return $next($request);
    }
}
