<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/ui/Button.vue';
</script>

<template>
    <Head title="Pagamento cancelado" />
    <AppLayout>
        <div class="mx-auto max-w-xl rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-800">
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Pagamento não concluído</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                Você cancelou o checkout. Seu plano atual continua o mesmo.
            </p>
            <Link href="/planos" class="mt-6 inline-block">
                <Button class="bg-gradient-primary text-white">Voltar para os planos</Button>
            </Link>
        </div>
    </AppLayout>
</template>
