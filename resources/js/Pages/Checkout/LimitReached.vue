<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { Clock } from 'lucide-vue-next';

defineProps({
    product: { type: Object, default: () => ({}) },
});

const page = usePage();
const branding = computed(() => page.props.public_branding ?? {});
const appName = computed(() => branding.value.app_name || 'Pro Checkout');
</script>

<template>
    <Head :title="`Indisponível - ${appName}`" />
    <div class="min-h-screen bg-zinc-50 dark:bg-zinc-950 px-4 py-16">
        <div class="mx-auto max-w-md rounded-2xl border border-zinc-200 bg-white p-8 text-center shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <Clock class="mx-auto h-12 w-12 text-zinc-400" />
            <h1 class="mt-4 text-xl font-bold text-zinc-900 dark:text-white">
                Produto temporariamente indisponível
            </h1>
            <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">
                <span v-if="product?.name" class="font-medium">{{ product.name }}</span>
                não está aceitando novas vendas no momento.
            </p>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-500">
                Tente novamente em alguns dias ou entre em contato com o vendedor.
            </p>
        </div>
    </div>
</template>
