<?php

namespace App\Http\Controllers;

use App\Events\DashboardLoading;
use App\Models\CheckoutSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use App\Services\TeamAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const PERIODS = ['total', 'hoje', 'ontem', '7dias', 'mes', 'ano'];

    private const CACHE_TTL_SECONDS = 300;

    public function __invoke(Request $request): Response
    {
        $period = $request->query('period', 'total');
        if (! in_array($period, self::PERIODS, true)) {
            $period = 'total';
        }

        $tenantId = auth()->user()->tenant_id;
        $userId = auth()->id();
        $currentUser = auth()->user();
        $cacheKey = 'dashboard:' . ($tenantId ?? 'global') . ':' . $period . ':u' . ($userId ?? '0');

        $payload = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($tenantId, $period, $currentUser) {
            [$start, $end] = $this->rangeForPeriod($period);

            $ordersQuery = Order::forTenant($tenantId);
            if ($currentUser?->isTeam()) {
                $allowed = app(TeamAccessService::class)->allowedProductIdsFor($currentUser);
                $ordersQuery->whereIn('product_id', $allowed ?: ['__none__']);
            }
            
            if ($start && $end) {
                $ordersQuery->whereBetween('created_at', [$start, $end]);
            } elseif ($start) {
                $ordersQuery->where('created_at', '>=', $start);
            } elseif ($end) {
                $ordersQuery->where('created_at', '<=', $end);
            }

            $ordersCompleted = (clone $ordersQuery)->where('status', 'completed');
            $ordersRefunded = (clone $ordersQuery)->where('status', 'refunded');

            $receitaTotal = (float) $ordersCompleted->sum('amount');
            $quantidadeVendas = $ordersCompleted->count();
            $ticketMedio = $quantidadeVendas > 0 ? $receitaTotal / $quantidadeVendas : 0.0;
            $reembolsosCount = $ordersRefunded->count();
            $reembolsosTotal = (float) $ordersRefunded->sum('amount');

            $totalAlunos = User::where('role', User::ROLE_ALUNO)
                ->whereHas('products', function ($q) use ($tenantId, $currentUser) {
                    if ($tenantId === null) {
                        $q->whereNull('tenant_id');
                    } else {
                        $q->where('tenant_id', $tenantId);
                    }
                    if ($currentUser?->isTeam()) {
                        $allowed = app(TeamAccessService::class)->allowedProductIdsFor($currentUser);
                        $q->whereIn('products.id', $allowed ?: ['__none__']);
                    }
                })
                ->count();

            $productsQuery = Product::forTenant($tenantId);
            if ($currentUser?->isTeam()) {
                $allowed = app(TeamAccessService::class)->allowedProductIdsFor($currentUser);
                $productsQuery->whereIn('id', $allowed ?: ['__none__']);
            }
            $totalProdutos = $productsQuery->count();

            $formasPagamento = (clone $ordersQuery)
                ->where('status', 'completed')
                ->selectRaw('gateway, SUM(amount) as total, COUNT(*) as quantidade')
                ->groupBy('gateway')
                ->get()
                ->map(function ($row) {
                    $label = $this->gatewayLabel($row->gateway);
                    return [
                        'metodo' => $row->gateway ?? 'outro',
                        'label' => $label,
                        'total' => (float) $row->total,
                        'quantidade' => (int) $row->quantidade,
                    ];
                })
                ->values()
                ->all();

            $graficoReceita = $this->buildGraficoReceita($tenantId, $start, $end);
            $graficoVendas = $this->buildGraficoVendas($tenantId, $period, $start, $end);

            $receitaPorProduto = Order::query()
                ->when($tenantId === null, fn ($q) => $q->whereNull('orders.tenant_id'), fn ($q) => $q->where('orders.tenant_id', $tenantId))
                ->where('orders.status', 'completed');
            if ($currentUser?->isTeam()) {
                $allowed = app(TeamAccessService::class)->allowedProductIdsFor($currentUser);
                $receitaPorProduto->whereIn('orders.product_id', $allowed ?: ['__none__']);
            }
            if ($start && $end) {
                $receitaPorProduto->whereBetween('orders.created_at', [$start, $end]);
            } elseif ($start) {
                $receitaPorProduto->where('orders.created_at', '>=', $start);
            } elseif ($end) {
                $receitaPorProduto->where('orders.created_at', '<=', $end);
            }
            $receitaPorProduto = $receitaPorProduto
                ->join('products', 'orders.product_id', '=', 'products.id')
                ->selectRaw('products.id as product_id, products.name as product_name, SUM(orders.amount) as total, COUNT(*) as quantidade')
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('total')
                ->limit(10)
                ->get()
                ->map(fn ($r) => [
                    'product_id' => $r->product_id,
                    'product_name' => $r->product_name,
                    'total' => (float) $r->total,
                    'quantidade' => (int) $r->quantidade,
                ])
                ->values()
                ->all();

            $sessionsQuery = CheckoutSession::forTenant($tenantId);
            if ($currentUser?->isTeam()) {
                $allowed = app(TeamAccessService::class)->allowedProductIdsFor($currentUser);
                $sessionsQuery->whereIn('product_id', $allowed ?: ['__none__']);
            }
            if ($start && $end) {
                $sessionsQuery->whereBetween('created_at', [$start, $end]);
            } elseif ($start) {
                $sessionsQuery->where('created_at', '>=', $start);
            } elseif ($end) {
                $sessionsQuery->where('created_at', '<=', $end);
            }

            $abandonadosVisit = (clone $sessionsQuery)->whereAbandonmentVisitEligible()->count();
            $abandonadosForm = (clone $sessionsQuery)->whereAbandonmentFormEligible()->count();
            $converted = (clone $sessionsQuery)->where('step', CheckoutSession::STEP_CONVERTED)->count();
            $totalSessoesPeriodo = (clone $sessionsQuery)->count();

            $abandonadosTotal = $abandonadosVisit + $abandonadosForm;
            $taxaConversao = $totalSessoesPeriodo > 0
                ? round((float) $converted / $totalSessoesPeriodo * 100, 1)
                : 0.0;

            $abandonadosComEmail = CheckoutSession::forTenant($tenantId)
                ->whereAbandonmentFormEligible()
                ->whereNotNull('email')
                ->where('email', '!=', '');
            if ($currentUser?->isTeam()) {
                $allowed = app(TeamAccessService::class)->allowedProductIdsFor($currentUser);
                $abandonadosComEmail->whereIn('product_id', $allowed ?: ['__none__']);
            }
            if ($start && $end) {
                $abandonadosComEmail->whereBetween('created_at', [$start, $end]);
            } elseif ($start) {
                $abandonadosComEmail->where('created_at', '>=', $start);
            } elseif ($end) {
                $abandonadosComEmail->where('created_at', '<=', $end);
            }
            $abandonadosComEmail = $abandonadosComEmail
                ->with('product:id,name')
                ->orderByDesc('updated_at')
                ->limit(20)
                ->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'email' => $s->email,
                    'name' => $s->name,
                    'product_name' => $s->product?->name ?? '–',
                    'updated_at' => $s->updated_at?->toIso8601String(),
                ])
                ->values()
                ->all();

            return [
                'period' => $period,
                'receita_total' => round($receitaTotal, 2),
                'quantidade_vendas' => $quantidadeVendas,
                'ticket_medio' => round($ticketMedio, 2),
                'total_alunos' => $totalAlunos,
                'total_produtos' => $totalProdutos,
                'formas_pagamento' => $formasPagamento,
                'grafico_receita' => $graficoReceita,
                'grafico_vendas' => $graficoVendas,
                'receita_por_produto' => $receitaPorProduto,
                'abandonados_visit' => $abandonadosVisit,
                'abandonados_form' => $abandonadosForm,
                'abandonados_total' => $abandonadosTotal,
                'taxa_conversao' => $taxaConversao,
                'abandonados_com_email' => $abandonadosComEmail,
                'reembolsos_count' => $reembolsosCount,
                'reembolsos_total' => round($reembolsosTotal, 2),
            ];
        });

        $data = new \ArrayObject($payload);
        event(new DashboardLoading($data));

        return Inertia::render('Dashboard/Index', $data->getArrayCopy());
    }

    private function rangeForPeriod(string $period): array
    {
        $now = Carbon::now();
        $start = null;
        $end = null;

        switch ($period) {
            case 'hoje':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'ontem':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                break;
            case '7dias':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'mes':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                break;
            case 'ano':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                break;
            case 'total':
                break;
        }

        return [$start?->toDateTimeString(), $end?->toDateTimeString()];
    }

    private function gatewayLabel(?string $gateway): string
    {
        if ($gateway === null || $gateway === '') {
            return 'Outro';
        }
        $g = strtolower($gateway);
        if (str_contains($g, 'pix')) {
            return 'Pix';
        }
        if (str_contains($gateway, 'card') || str_contains($g, 'cartao') || str_contains($g, 'cartão') || str_contains($g, 'credito')) {
            return 'Cartão';
        }
        if (str_contains($g, 'boleto')) {
            return 'Boleto';
        }
        return ucfirst($gateway);
    }

    private function buildGraficoReceita(?int $tenantId, ?string $start, ?string $end): array
    {
        $query = Order::forTenant($tenantId)->where('status', 'completed');
        if (auth()->user()?->isTeam()) {
            $allowed = app(TeamAccessService::class)->allowedProductIdsFor(auth()->user());
            $query->whereIn('product_id', $allowed ?: ['__none__']);
        }

        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        } elseif ($start) {
            $query->where('created_at', '>=', $start);
        } elseif ($end) {
            $query->where('created_at', '<=', $end);
        }

        $rows = $query
            ->selectRaw('DATE(created_at) as data, SUM(amount) as total')
            ->groupBy('data')
            ->orderBy('data')
            ->get();

        return $rows->map(fn ($r) => [
            'data' => $r->data,
            'total' => (float) $r->total,
        ])->values()->all();
    }

    private function buildGraficoVendas(?int $tenantId, string $period, ?string $start, ?string $end): array
    {
        $query = Order::forTenant($tenantId)->where('status', 'completed');
        if (auth()->user()?->isTeam()) {
            $allowed = app(TeamAccessService::class)->allowedProductIdsFor(auth()->user());
            $query->whereIn('product_id', $allowed ?: ['__none__']);
        }

        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        } elseif ($start) {
            $query->where('created_at', '>=', $start);
        } elseif ($end) {
            $query->where('created_at', '<=', $end);
        }

        $isHourly = in_array($period, ['hoje', 'ontem'], true);

        if ($isHourly) {
            $rows = $query
                ->selectRaw('HOUR(created_at) as hora, SUM(amount) as total')
                ->groupBy('hora')
                ->orderBy('hora')
                ->get()
                ->keyBy('hora');

            $result = [];
            for ($h = 0; $h <= 23; $h++) {
                $result[] = [
                    'data' => (string) $h,
                    'total' => (float) ($rows->get($h)?->total ?? 0),
                ];
            }

            return $result;
        }

        $rows = $query
            ->selectRaw('DATE(created_at) as data, SUM(amount) as total')
            ->groupBy('data')
            ->orderBy('data')
            ->get();

        return $rows->map(fn ($r) => [
            'data' => $r->data,
            'total' => (float) $r->total,
        ])->values()->all();
    }
}
