<?php

namespace App\Http\Controllers;

use App\Models\TenantDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantDomainController extends Controller
{
    public function show(): Response
    {
        $tenantId = auth()->user()->tenant_id;
        $record = TenantDomain::where('tenant_id', $tenantId)->first();

        return Inertia::render('Settings/CustomDomain', [
            'tenant_domain' => $record ? [
                'domain' => $record->domain,
                'status' => $record->status,
                'verified_at' => $record->verified_at?->toIso8601String(),
            ] : null,
            'server_ip' => $this->getServerIp(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:253'],
        ]);

        $domain = TenantDomain::normalize($validated['domain']);

        if ($domain === null) {
            return back()->withErrors(['domain' => 'Domínio inválido.']);
        }

        if (! $this->isValidDomain($domain)) {
            return back()->withErrors(['domain' => 'Formato de domínio inválido.']);
        }

        $tenantId = auth()->user()->tenant_id;

        $existing = TenantDomain::where('domain', $domain)
            ->where('tenant_id', '!=', $tenantId)
            ->exists();

        if ($existing) {
            return back()->withErrors(['domain' => 'Este domínio já está em uso por outra conta.']);
        }

        $record = TenantDomain::where('tenant_id', $tenantId)->first();
        if ($record && $record->domain !== $domain) {
            TenantDomain::forgetCache($record->domain);
        }

        TenantDomain::updateOrCreate(
            ['tenant_id' => $tenantId],
            ['domain' => $domain, 'status' => 'pending', 'verified_at' => null]
        );

        return back()->with('success', 'Domínio salvo. Aponte o DNS e clique em "Verificar DNS".');
    }

    public function verify(Request $request): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $record = TenantDomain::where('tenant_id', $tenantId)->firstOrFail();

        $serverIp = $this->getServerIp();
        $domainIp = $this->resolveDomainIp($record->domain);

        if ($serverIp === null) {
            return back()->withErrors(['domain' => 'Não foi possível determinar o IP do servidor. Verifique manualmente.']);
        }

        if ($domainIp === null) {
            $record->update(['status' => 'invalid', 'verified_at' => null]);
            TenantDomain::forgetCache($record->domain);

            return back()->withErrors(['domain' => "DNS não resolvido para o domínio {$record->domain}. Aguarde a propagação e tente novamente."]);
        }

        if ($domainIp !== $serverIp) {
            $record->update(['status' => 'invalid', 'verified_at' => null]);
            TenantDomain::forgetCache($record->domain);

            return back()->withErrors(['domain' => "O domínio aponta para {$domainIp}, mas o servidor está em {$serverIp}. Corrija o DNS e tente novamente."]);
        }

        $record->update(['status' => 'active', 'verified_at' => now()]);
        TenantDomain::forgetCache($record->domain);

        return back()->with('success', 'Domínio verificado e ativado com sucesso!');
    }

    public function destroy(): RedirectResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $record = TenantDomain::where('tenant_id', $tenantId)->first();

        if ($record) {
            TenantDomain::forgetCache($record->domain);
            $record->delete();
        }

        return back()->with('success', 'Domínio removido.');
    }

    private function isValidDomain(string $domain): bool
    {
        return (bool) preg_match('/^([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $domain);
    }

    private function getServerIp(): ?string
    {
        $appUrl = config('app.url', '');
        $host = parse_url($appUrl, PHP_URL_HOST);
        if ($host) {
            $ip = gethostbyname($host);
            if ($ip !== $host) {
                return $ip;
            }
        }

        $ip = $_SERVER['SERVER_ADDR'] ?? null;
        if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }

        return null;
    }

    private function resolveDomainIp(string $domain): ?string
    {
        $ip = @gethostbyname($domain);
        if ($ip && $ip !== $domain && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }

        return null;
    }
}
