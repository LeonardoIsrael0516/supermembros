<script setup>
import { ref, computed, watchEffect } from 'vue';
import { useForm, Link, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff, Check, Sparkles } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const showPassword = ref(false);
const page = usePage();
const flashError = computed(() => page.props.flash?.error ?? null);

const branding = computed(() => page.props.public_branding ?? {});
const appName = computed(() => branding.value.app_name || 'Pro Checkout');
const logo = computed(() => branding.value.app_logo || '/images/logo/logo-white.png');
const plansEnabled = computed(() => !!page.props.plans_enabled);

watchEffect(() => {
    const primary = branding.value.theme_primary || '#8c52ff';
    const gradFrom = branding.value.theme_gradient_from || '#ff5757';
    const gradTo = branding.value.theme_gradient_to || '#8c52ff';
    document.documentElement.style.setProperty('--color-primary', primary);
    document.documentElement.style.setProperty('--color-gradient-from', gradFrom);
    document.documentElement.style.setProperty('--color-gradient-to', gradTo);
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="dark min-h-screen bg-zinc-50 dark:bg-zinc-950 px-4 py-10 flex items-center justify-center">
        <div class="grid w-full max-w-4xl gap-8 lg:grid-cols-2">
            <!-- Esquerda: formulário -->
            <div class="rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-6 flex items-center justify-center">
                    <img :src="logo" :alt="appName" class="h-12 w-auto object-contain" />
                </div>
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Entrar</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Acesse sua conta {{ appName }}</p>

                <p
                    v-if="flashError"
                    class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    {{ flashError }}
                </p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">E-mail</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            placeholder="seu@email.com"
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Senha</label>
                        <div class="relative mt-1">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                placeholder="••••••••"
                                class="block w-full rounded-lg border border-zinc-300 bg-white py-2 pl-3 pr-10 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                            />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1.5 text-zinc-500 transition hover:text-zinc-700 focus:outline-none dark:text-zinc-400 dark:hover:text-zinc-200"
                                :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
                                @click="showPassword = !showPassword"
                            >
                                <Eye v-if="showPassword" class="h-5 w-5" />
                                <EyeOff v-else class="h-5 w-5" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-zinc-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-zinc-600"
                            />
                            Lembrar
                        </label>
                        <Link href="/esqueci-senha" class="text-sm font-medium text-[var(--color-primary)] hover:underline">
                            Esqueci minha senha
                        </Link>
                    </div>

                    <Button type="submit" class="w-full bg-gradient-primary text-white" :disabled="form.processing">
                        {{ form.processing ? 'Entrando…' : 'Entrar' }}
                    </Button>
                </form>

                <div v-if="plansEnabled" class="mt-6 border-t border-zinc-200 pt-6 dark:border-zinc-800">
                    <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">
                        Ainda não tem conta?
                    </p>
                    <Link
                        href="/cadastro"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border-2 border-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-[var(--color-primary)] transition hover:bg-[var(--color-primary)]/5"
                    >
                        Cadastre-se grátis
                    </Link>
                </div>
            </div>

            <!-- Direita: pitch do Free -->
            <div v-if="plansEnabled" class="hidden rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 lg:block">
                <span class="inline-flex items-center gap-2 rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                    <Sparkles class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                    Comece grátis hoje
                </span>
                <h2 class="mt-3 text-2xl font-bold text-gradient-primary">Plano Free</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    Crie sua conta no {{ appName }} e comece a vender online sem custo.
                </p>
                <div class="mt-4 text-3xl font-bold text-zinc-900 dark:text-white">
                    R$ 0<span class="text-base font-normal text-zinc-500">/mês</span>
                </div>
                <ul class="mt-6 space-y-3 text-sm text-zinc-700 dark:text-zinc-300">
                    <li class="flex items-start gap-2">
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                        Até 1 produto
                    </li>
                    <li class="flex items-start gap-2">
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                        Até 10 vendas a cada 30 dias
                    </li>
                    <li class="flex items-start gap-2">
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                        Checkout completo
                    </li>
                    <li class="flex items-start gap-2">
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                        Área de membros incluída
                    </li>
                    <li class="flex items-start gap-2">
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                        Sem cartão de crédito
                    </li>
                </ul>
                <p class="mt-6 text-xs text-zinc-500 dark:text-zinc-500">
                    Faça upgrade pro Pro quando precisar — vendas ilimitadas por R$ 97/mês.
                </p>
            </div>
        </div>
    </div>
</template>
