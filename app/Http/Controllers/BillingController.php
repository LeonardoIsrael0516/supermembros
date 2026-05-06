<?php

namespace App\Http\Controllers;

use App\Services\TenantPlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\StripeClient;

class BillingController extends Controller
{
    public function __construct(private TenantPlanService $plans) {}

    private function ensureEnabled(): void
    {
        if (! config('plans.enabled', false)) {
            abort(404);
        }
    }

    private function client(): StripeClient
    {
        $secret = (string) config('plans.stripe.secret_key');
        if ($secret === '') {
            abort(503, 'Stripe não configurado para billing.');
        }

        return new StripeClient($secret);
    }

    public function index(Request $request): Response
    {
        $this->ensureEnabled();
        $user = $request->user();
        $owner = $this->plans->tenantOwner($user);

        return Inertia::render('Plans/Index', [
            'plans' => array_values(config('plans.plans', [])),
            'usage' => $this->plans->usageSummary($user),
            'has_subscription' => (bool) ($owner?->stripe_subscription_id),
        ]);
    }

    public function upgrade(Request $request, string $interval)
    {
        $this->ensureEnabled();
        if (! in_array($interval, ['monthly', 'yearly'], true)) {
            abort(404);
        }
        $user = $request->user();
        $owner = $this->plans->tenantOwner($user);
        if (! $owner) {
            abort(403);
        }

        $priceId = $interval === 'yearly'
            ? config('plans.stripe.price_yearly_id')
            : config('plans.stripe.price_monthly_id');
        if (! $priceId) {
            return back()->with('error', 'Preço Stripe não configurado para esse intervalo.');
        }

        $stripe = $this->client();

        $customerId = $owner->stripe_customer_id;
        if (! $customerId) {
            $customer = $stripe->customers->create([
                'email' => $owner->email,
                'name' => $owner->name,
                'metadata' => ['user_id' => (string) $owner->id, 'tenant_id' => (string) ($owner->tenant_id ?? $owner->id)],
            ]);
            $customerId = $customer->id;
            $owner->update(['stripe_customer_id' => $customerId]);
        }

        $session = $stripe->checkout->sessions->create([
            'mode' => 'subscription',
            'customer' => $customerId,
            'line_items' => [[
                'price' => $priceId,
                'quantity' => 1,
            ]],
            'success_url' => url('/planos/sucesso?session_id={CHECKOUT_SESSION_ID}'),
            'cancel_url' => url('/planos/cancelado'),
            'allow_promotion_codes' => true,
            'metadata' => [
                'user_id' => (string) $owner->id,
                'interval' => $interval,
            ],
            'subscription_data' => [
                'metadata' => [
                    'user_id' => (string) $owner->id,
                    'interval' => $interval,
                ],
            ],
        ]);

        return Inertia::location($session->url);
    }

    public function success(Request $request): Response
    {
        $this->ensureEnabled();

        return Inertia::render('Plans/Success', [
            'usage' => $this->plans->usageSummary($request->user()),
        ]);
    }

    public function cancelled(Request $request): Response
    {
        $this->ensureEnabled();

        return Inertia::render('Plans/Cancelled');
    }

    public function portal(Request $request)
    {
        $this->ensureEnabled();
        $user = $request->user();
        $owner = $this->plans->tenantOwner($user);
        if (! $owner || ! $owner->stripe_customer_id) {
            return back()->with('error', 'Você ainda não tem uma assinatura ativa.');
        }

        try {
            $session = $this->client()->billingPortal->sessions->create([
                'customer' => $owner->stripe_customer_id,
                'return_url' => url('/planos'),
            ]);

            return Inertia::location($session->url);
        } catch (\Throwable $e) {
            Log::error('Stripe billing portal failed', ['message' => $e->getMessage()]);

            return back()->with('error', 'Não foi possível abrir o portal de cobrança.');
        }
    }
}
