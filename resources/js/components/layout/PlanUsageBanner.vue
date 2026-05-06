<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';

const page = usePage();
const usage = computed(() => page.props.plan_usage ?? null);
const enabled = computed(() => !!page.props.plans_enabled);

const visible = computed(() => {
    if (!enabled.value || !usage.value) return false;
    if (usage.value.bypass) return false;
    if (usage.value.plan_slug !== 'free') return false;
    return true;
});

const productsLimit = computed(() => usage.value?.limits?.max_products ?? null);
const salesLimit = computed(() => usage.value?.limits?.max_sales_30d ?? null);
const productsUsed = computed(() => usage.value?.usage?.products ?? 0);
const salesUsed = computed(() => usage.value?.usage?.sales_30d ?? 0);

const limitReached = computed(() =>
    !!(usage.value?.limit_reached?.products || usage.value?.limit_reached?.sales_30d)
);
</script>

<template>
    <div
        v-if="visible"
        class="flex flex-col gap-3 rounded-xl border px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
        :class="limitReached
            ? 'border-red-300 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200'
            : 'border-zinc-200 bg-white text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200'"
    >
        <div class="flex items-center gap-3">
            <Sparkles class="h-5 w-5 shrink-0 text-[var(--color-primary)]" />
            <div>
                <p class="font-medium">
                    Plano Free
                    <span v-if="limitReached" class="ml-2 rounded-full bg-red-600 px-2 py-0.5 text-xs font-semibold text-white">
                        limite atingido
                    </span>
                </p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ productsUsed }}/{{ productsLimit ?? '∞' }} produtos
                    · {{ salesUsed }}/{{ salesLimit ?? '∞' }} vendas (30 dias)
                </p>
            </div>
        </div>
        <Link
            href="/planos"
            class="inline-flex items-center gap-2 rounded-lg bg-gradient-primary px-4 py-2 text-sm font-semibold text-white"
        >
            Fazer upgrade
        </Link>
    </div>
</template>
