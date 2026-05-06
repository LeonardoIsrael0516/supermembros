<script setup>
import { ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    product: { type: Object, required: true },
});

const page = usePage();
const csrfToken = page.props.csrf_token ?? document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const form = ref({ name: '', email: '', phone: '' });
const submitting = ref(false);
const error = ref('');
const success = ref(false);

async function submit() {
    error.value = '';
    if (!form.value.name.trim() || !form.value.email.trim()) {
        error.value = 'Preencha nome e e-mail.';
        return;
    }
    submitting.value = true;
    try {
        const { data } = await axios.post(`/c/${props.product.checkout_slug}/free`, form.value, {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        success.value = true;
        if (data?.redirect) {
            window.location.href = data.redirect;
        }
    } catch (e) {
        const status = e?.response?.status;
        const errs = e?.response?.data?.errors;
        if (errs && typeof errs === 'object') {
            error.value = Object.values(errs).flat().join('\n');
        } else {
            error.value = e?.response?.data?.message ?? `Erro ao concluir cadastro${status ? ` (${status})` : ''}.`;
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="min-h-screen bg-zinc-100 py-10 dark:bg-zinc-950">
        <Head>
            <title>{{ product.name }} — Cadastro</title>
        </Head>
        <div class="mx-auto max-w-md px-4">
            <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-lg dark:border-zinc-800 dark:bg-zinc-900">
                <div v-if="product.image_url" class="aspect-video w-full bg-zinc-200 dark:bg-zinc-800">
                    <img :src="product.image_url" :alt="product.name" class="h-full w-full object-cover" />
                </div>
                <div class="space-y-5 p-6">
                    <div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                            Acesso gratuito
                        </span>
                        <h1 class="mt-2 text-xl font-bold text-zinc-900 dark:text-zinc-100">{{ product.name }}</h1>
                        <p v-if="product.description" class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ product.description }}</p>
                    </div>

                    <form v-if="!success" @submit.prevent="submit" class="space-y-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">Nome</label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="Seu nome completo"
                                class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">E-mail</label>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="seu@email.com"
                                class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">Telefone (opcional)</label>
                            <input
                                v-model="form.phone"
                                type="tel"
                                placeholder="(00) 00000-0000"
                                class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100"
                            />
                        </div>
                        <p v-if="error" class="whitespace-pre-line text-sm text-red-600 dark:text-red-400">{{ error }}</p>
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="w-full rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {{ submitting ? 'Processando…' : 'Quero acesso grátis' }}
                        </button>
                        <p class="text-center text-xs text-zinc-500 dark:text-zinc-400">
                            Ao continuar, você concorda em receber e-mails sobre este conteúdo.
                        </p>
                    </form>

                    <div v-else class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-200">
                        Cadastro confirmado. Redirecionando para o conteúdo…
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
