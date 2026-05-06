<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;

class TenantPlanService
{
    /** Per-request memoization. */
    private array $cache = [];

    public function isEnabled(): bool
    {
        return (bool) config('plans.enabled', false);
    }

    /**
     * Resolve o User "dono" do tenant. Para infoprodutor: ele mesmo.
     * Para team: o User cujo id == tenant_id.
     */
    public function tenantOwner(User $user): ?User
    {
        if (! $user->tenant_id) {
            return $user;
        }
        $key = 'owner:'.$user->tenant_id;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }
        $owner = User::find($user->tenant_id);

        return $this->cache[$key] = $owner ?: $user;
    }

    /**
     * Admin global ou usuário sem cobrança ativa não passam por limites.
     */
    public function bypasses(User $user): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }
        if ($user->isAdmin()) {
            return true;
        }
        $owner = $this->tenantOwner($user);
        if ($owner && $owner->isAdmin()) {
            return true;
        }

        return false;
    }

    /**
     * Retorna a definição completa do plano (config/plans.php) para o usuário.
     */
    public function planFor(User $user): array
    {
        $owner = $this->tenantOwner($user) ?? $user;
        $slug = $this->effectivePlanSlug($owner);
        $plans = config('plans.plans', []);
        if (isset($plans[$slug])) {
            return $plans[$slug];
        }

        return $plans['free'] ?? [
            'slug' => 'free',
            'name' => 'Free',
            'limits' => ['max_products' => 1, 'max_sales_30d' => 10],
        ];
    }

    /**
     * Resolve qual plano é "ativo agora", considerando expiração.
     */
    public function effectivePlanSlug(User $owner): string
    {
        $slug = $owner->plan_slug ?: 'free';
        if ($slug === 'pro') {
            $endsAt = $owner->plan_ends_at ? Carbon::parse($owner->plan_ends_at) : null;
            if ($endsAt && $endsAt->isPast()) {
                return 'free';
            }
        }

        return $slug;
    }

    public function isPro(User $user): bool
    {
        if ($this->bypasses($user)) {
            return true;
        }

        return $this->effectivePlanSlug($this->tenantOwner($user) ?? $user) === 'pro';
    }

    public function productsCount(User $user): int
    {
        $owner = $this->tenantOwner($user) ?? $user;
        $key = 'products:'.$owner->tenant_id ?? $owner->id;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        return $this->cache[$key] = Product::query()
            ->where('tenant_id', $owner->tenant_id ?? $owner->id)
            ->count();
    }

    public function salesLast30Days(User $user): int
    {
        $owner = $this->tenantOwner($user) ?? $user;
        $tenantId = $owner->tenant_id ?? $owner->id;
        $key = 'sales30:'.$tenantId;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }
        $windowDays = (int) config('plans.sales_window_days', 30);

        return $this->cache[$key] = Order::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays($windowDays))
            ->count();
    }

    public function canCreateProduct(User $user): bool
    {
        if ($this->bypasses($user)) {
            return true;
        }
        $plan = $this->planFor($user);
        $max = $plan['limits']['max_products'] ?? null;
        if ($max === null) {
            return true;
        }

        return $this->productsCount($user) < (int) $max;
    }

    /**
     * Retorna true se o tenant ainda pode receber vendas.
     * Usado pelo CheckoutController e PaymentService.
     */
    public function canReceiveSale(User $tenantOwner): bool
    {
        if ($this->bypasses($tenantOwner)) {
            return true;
        }
        $plan = $this->planFor($tenantOwner);
        $max = $plan['limits']['max_sales_30d'] ?? null;
        if ($max === null) {
            return true;
        }

        return $this->salesLast30Days($tenantOwner) < (int) $max;
    }

    /**
     * Resumo pra UI: usado em Inertia share, página de planos e banner.
     */
    public function usageSummary(User $user): array
    {
        $owner = $this->tenantOwner($user) ?? $user;
        $plan = $this->planFor($user);
        $bypass = $this->bypasses($user);
        $maxProducts = $plan['limits']['max_products'] ?? null;
        $maxSales = $plan['limits']['max_sales_30d'] ?? null;
        $productsUsed = $bypass ? 0 : $this->productsCount($user);
        $salesUsed = $bypass ? 0 : $this->salesLast30Days($user);

        return [
            'enabled' => $this->isEnabled(),
            'bypass' => $bypass,
            'plan_slug' => $bypass ? 'pro' : $this->effectivePlanSlug($owner),
            'plan_name' => $plan['name'] ?? 'Free',
            'plan_status' => $owner->plan_status,
            'plan_interval' => $owner->plan_interval,
            'plan_ends_at' => $owner->plan_ends_at,
            'limits' => [
                'max_products' => $maxProducts,
                'max_sales_30d' => $maxSales,
            ],
            'usage' => [
                'products' => $productsUsed,
                'sales_30d' => $salesUsed,
            ],
            'limit_reached' => [
                'products' => $maxProducts !== null && $productsUsed >= (int) $maxProducts,
                'sales_30d' => $maxSales !== null && $salesUsed >= (int) $maxSales,
            ],
        ];
    }

    /**
     * Tenta encontrar o tenant owner a partir de um tenant_id (para o checkout público).
     */
    public function ownerByTenantId(?int $tenantId): ?User
    {
        if (! $tenantId) {
            return null;
        }
        $key = 'owner:'.$tenantId;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        return $this->cache[$key] = User::find($tenantId);
    }
}
