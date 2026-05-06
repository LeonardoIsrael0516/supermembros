<?php

namespace App\Listeners;

use App\Events\BoletoGenerated;
use App\Events\OrderCancelled;
use App\Events\OrderCompleted;
use App\Events\OrderPending;
use App\Events\OrderRejected;
use App\Events\PixGenerated;
use App\Events\SubscriptionCancelled;
use App\Events\SubscriptionRenewed;
use App\Models\CustomerEvent;
use App\Models\Order;
use App\Models\Subscription;
use App\Services\CustomerJourneyService;
use Illuminate\Events\Dispatcher;

/**
 * Conecta eventos do Laravel ao CustomerJourneyService.
 * Eventos sem trigger Laravel (criação de user, progresso de aula, etc) são chamados diretamente
 * nos pontos de origem (CheckoutController, MemberProgressService, etc).
 */
class CustomerJourneyEventSubscriber
{
    public function __construct(private CustomerJourneyService $journey) {}

    public function handleOrderCompleted(OrderCompleted $event): void
    {
        $this->trackForOrder($event->order, CustomerEvent::TYPE_COMPROU);
    }

    public function handleOrderPending(OrderPending $event): void
    {
        $this->trackForOrder($event->order, CustomerEvent::TYPE_PAGAMENTO_PENDENTE);
    }

    public function handlePixGenerated(PixGenerated $event): void
    {
        $this->trackForOrder($event->order, CustomerEvent::TYPE_PAGAMENTO_PENDENTE, ['payment_method' => 'pix']);
    }

    public function handleBoletoGenerated(BoletoGenerated $event): void
    {
        $this->trackForOrder($event->order, CustomerEvent::TYPE_PAGAMENTO_PENDENTE, ['payment_method' => 'boleto']);
    }

    public function handleOrderCancelled(OrderCancelled $event): void
    {
        $this->trackForOrder($event->order, CustomerEvent::TYPE_PAGAMENTO_FALHOU, ['reason' => 'cancelled']);
    }

    public function handleOrderRejected(OrderRejected $event): void
    {
        $this->trackForOrder($event->order, CustomerEvent::TYPE_PAGAMENTO_FALHOU, ['reason' => 'rejected']);
    }

    public function handleSubscriptionRenewed(SubscriptionRenewed $event): void
    {
        $sub = $event->subscription ?? null;
        if (! $sub instanceof Subscription || ! $sub->user_id) return;
        $this->journey->track(
            $sub->user,
            CustomerEvent::TYPE_ASSINATURA_RENOVOU,
            ['subscription_id' => $sub->id],
            $sub->product_id
        );
    }

    public function handleSubscriptionCancelled(SubscriptionCancelled $event): void
    {
        $sub = $event->subscription ?? null;
        if (! $sub instanceof Subscription || ! $sub->user_id) return;
        $this->journey->track(
            $sub->user,
            CustomerEvent::TYPE_ASSINATURA_CANCELOU,
            ['subscription_id' => $sub->id],
            $sub->product_id
        );
    }

    private function trackForOrder(Order $order, string $type, array $extraPayload = []): void
    {
        if (! $order->user_id) return;
        $user = $order->user;
        if (! $user) return;
        $payload = array_merge([
            'order_id' => $order->id,
            'amount' => (float) ($order->amount ?? 0),
            'gateway' => $order->gateway ?? null,
        ], $extraPayload);
        $this->journey->track($user, $type, $payload, $order->product_id ?? null);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            OrderCompleted::class => 'handleOrderCompleted',
            OrderPending::class => 'handleOrderPending',
            PixGenerated::class => 'handlePixGenerated',
            BoletoGenerated::class => 'handleBoletoGenerated',
            OrderCancelled::class => 'handleOrderCancelled',
            OrderRejected::class => 'handleOrderRejected',
            SubscriptionRenewed::class => 'handleSubscriptionRenewed',
            SubscriptionCancelled::class => 'handleSubscriptionCancelled',
        ];
    }
}
