<?php

namespace App\Http\Controllers;

use App\Models\CrmBoard;
use App\Models\CrmCard;
use App\Models\CrmStage;
use App\Models\CustomerEvent;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CrmController extends Controller
{
    public function index(Request $request): Response
    {
        $tenantId = (int) $request->user()->tenant_id;

        $boards = CrmBoard::where('tenant_id', $tenantId)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        // Cria um board "Geral" automaticamente se não há nenhum.
        if ($boards->isEmpty()) {
            $board = CrmBoard::create([
                'tenant_id' => $tenantId,
                'name' => 'Jornada do Cliente',
                'position' => 1,
            ]);
            // Stages padrão com auto_event mapeado.
            $defaults = [
                ['Cadastrou', '#64748b', CustomerEvent::TYPE_CADASTROU],
                ['Pagamento pendente', '#f59e0b', CustomerEvent::TYPE_PAGAMENTO_PENDENTE],
                ['Comprou', '#10b981', CustomerEvent::TYPE_COMPROU],
                ['Iniciou aulas', '#0ea5e9', CustomerEvent::TYPE_INICIOU_AULA],
                ['Concluiu curso', '#8b5cf6', CustomerEvent::TYPE_CONCLUIU_CURSO],
            ];
            foreach ($defaults as $i => [$name, $color, $event]) {
                CrmStage::create([
                    'board_id' => $board->id,
                    'name' => $name,
                    'color' => $color,
                    'position' => $i + 1,
                    'auto_event' => $event,
                ]);
            }
            $boards = CrmBoard::where('tenant_id', $tenantId)->orderBy('position')->get();
        }

        $boardId = (int) ($request->query('board') ?? $boards->first()?->id);
        $activeBoard = $boards->firstWhere('id', $boardId) ?? $boards->first();

        $stages = $activeBoard
            ? CrmStage::where('board_id', $activeBoard->id)->orderBy('position')->get()
            : collect();

        $cards = $activeBoard
            ? CrmCard::where('board_id', $activeBoard->id)
                ->with(['user' => fn ($q) => $q->select('id', 'name', 'email', 'avatar', 'created_at')])
                ->orderBy('position')
                ->get()
            : collect();

        $userIds = $cards->pluck('user_id')->unique()->all();
        $tagsByUser = $userIds
            ? \DB::table('customer_tags')
                ->join('tags', 'tags.id', '=', 'customer_tags.tag_id')
                ->whereIn('customer_tags.user_id', $userIds)
                ->where('tags.tenant_id', $tenantId)
                ->select('customer_tags.user_id', 'tags.id', 'tags.name', 'tags.color')
                ->get()
                ->groupBy('user_id')
                ->map(fn ($rows) => $rows->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'color' => $r->color])->values()->all())
            : collect();

        return Inertia::render('Crm/Index', [
            'boards' => $boards->map(fn (CrmBoard $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'position' => $b->position,
                'product_id' => $b->product_id,
            ])->values()->all(),
            'active_board_id' => $activeBoard?->id,
            'stages' => $stages->map(fn (CrmStage $s) => [
                'id' => $s->id,
                'board_id' => $s->board_id,
                'name' => $s->name,
                'color' => $s->color,
                'position' => $s->position,
                'auto_event' => $s->auto_event,
            ])->values()->all(),
            'cards' => $cards->map(fn (CrmCard $c) => [
                'id' => $c->id,
                'board_id' => $c->board_id,
                'stage_id' => $c->stage_id,
                'user_id' => $c->user_id,
                'position' => $c->position,
                'notes' => $c->notes,
                'last_moved_at' => $c->last_moved_at?->toIso8601String(),
                'user' => $c->user ? [
                    'id' => $c->user->id,
                    'name' => $c->user->name,
                    'email' => $c->user->email,
                    'avatar_url' => $c->user->avatar ? app(\App\Services\StorageService::class)->url($c->user->avatar) : null,
                ] : null,
                'tags' => $tagsByUser[$c->user_id] ?? [],
            ])->values()->all(),
            'tags' => Tag::where('tenant_id', $tenantId)->orderBy('name')->get()->map(fn (Tag $t) => [
                'id' => $t->id, 'name' => $t->name, 'slug' => $t->slug, 'color' => $t->color, 'is_auto' => (bool) $t->is_auto,
            ])->values()->all(),
            'event_types' => collect(CustomerEvent::TYPES)->map(fn ($t) => ['value' => $t, 'label' => CustomerEvent::LABELS[$t] ?? $t])->values()->all(),
            'products' => Product::where('tenant_id', $tenantId)->orderBy('name')->get(['id', 'name'])->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all(),
        ]);
    }

    /** Detalhe de um cliente (timeline + tags + dados). */
    public function customer(Request $request, int $userId): JsonResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        $user = User::find($userId);
        if (! $user) abort(404);

        $events = CustomerEvent::where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->limit(200)
            ->get()
            ->map(fn (CustomerEvent $e) => [
                'id' => $e->id,
                'type' => $e->type,
                'type_label' => CustomerEvent::LABELS[$e->type] ?? $e->type,
                'product_id' => $e->product_id,
                'payload' => $e->payload,
                'created_at' => $e->created_at?->toIso8601String(),
            ])->values()->all();

        $tags = $user->tags()->where('tenant_id', $tenantId)->get()
            ->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color, 'is_auto' => (bool) $t->is_auto])
            ->values()->all();

        $products = $user->products()->where('tenant_id', $tenantId)->get(['products.id', 'products.name'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatar ? app(\App\Services\StorageService::class)->url($user->avatar) : null,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'events' => $events,
            'tags' => $tags,
            'products' => $products,
        ]);
    }

    // ── Boards ──────────────────────────────────────────────────────────
    public function storeBoard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $max = CrmBoard::where('tenant_id', $tenantId)->max('position') ?? 0;
        $board = CrmBoard::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'product_id' => $validated['product_id'] ?? null,
            'position' => $max + 1,
        ]);
        return response()->json(['success' => true, 'board' => $board]);
    }

    public function updateBoard(Request $request, CrmBoard $board): JsonResponse
    {
        $this->authorize($request, $board);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);
        $board->update($validated);
        return response()->json(['success' => true]);
    }

    public function destroyBoard(Request $request, CrmBoard $board): JsonResponse
    {
        $this->authorize($request, $board);
        $board->delete();
        return response()->json(['success' => true]);
    }

    // ── Stages ──────────────────────────────────────────────────────────
    public function storeStage(Request $request, CrmBoard $board): JsonResponse
    {
        $this->authorize($request, $board);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:16'],
            'auto_event' => ['nullable', 'string', 'in:'.implode(',', CustomerEvent::TYPES)],
        ]);
        $max = CrmStage::where('board_id', $board->id)->max('position') ?? 0;
        $stage = CrmStage::create([
            'board_id' => $board->id,
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#6366f1',
            'auto_event' => $validated['auto_event'] ?? null,
            'position' => $max + 1,
        ]);
        return response()->json(['success' => true, 'stage' => $stage]);
    }

    public function updateStage(Request $request, CrmStage $stage): JsonResponse
    {
        $this->authorizeStage($request, $stage);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:16'],
            'auto_event' => ['nullable', 'string', 'in:'.implode(',', CustomerEvent::TYPES)],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);
        $stage->update($validated);
        return response()->json(['success' => true]);
    }

    public function destroyStage(Request $request, CrmStage $stage): JsonResponse
    {
        $this->authorizeStage($request, $stage);
        $stage->delete();
        return response()->json(['success' => true]);
    }

    public function reorderStages(Request $request, CrmBoard $board): JsonResponse
    {
        $this->authorize($request, $board);
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);
        foreach ($validated['ids'] as $position => $id) {
            CrmStage::where('id', $id)->where('board_id', $board->id)->update(['position' => $position + 1]);
        }
        return response()->json(['success' => true]);
    }

    // ── Cards ───────────────────────────────────────────────────────────
    public function storeCard(Request $request, CrmBoard $board): JsonResponse
    {
        $this->authorize($request, $board);
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'stage_id' => ['required', 'integer', 'exists:crm_stages,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $stage = CrmStage::where('id', $validated['stage_id'])->where('board_id', $board->id)->firstOrFail();
        $card = CrmCard::firstOrCreate(
            ['board_id' => $board->id, 'user_id' => $validated['user_id']],
            [
                'stage_id' => $stage->id,
                'position' => ((int) (CrmCard::where('stage_id', $stage->id)->max('position') ?? 0)) + 1,
                'notes' => $validated['notes'] ?? null,
                'last_moved_at' => now(),
            ]
        );
        return response()->json(['success' => true, 'card' => $card]);
    }

    public function moveCard(Request $request, CrmCard $card): JsonResponse
    {
        $this->authorizeCard($request, $card);
        $validated = $request->validate([
            'stage_id' => ['required', 'integer', 'exists:crm_stages,id'],
            'position' => ['required', 'integer', 'min:0'],
        ]);
        $stage = CrmStage::where('id', $validated['stage_id'])->where('board_id', $card->board_id)->firstOrFail();
        $card->update([
            'stage_id' => $stage->id,
            'position' => $validated['position'],
            'last_moved_at' => now(),
        ]);
        return response()->json(['success' => true]);
    }

    public function updateCard(Request $request, CrmCard $card): JsonResponse
    {
        $this->authorizeCard($request, $card);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $card->update($validated);
        return response()->json(['success' => true]);
    }

    public function destroyCard(Request $request, CrmCard $card): JsonResponse
    {
        $this->authorizeCard($request, $card);
        $card->delete();
        return response()->json(['success' => true]);
    }

    // ── Tags ────────────────────────────────────────────────────────────
    public function storeTag(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:16'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $tag = Tag::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => \Illuminate\Support\Str::slug($validated['name'])],
            ['name' => $validated['name'], 'color' => $validated['color'] ?? '#6366f1', 'is_auto' => false]
        );
        return response()->json(['success' => true, 'tag' => $tag]);
    }

    public function updateTag(Request $request, Tag $tag): JsonResponse
    {
        $this->authorizeTag($request, $tag);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:16'],
        ]);
        $tag->update($validated);
        return response()->json(['success' => true]);
    }

    public function destroyTag(Request $request, Tag $tag): JsonResponse
    {
        $this->authorizeTag($request, $tag);
        if ($tag->is_auto) {
            return response()->json(['success' => false, 'message' => 'Tags automáticas não podem ser removidas.'], 422);
        }
        $tag->delete();
        return response()->json(['success' => true]);
    }

    public function attachTag(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'tag_id' => ['required', 'integer', 'exists:tags,id'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $tag = Tag::where('id', $validated['tag_id'])->where('tenant_id', $tenantId)->firstOrFail();
        $user = User::findOrFail($validated['user_id']);
        $user->tags()->syncWithoutDetaching([$tag->id]);
        return response()->json(['success' => true]);
    }

    public function detachTag(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'tag_id' => ['required', 'integer', 'exists:tags,id'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $tag = Tag::where('id', $validated['tag_id'])->where('tenant_id', $tenantId)->firstOrFail();
        $user = User::findOrFail($validated['user_id']);
        $user->tags()->detach($tag->id);
        return response()->json(['success' => true]);
    }

    // ── Helpers de autorização ──────────────────────────────────────────
    private function authorize(Request $request, CrmBoard $board): void
    {
        if ($board->tenant_id !== (int) $request->user()->tenant_id) abort(403);
    }
    private function authorizeStage(Request $request, CrmStage $stage): void
    {
        $tenantId = (int) $request->user()->tenant_id;
        if (! CrmBoard::where('id', $stage->board_id)->where('tenant_id', $tenantId)->exists()) abort(403);
    }
    private function authorizeCard(Request $request, CrmCard $card): void
    {
        $tenantId = (int) $request->user()->tenant_id;
        if (! CrmBoard::where('id', $card->board_id)->where('tenant_id', $tenantId)->exists()) abort(403);
    }
    private function authorizeTag(Request $request, Tag $tag): void
    {
        if ($tag->tenant_id !== (int) $request->user()->tenant_id) abort(403);
    }
}
