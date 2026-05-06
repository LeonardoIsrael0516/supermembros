<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/ui/Button.vue';
import { CheckCircle2 } from 'lucide-vue-next';

defineProps({ usage: { type: Object, default: () => ({}) } });
</script>

<template>
    <Head title="Pagamento confirmado" />
    <AppLayout>
        <div class="mx-auto max-w-xl rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-800">
            <CheckCircle2 class="mx-auto h-14 w-14 text-emerald-500" />
            <h1 class="mt-4 text-2xl font-bold text-gradient-primary">Bem-vindo ao Pro!</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                Sua assinatura foi confirmada. Agora você tem produtos e vendas ilimitados.
            </p>
            <p class="mt-4 text-xs text-zinc-500">
                Pode levar alguns segundos para o webhook do Stripe atualizar seu plano.
            </p>
            <div class="mt-6 flex justify-center gap-3">
                <Link href="/dashboard">
                    <Button class="bg-gradient-primary text-white">Ir para o Dashboard</Button>
                </Link>
                <Link href="/planos">
                    <Button variant="outline">Ver plano</Button>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
