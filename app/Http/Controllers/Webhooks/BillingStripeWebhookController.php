<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;

/**
 * Webhook do Stripe para o billing dos planos da plataforma (free → pro).
 * Separado do StripeWebhookController existente que é para os produtos do infoprodutor.
 */
class BillingStripeWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        if (! config('plans.enabled', false)) {
            abort(404);
        }

        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = (string) config('plans.stripe.webhook_secret');

        try {
            $event = $webhookSecret !== '' && $sigHeader
                ? Webhook::constructEvent($payload, $sigHeader, $webhookSecret)
                : json_decode($payload, true);
        } catch (\Throwable $e) {
            Log::warning('Billing Stripe webhook: invalid signature', ['message' => $e->getMessage()]);

            return response('invalid signature', 400);
        }

        $type = is_array($event) ? ($event['type'] ?? null) : $event->type;
        $object = is_array($event) ? ($event['data']['object'] ?? []) : $event->data->object->toArray();

        try {
            switch ($type) {
                case 'checkout.session.completed':
                    $this->onCheckoutCompleted($object);
                    break;
                case 'customer.subscription.created':
                case 'customer.subscription.updated':
                    $this->onSubscriptionUpdated($object);
                    break;
                case 'customer.subscription.deleted':
                    $this->onSubscriptionDeleted($object);
                    break;
                case 'invoice.payment_failed':
                    $this->onInvoicePaymentFailed($object);
                    break;
                default:
                    Log::info('Billing Stripe webhook: unhandled type', ['type' => $type]);
            }
        } catch (\Throwable $e) {
            Log::error('Billing Stripe webhook handler error', [
                'type' => $type,
                'message' => $e->getMessage(),
            ]);

            return response('error', 500);
        }

        return response('ok', 200);
    }

    private function onCheckoutCompleted(array $session): void
    {
        $userId = $session['metadata']['user_id'] ?? null;
        $interval = $session['metadata']['interval'] ?? 'monthly';
        $customerId = $session['customer'] ?? null;
        $subscriptionId = $session['subscription'] ?? null;

        $user = $userId ? User::find($userId) : ($customerId ? User::where('stripe_customer_id', $customerId)->first() : null);
        if (! $user) {
            Log::warning('Billing webhook: user não encontrado em checkout.session.completed', [
                'user_id' => $userId,
                'customer_id' => $customerId,
            ]);

            return;
        }

        $user->update([
            'plan_slug' => 'pro',
            'plan_status' => 'active',
            'plan_interval' => $interval,
            'plan_started_at' => now(),
            'stripe_customer_id' => $customerId ?: $user->stripe_customer_id,
            'stripe_subscription_id' => $subscriptionId ?: $user->stripe_subscription_id,
        ]);
    }

    private function onSubscriptionUpdated(array $sub): void
    {
        $user = $this->resolveUserFromSubscription($sub);
        if (! $user) {
            return;
        }

        $status = $sub['status'] ?? 'active';
        $endsAt = isset($sub['current_period_end']) ? now()->createFromTimestamp($sub['current_period_end']) : null;
        $cancelAtPeriodEnd = (bool) ($sub['cancel_at_period_end'] ?? false);

        $planSlug = in_array($status, ['active', 'trialing', 'past_due'], true) ? 'pro' : 'free';

        $update = [
            'plan_status' => $cancelAtPeriodEnd ? 'canceling' : $status,
            'plan_ends_at' => $endsAt,
            'stripe_subscription_id' => $sub['id'] ?? $user->stripe_subscription_id,
        ];
        if ($status === 'active' || $status === 'trialing') {
            $update['plan_slug'] = 'pro';
        } elseif (in_array($status, ['canceled', 'unpaid', 'incomplete_expired'], true)) {
            $update['plan_slug'] = 'free';
        } else {
            $update['plan_slug'] = $planSlug;
        }

        $user->update($update);
    }

    private function onSubscriptionDeleted(array $sub): void
    {
        $user = $this->resolveUserFromSubscription($sub);
        if (! $user) {
            return;
        }
        $user->update([
            'plan_slug' => 'free',
            'plan_status' => 'canceled',
            'plan_ends_at' => now(),
            'stripe_subscription_id' => null,
        ]);
    }

    private function onInvoicePaymentFailed(array $invoice): void
    {
        $customerId = $invoice['customer'] ?? null;
        if (! $customerId) {
            return;
        }
        $user = User::where('stripe_customer_id', $customerId)->first();
        if (! $user) {
            return;
        }
        $user->update(['plan_status' => 'past_due']);
    }

    private function resolveUserFromSubscription(array $sub): ?User
    {
        $userId = $sub['metadata']['user_id'] ?? null;
        if ($userId) {
            return User::find($userId);
        }
        $customerId = $sub['customer'] ?? null;
        if ($customerId) {
            return User::where('stripe_customer_id', $customerId)->first();
        }

        return null;
    }
}
