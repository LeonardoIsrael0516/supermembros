<script setup>
import { ref, computed, watchEffect } from 'vue';
import { useForm, Link, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff, KeyRound } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
    redirect: { type: String, default: '' },
});

const page = usePage();
const branding = computed(() => page.props.public_branding ?? {});
const appName = computed(() => branding.value.app_name || 'Pro Checkout');
const logo = computed(() => branding.value.app_logo || '/images/logo/logo-white.png');

watchEffect(() => {
    const primary = branding.value.theme_primary || '#8c52ff';
    const gradFrom = branding.value.theme_gradient_from || '#ff5757';
    const gradTo = branding.value.theme_gradient_to || '#8c52ff';
    document.documentElement.style.setProperty('--color-primary', primary);
    document.documentElement.style.setProperty('--color-gradient-from', gradFrom);
    document.documentElement.style.setProperty('--color-gradient-to', gradTo);
});

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const form = useForm({
    token: props.token,
    email: props.email || '',
    password: '',
    password_confirmation: '',
    redirect: props.redirect || '',
});

function submit() {
    form.post('/redefinir-senha', {
        onFinish: () => form.reset('password', 'password_confirmation'),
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
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Redefinir senha</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Digite sua nova senha abaixo.</p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <input v-model="form.token" type="hidden" name="token" />
                    <input v-if="form.redirect" v-model="form.redirect" type="hidden" name="redirect" />

                    <div>
                        <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">E-mail</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="username"
                            required
                            placeholder="seu@email.com"
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Nova senha</label>
                        <div class="relative mt-1">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="••••••••"
                                class="block w-full rounded-lg border border-zinc-300 bg-white py-2 pl-3 pr-10 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                            />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1.5 text-zinc-500 transition hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200"
                                :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
                                @click="showPassword = !showPassword"
                            >
                                <Eye v-if="showPassword" class="h-5 w-5" />
                                <EyeOff v-else class="h-5 w-5" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Confirmar senha</label>
                        <div class="relative mt-1">
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="••••••••"
                                class="block w-full rounded-lg border border-zinc-300 bg-white py-2 pl-3 pr-10 text-zinc-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                            />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1.5 text-zinc-500 transition hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200"
                                :aria-label="showPasswordConfirmation ? 'Ocultar senha' : 'Mostrar senha'"
                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                            >
                                <Eye v-if="showPasswordConfirmation" class="h-5 w-5" />
                                <EyeOff v-else class="h-5 w-5" />
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="mt-1 text-sm text-red-600">
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <Button type="submit" class="w-full bg-gradient-primary text-white" :disabled="form.processing">
                        {{ form.processing ? 'Redefinindo…' : 'Redefinir senha' }}
                    </Button>
                </form>

                <div class="mt-6 border-t border-zinc-200 pt-6 dark:border-zinc-800">
                    <Link
                        :href="props.redirect || '/login'"
                        class="block text-center text-sm font-medium text-[var(--color-primary)] hover:underline"
                    >
                        Voltar ao login
                    </Link>
                </div>
            </div>

            <!-- Direita: dicas -->
            <div class="hidden rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 lg:block">
                <span class="inline-flex items-center gap-2 rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                    <KeyRound class="h-3.5 w-3.5 text-[var(--color-primary)]" />
                    Dicas de senha
                </span>
                <h2 class="mt-3 text-2xl font-bold text-gradient-primary">Senha forte</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    Escolha uma senha que protege sua conta de verdade.
                </p>

                <ul class="mt-6 space-y-3 text-sm text-zinc-700 dark:text-zinc-300">
                    <li class="flex items-start gap-2">
                        <span class="mt-1 inline-block h-1.5 w-1.5 shrink-0 rounded-full bg-gradient-primary"></span>
                        Pelo menos 8 caracteres
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 inline-block h-1.5 w-1.5 shrink-0 rounded-full bg-gradient-primary"></span>
                        Misture letras, números e símbolos
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 inline-block h-1.5 w-1.5 shrink-0 rounded-full bg-gradient-primary"></span>
                        Não reutilize senhas de outros sites
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 inline-block h-1.5 w-1.5 shrink-0 rounded-full bg-gradient-primary"></span>
                        Use um gerenciador de senhas se possível
                    </li>
                </ul>

                <div class="mt-8 rounded-xl bg-zinc-50 p-4 text-xs text-zinc-600 dark:bg-zinc-800/60 dark:text-zinc-400">
                    Por segurança, este link de redefinição expira em 60 minutos.
                    Se ele já expirou, peça um novo na tela de recuperação.
                </div>
            </div>
        </div>
    </div>
</template>
