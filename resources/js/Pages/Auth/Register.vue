<script setup>
import { computed, watchEffect } from 'vue';
import { useForm, Link, usePage } from '@inertiajs/vue3';
import Button from '@/components/ui/Button.vue';

const page = usePage();
const branding = computed(() => page.props.public_branding ?? {});
const appName = computed(() => branding.value.app_name || 'Pro Checkout');
const logo = computed(() => branding.value.app_logo || '/images/logo/logo-white.png');
const freePlan = computed(() => page.props.free_plan ?? null);

watchEffect(() => {
    const primary = branding.value.theme_primary || '#8c52ff';
    const gradFrom = branding.value.theme_gradient_from || '#ff5757';
    const gradTo = branding.value.theme_gradient_to || '#8c52ff';
    document.documentElement.style.setProperty('--color-primary', primary);
    document.documentElement.style.setProperty('--color-gradient-from', gradFrom);
    document.documentElement.style.setProperty('--color-gradient-to', gradTo);
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/cadastro', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <div class="dark min-h-screen bg-zinc-50 dark:bg-zinc-950 px-4 py-10 flex items-center justify-center">
        <div class="grid w-full max-w-4xl gap-8 lg:grid-cols-2">
            <div class="rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-6 flex items-center justify-center">
                    <img :src="logo" :alt="appName" class="h-12 w-auto object-contain" />
                </div>
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Criar conta</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Comece grátis. Faça upgrade quando quiser.</p>
                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label for="name" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Nome</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="name"
                            required
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">E-mail</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Senha</label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        />
                        <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Confirmar senha</label>
                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        />
                    </div>
                    <Button type="submit" class="w-full bg-gradient-primary text-white" :disabled="form.processing">
                        Criar conta grátis
                    </Button>
                </form>
                <div class="mt-6 border-t border-zinc-200 pt-6 dark:border-zinc-800">
                    <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">
                        Já tem conta?
                        <Link href="/login" class="font-medium text-[var(--color-primary)] hover:underline">Entrar</Link>
                    </p>
                </div>
            </div>

            <div v-if="freePlan" class="rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <span class="inline-flex items-center rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                    Você começa em
                </span>
                <h2 class="mt-3 text-2xl font-bold text-gradient-primary">{{ freePlan.name }}</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ freePlan.description }}</p>
                <div class="mt-4 text-3xl font-bold text-zinc-900 dark:text-white">R$ 0<span class="text-base font-normal text-zinc-500">/mês</span></div>
                <ul class="mt-6 space-y-2 text-sm text-zinc-700 dark:text-zinc-300">
                    <li v-for="(f, i) in freePlan.features" :key="i" class="flex items-start gap-2">
                        <span class="mt-1 inline-block h-1.5 w-1.5 shrink-0 rounded-full bg-gradient-primary"></span>
                        {{ f }}
                    </li>
                </ul>
                <p class="mt-6 text-xs text-zinc-500 dark:text-zinc-500">
                    Faça upgrade pro plano Pro quando precisar — sem limites de produtos ou vendas.
                </p>
            </div>
        </div>
    </div>
</template>
