<script setup>
import { computed, watchEffect } from 'vue';
import { useForm, Link, usePage } from '@inertiajs/vue3';
import { Mail, ShieldCheck } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const page = usePage();
const status = computed(() => page.props.flash?.status ?? null);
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
});

function submit() {
    form.post('/esqueci-senha', {
        preserveScroll: true,
        onFinish: () => form.reset('email'),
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
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Recuperar senha</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    Informe seu e-mail para receber o link de redefinição.
                </p>

                <div
                    v-if="status"
                    class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300"
                >
                    {{ status }}
                </div>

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

                    <Button type="submit" class="w-full bg-gradient-primary text-white" :disabled="form.processing">
                        {{ form.processing ? 'Enviando…' : 'Enviar link' }}
                    </Button>
                </form>

                <div class="mt-6 border-t border-zinc-200 pt-6 dark:border-zinc-800">
                    <Link href="/login" class="block text-center text-sm font-medium text-[var(--color-primary)] hover:underline">
                        Voltar ao login
                    </Link>
                    <Link
                        v-if="plansEnabled"
                        href="/cadastro"
                        class="mt-3 block text-center text-sm text-zinc-600 hover:text-[var(--color-primary)] dark:text-zinc-400"
                    >
                        Ainda não tem conta? <span class="font-medium underline">Cadastre-se grátis</span>
                    </Link>
                </div>
            </div>

            <!-- Direita: dicas -->
            <div class="hidden rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 lg:block">
                <span class="inline-flex items-center gap-2 rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                    <ShieldCheck class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                    Recuperação segura
                </span>
                <h2 class="mt-3 text-2xl font-bold text-gradient-primary">Como funciona</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    Vamos te enviar um link único de redefinição pro e-mail cadastrado.
                </p>

                <ul class="mt-6 space-y-4 text-sm text-zinc-700 dark:text-zinc-300">
                    <li class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/10 text-xs font-bold text-[var(--color-primary)]">1</span>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">Informe seu e-mail</p>
                            <p class="text-zinc-600 dark:text-zinc-400">O mesmo que você usou no cadastro.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/10 text-xs font-bold text-[var(--color-primary)]">2</span>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">Cheque sua caixa</p>
                            <p class="text-zinc-600 dark:text-zinc-400">Veja também spam e promoções, o link pode demorar 1-2 minutos.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/10 text-xs font-bold text-[var(--color-primary)]">3</span>
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">Crie uma nova senha</p>
                            <p class="text-zinc-600 dark:text-zinc-400">O link expira em 60 minutos por segurança.</p>
                        </div>
                    </li>
                </ul>

                <div class="mt-8 flex items-start gap-3 rounded-xl bg-zinc-50 p-4 text-xs text-zinc-600 dark:bg-zinc-800/60 dark:text-zinc-400">
                    <Mail class="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                    Não recebeu o e-mail? Verifique se o endereço está correto e tente de novo.
                </div>
            </div>
        </div>
    </div>
</template>
