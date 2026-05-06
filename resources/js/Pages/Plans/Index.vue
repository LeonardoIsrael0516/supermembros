<script setup>
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/ui/Button.vue';
import { Check } from 'lucide-vue-next';

const page = usePage();

const props = defineProps({
    plans: { type: Array, required: true },
    usage: { type: Object, required: true },
    has_subscription: { type: Boolean, default: false },
});

const currentSlug = computed(() => props.usage?.plan_slug ?? 'free');
const isPro = computed(() => currentSlug.value === 'pro');
const flash = computed(() => page.props.flash ?? {});

function priceLabel(cents) {
    if (!cents) return 'Grátis';
    const reais = (cents / 100).toFixed(2).replace('.', ',');
    return `R$ ${reais}`;
}

function upgrade(interval) {
    router.post(`/planos/upgrade/${interval}`, {}, { preserveScroll: true });
}

function openPortal() {
    router.post('/planos/portal', {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Planos" />
    <AppLayout>
        <div class="space-y-6">
            <div v-if="flash.error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                {{ flash.error }}
            </div>

            <div class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Plano atual</p>
                        <h2 class="mt-1 text-2xl font-bold text-gradient-primary">{{ usage.plan_name }}</h2>
                        <p v-if="usage.plan_ends_at" class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            Renova/expira em {{ new Date(usage.plan_ends_at).toLocaleDateString('pt-BR') }}
                        </p>
                    </div>
                    <Button v-if="has_subscription" variant="outline" @click="openPortal">Gerenciar assinatura</Button>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Produtos</p>
                        <p class="mt-2 text-xl font-semibold text-zinc-900 dark:text-white">
                            {{ usage.usage.products }} / {{ usage.limits.max_products ?? '∞' }}
                        </p>
                        <div v-if="usage.limits.max_products" class="mt-2 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div class="h-full bg-gradient-primary" :style="{ width: Math.min(100, (usage.usage.products / usage.limits.max_products) * 100) + '%' }"></div>
                        </div>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Vendas (últimos 30 dias)</p>
                        <p class="mt-2 text-xl font-semibold text-zinc-900 dark:text-white">
                            {{ usage.usage.sales_30d }} / {{ usage.limits.max_sales_30d ?? '∞' }}
                        </p>
                        <div v-if="usage.limits.max_sales_30d" class="mt-2 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div class="h-full bg-gradient-primary" :style="{ width: Math.min(100, (usage.usage.sales_30d / usage.limits.max_sales_30d) * 100) + '%' }"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div
                    v-for="plan in plans"
                    :key="plan.slug"
                    class="rounded-2xl border bg-white p-6 dark:bg-zinc-800"
                    :class="plan.slug === currentSlug ? 'border-2 border-[var(--color-primary)]' : 'border-zinc-200 dark:border-zinc-700'"
                >
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ plan.name }}</h3>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ plan.description }}</p>
                        </div>
                        <span v-if="plan.slug === currentSlug" class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">Atual</span>
                    </div>

                    <div class="mt-6">
                        <div class="text-3xl font-bold text-zinc-900 dark:text-white">
                            {{ priceLabel(plan.price_monthly) }}
                            <span v-if="plan.price_monthly" class="text-base font-normal text-zinc-500">/mês</span>
                        </div>
                        <p v-if="plan.price_yearly" class="mt-1 text-sm text-zinc-500">
                            ou {{ priceLabel(plan.price_yearly) }}/ano (2 meses grátis)
                        </p>
                    </div>

                    <ul class="mt-6 space-y-2 text-sm">
                        <li v-for="(f, i) in plan.features" :key="i" class="flex items-start gap-2 text-zinc-700 dark:text-zinc-300">
                            <Check class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                            {{ f }}
                        </li>
                    </ul>

                    <div v-if="plan.slug === 'pro' && !isPro" class="mt-6 space-y-2">
                        <Button class="w-full bg-gradient-primary text-white" @click="upgrade('monthly')">
                            Assinar mensal — {{ priceLabel(plan.price_monthly) }}/mês
                        </Button>
                        <Button class="w-full" variant="outline" @click="upgrade('yearly')">
                            Assinar anual — {{ priceLabel(plan.price_yearly) }}
                        </Button>
                    </div>
                    <div v-else-if="plan.slug === 'pro' && isPro" class="mt-6">
                        <Button class="w-full" variant="outline" @click="openPortal">Gerenciar assinatura</Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
