<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import LayoutInfoprodutor from '@/Layouts/LayoutInfoprodutor.vue';
import Button from '@/components/ui/Button.vue';
import { Globe, CheckCircle, AlertCircle, RefreshCw, Trash2, ExternalLink } from 'lucide-vue-next';

defineOptions({ layout: LayoutInfoprodutor });

const props = defineProps({
    tenant_domain: {
        type: Object,
        default: null,
    },
    server_ip: {
        type: String,
        default: null,
    },
});

const form = useForm({
    domain: props.tenant_domain?.domain ?? '',
});

function submit() {
    form.post('/configuracoes/dominio-customizado', {
        preserveScroll: true,
    });
}

const verifying = ref(false);
function verify() {
    verifying.value = true;
    router.post('/configuracoes/dominio-customizado/verificar', {}, {
        preserveScroll: true,
        onFinish: () => { verifying.value = false; },
    });
}

const destroying = ref(false);
function destroy() {
    if (! confirm('Remover o domínio customizado? O acesso voltará a ser pelo URL padrão.')) return;
    destroying.value = true;
    router.delete('/configuracoes/dominio-customizado', {
        preserveScroll: true,
        onFinish: () => {
            destroying.value = false;
            form.domain = '';
        },
    });
}

const serverIp = props.server_ip;
</script>

