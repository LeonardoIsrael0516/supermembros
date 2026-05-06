<?php

namespace App\Services;

use App\Models\CrmCard;
use App\Models\CrmStage;
use App\Models\CustomerEvent;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Centraliza o registro de eventos de jornada do cliente.
 * - Grava em customer_events
 * - Aplica tags automáticas (idempotente, find-or-create por tenant)
 * - Move cards do CRM Kanban quando há etapa com auto_event correspondente
 *
 * Os disparos de e-mail marketing automático serão plugados na Fase 3.
 */
class CustomerJourneyService
{
    /**
     * Mapeia evento → tag automática (slug → label). Aplicada em cima do tenant_id do evento.
     */
    private const EVENT_TO_AUTO_TAG = [
        CustomerEvent::TYPE_CADASTROU => ['slug' => 'cadastrado', 'name' => 'Cadastrado', 'color' => '#64748b'],
        CustomerEvent::TYPE_COMPROU => ['slug' => 'comprador', 'name' => 'Comprador', 'color' => '#10b981'],
        CustomerEvent::TYPE_PAGAMENTO_PENDENTE => ['slug' => 'pagamento-pendente', 'name' => 'Pagamento pendente', 'color' => '#f59e0b'],
        CustomerEvent::TYPE_PAGAMENTO_FALHOU => ['slug' => 'pagamento-falhou', 'name' => 'Pagamento falhou', 'color' => '#ef4444'],
        CustomerEvent::TYPE_CONCLUIU_CURSO => ['slug' => 'concluiu-curso', 'name' => 'Concluiu curso', 'color' => '#8b5cf6'],
        CustomerEvent::TYPE_EMITIU_CERTIFICADO => ['slug' => 'certificado', 'name' => 'Certificado emitido', 'color' => '#0ea5e9'],
        CustomerEvent::TYPE_DESBLOQUEOU_CONQUISTA => ['slug' => 'engajado', 'name' => 'Engajado', 'color' => '#ec4899'],
        CustomerEvent::TYPE_ASSINATURA_CANCELOU => ['slug' => 'churn', 'name' => 'Churn', 'color' => '#475569'],
    ];

    /**
     * Registra um evento de jornada para um usuário.
     * - tenant_id é resolvido via $product (preferência) ou $user->tenant_id
     * - product_id pode ser null para eventos genéricos
     * - payload é metadata livre (JSON)
     *
     * Idempotente para eventos "primeira vez" comuns: não cria evento duplicado se foi gravado nos últimos 5 segundos.
     */
    public function track(User $user, string $type, array $payload = [], ?string $productId = null): ?CustomerEvent
    {
        if (! in_array($type, CustomerEvent::TYPES, true)) {
            Log::warning('CustomerJourneyService: tipo de evento desconhecido ignorado', ['type' => $type]);
            return null;
        }

        // Resolve tenant: produto > user > skip
        $tenantId = null;
        if ($productId) {
            $tenantId = DB::table('products')->where('id', $productId)->value('tenant_id');
        }
        if (! $tenantId) {
            $tenantId = $user->tenant_id;
        }
        if (! $tenantId) {
            // Aluno sem tenant_id — não rastreável (sem dono).
            return null;
        }

        // Dedup curtinho (5s) pra evitar duplicatas em loops/listeners disparados múltiplas vezes pelo mesmo trigger.
        $exists = CustomerEvent::where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->where(function ($q) use ($productId) {
                if ($productId) {
                    $q->where('product_id', $productId);
                } else {
                    $q->whereNull('product_id');
                }
            })
            ->where('created_at', '>=', now()->subSeconds(5))
            ->first();
        if ($exists) {
            return $exists;
        }

        $event = CustomerEvent::create([
            'tenant_id' => $tenantId,
            'user_id' => $user->id,
            'type' => $type,
            'product_id' => $productId,
            'payload' => $payload ?: null,
        ]);

        try {
            $this->applyAutoTag($user, $tenantId, $type);
            $this->autoMoveCards($user, $tenantId, $type);
        } catch (\Throwable $e) {
            // Não quebra o fluxo do app por erro de side-effect do CRM.
            Log::warning('CustomerJourneyService side-effect falhou', [
                'event_id' => $event->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }

        return $event;
    }

    private function applyAutoTag(User $user, int $tenantId, string $type): void
    {
        $rule = self::EVENT_TO_AUTO_TAG[$type] ?? null;
        if (! $rule) return;
        $tag = Tag::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => $rule['slug']],
            ['name' => $rule['name'], 'color' => $rule['color'], 'is_auto' => true]
        );
        $user->tags()->syncWithoutDetaching([$tag->id]);
    }

    private function autoMoveCards(User $user, int $tenantId, string $type): void
    {
        // Para cada board do tenant que tenha uma etapa com auto_event = $type, move o card do user (cria se não existir).
        $stages = CrmStage::query()
            ->where('auto_event', $type)
            ->whereHas('board', fn ($q) => $q->where('tenant_id', $tenantId))
            ->get();
        foreach ($stages as $stage) {
            $existing = CrmCard::where('board_id', $stage->board_id)->where('user_id', $user->id)->first();
            if ($existing) {
                if ($existing->stage_id !== $stage->id) {
                    $existing->update([
                        'stage_id' => $stage->id,
                        'last_moved_at' => now(),
                        'position' => $this->nextPosition($stage->id),
                    ]);
                }
            } else {
                CrmCard::create([
                    'board_id' => $stage->board_id,
                    'stage_id' => $stage->id,
                    'user_id' => $user->id,
                    'position' => $this->nextPosition($stage->id),
                    'last_moved_at' => now(),
                ]);
            }
        }
    }

    private function nextPosition(int $stageId): int
    {
        return ((int) (CrmCard::where('stage_id', $stageId)->max('position') ?? 0)) + 1;
    }
}