<template>
    <div class="mx-auto max-w-2xl space-y-6 p-4 sm:p-6">
        <div>
            <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Domínio Customizado</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                Aponte um domínio da sua marca para esta plataforma.
            </p>
        </div>

        <!-- Status atual -->
        <div
            v-if="tenant_domain"
            class="flex items-start gap-3 rounded-xl border p-4"
            :class="{
                'border-emerald-200 bg-emerald-50 dark:border-emerald-800/50 dark:bg-emerald-900/20': tenant_domain.status === 'active',
                'border-amber-200 bg-amber-50 dark:border-amber-800/50 dark:bg-amber-900/20': tenant_domain.status === 'pending',
                'border-red-200 bg-red-50 dark:border-red-800/50 dark:bg-red-900/20': tenant_domain.status === 'invalid',
            }"
        >
            <CheckCircle v-if="tenant_domain.status === 'active'" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
            <AlertCircle v-else class="mt-0.5 h-5 w-5 shrink-0"
                :class="{
                    'text-amber-600 dark:text-amber-400': tenant_domain.status === 'pending',
                    'text-red-600 dark:text-red-400': tenant_domain.status === 'invalid',
                }"
            />
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium"
                    :class="{
                        'text-emerald-800 dark:text-emerald-200': tenant_domain.status === 'active',
                        'text-amber-800 dark:text-amber-200': tenant_domain.status === 'pending',
                        'text-red-800 dark:text-red-200': tenant_domain.status === 'invalid',
                    }"
                >
                    <template v-if="tenant_domain.status === 'active'">Ativo — {{ tenant_domain.domain }}</template>
                    <template v-else-if="tenant_domain.status === 'pending'">Aguardando verificação — {{ tenant_domain.domain }}</template>
                    <template v-else>DNS inválido — {{ tenant_domain.domain }}</template>
                </p>
                <p v-if="tenant_domain.status === 'active'" class="mt-0.5 text-xs text-emerald-700 dark:text-emerald-300">
                    Verificado em {{ tenant_domain.verified_at ? new Date(tenant_domain.verified_at).toLocaleDateString('pt-BR') : '—' }}
                </p>
                <p v-else class="mt-0.5 text-xs"
                    :class="{
                        'text-amber-700 dark:text-amber-300': tenant_domain.status === 'pending',
                        'text-red-700 dark:text-red-300': tenant_domain.status === 'invalid',
                    }"
                >
                    <template v-if="tenant_domain.status === 'invalid'">Verifique o DNS e clique em "Verificar DNS" novamente.</template>
                    <template v-else>Aponte o DNS e clique em "Verificar DNS".</template>
                </p>
            </div>
        </div>

        <!-- Formulário -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        <Globe class="inline h-4 w-4 mr-1" />
                        Domínio
                    </label>
                    <input
                        v-model="form.domain"
                        type="text"
                        placeholder="minhaplataforma.com"
                        class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 placeholder-zinc-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-1 focus:ring-[var(--color-primary)] dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:placeholder-zinc-500"
                        :class="{ 'border-red-400 dark:border-red-500': form.errors.domain }"
                    />
                    <p v-if="form.errors.domain" class="mt-1 text-xs text-red-600 dark:text-red-400">
                        {{ form.errors.domain }}
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        Sem <code class="rounded bg-zinc-100 px-1 dark:bg-zinc-800">www.</code> e sem <code class="rounded bg-zinc-100 px-1 dark:bg-zinc-800">https://</code>. Ex: <code class="rounded bg-zinc-100 px-1 dark:bg-zinc-800">checkout.minhaempresa.com</code>
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Salvando...' : 'Salvar domínio' }}
                    </Button>
                    <button
                        v-if="tenant_domain"
                        type="button"
                        :disabled="verifying"
                        class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-medium text-zinc-600 transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] disabled:opacity-60 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-400"
                        @click="verify"
                    >
                        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': verifying }" />
                        {{ verifying ? 'Verificando...' : 'Verificar DNS' }}
                    </button>
                    <button
                        v-if="tenant_domain"
                        type="button"
                        :disabled="destroying"
                        class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50 disabled:opacity-60 dark:border-red-800 dark:bg-zinc-800 dark:text-red-400 dark:hover:bg-red-900/20"
                        @click="destroy"
                    >
                        <Trash2 class="h-4 w-4" />
                        Remover
                    </button>
                </div>
            </form>
        </div>

        <!-- Instruções DNS -->
        <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-5 dark:border-zinc-700 dark:bg-zinc-800/50">
            <h2 class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">Como configurar o DNS</h2>
            <ol class="mt-3 space-y-3 text-sm text-zinc-600 dark:text-zinc-400">
                <li class="flex gap-2">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">1</span>
                    <span>Acesse o painel do seu registrar (GoDaddy, Registro.br, Cloudflare, etc.)</span>
                </li>
                <li class="flex gap-2">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">2</span>
                    <div>
                        <span>Crie um registro <strong class="font-semibold text-zinc-700 dark:text-zinc-200">A</strong> apontando para o IP do servidor:</span>
                        <div class="mt-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 font-mono text-xs text-zinc-700 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                            Tipo: A &nbsp;|&nbsp; Nome: @ (ou subdomínio) &nbsp;|&nbsp; Valor: {{ serverIp || '(IP do servidor)' }}
                        </div>
                    </div>
                </li>
                <li class="flex gap-2">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">3</span>
                    <span>Aguarde a propagação do DNS (pode levar de alguns minutos até 24h)</span>
                </li>
                <li class="flex gap-2">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">4</span>
                    <span>Clique em <strong class="font-semibold text-zinc-700 dark:text-zinc-200">Verificar DNS</strong> nesta página para ativar o domínio</span>
                </li>
            </ol>

            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-800/50 dark:bg-amber-900/20">
                <p class="text-xs text-amber-800 dark:text-amber-200">
                    <strong>Usando Cloudflare?</strong> Certifique-se de que o proxy (nuvem laranja) está
                    <strong>desativado</strong> (DNS-only) ou configure o SSL/TLS como "Full" para evitar loops de redirecionamento.
                </p>
            </div>
        </div>

        <!-- Link para verificar -->
        <div v-if="tenant_domain?.status === 'active'" class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                Seu domínio está ativo. Acesse:
                <a
                    :href="`https://${tenant_domain.domain}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-medium text-[var(--color-primary)] hover:underline"
                >
                    {{ tenant_domain.domain }}
                    <ExternalLink class="h-3 w-3" />
                </a>
            </p>
        </div>
    </div>
</template>
