<script setup>
import { ref, computed, reactive, onMounted, onUnmounted } from 'vue';
import { useForm, Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import MemberBuilderPreview from '@/components/member-builder/MemberBuilderPreview.vue';

defineOptions({ layout: null });

const BODY_CLASS = 'member-builder-active';
onMounted(() => document.body.classList.add(BODY_CLASS));
onUnmounted(() => document.body.classList.remove(BODY_CLASS));
import Button from '@/components/ui/Button.vue';
import Toggle from '@/components/ui/Toggle.vue';
import {
    Palette,
    LayoutList,
    LogIn,
    Layers,
    ShoppingBag,
    Users,
    MessageSquare,
    Globe,
    Award,
    Smartphone,
    Bell,
    Plus,
    Trash2,
    ChevronDown,
    ExternalLink,
    X,
    Trophy,
    GripVertical,
    ArrowUp,
    ArrowDown,
    Search,
    Minus,
} from 'lucide-vue-next';

const props = defineProps({
    produto: { type: Object, required: true },
    tenant_products: { type: Array, default: () => [] },
    dns_target_host: { type: String, default: null },
    dns_target_ip: { type: String, default: null },
    app_url: { type: String, default: '' },
});

const activeTab = ref('aparencia');

const configForm = useForm({
    member_area_config: {
        theme: { ...props.produto.member_area_config?.theme },
        hero: { ...props.produto.member_area_config?.hero },
        logos: { favicon: '', ...props.produto.member_area_config?.logos },
        sidebar: {
            ...props.produto.member_area_config?.sidebar,
            items: (props.produto.member_area_config?.sidebar?.items ?? [
                { title: 'Início', icon: '', link: '/', open_external: false },
            ]).map(item => ({ ...item, icon: item.icon || '' })),
            icon_bar: (props.produto.member_area_config?.sidebar?.icon_bar ?? []).map(item => ({ ...item })),
        },
        login: {
            title: '',
            subtitle: '',
            primary_color: '#0ea5e9',
            background_color: '#18181b',
            logo: '',
            background_image: '',
            password_mode: props.produto.member_area_config?.login?.password_mode ?? 'auto',
            default_password: props.produto.member_area_config?.login?.default_password ?? '',
            login_without_password: props.produto.member_area_config?.login?.login_without_password ?? false,
            ...props.produto.member_area_config?.login,
        },
        pwa: { name: '', short_name: '', theme_color: '#0ea5e9', push_enabled: false, ...props.produto.member_area_config?.pwa },
        certificate: { ...props.produto.member_area_config?.certificate },
        community_enabled: props.produto.member_area_config?.community_enabled ?? false,
        gamification: { enabled: false, achievements: [], ...props.produto.member_area_config?.gamification },
    },
    domain_type: props.produto.member_area_domain?.type ?? 'path',
    domain_value: props.produto.member_area_domain?.value ?? props.produto.checkout_slug ?? '',
});

const base = computed(() => `/produtos/${props.produto.id}/member-builder`);

const loginAccessMode = computed({
    get() {
        const login = configForm.member_area_config?.login ?? {};
        return login.login_without_password ? 'email_only' : (login.password_mode || 'auto');
    },
    set(value) {
        configForm.member_area_config.login.login_without_password = value === 'email_only';
        configForm.member_area_config.login.password_mode = value === 'email_only' ? 'auto' : value;
    },
});

const pushSubscribersCount = computed(() => props.produto.push_subscribers_count ?? null);
const pushForm = reactive({ title: '', body: '' });
const pushSending = ref(false);
const pushSendResult = ref(null);
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
async function sendPushNotification() {
    if (pushSending.value || !pushForm.title.trim() || !pushForm.body.trim()) return;
    pushSendResult.value = null;
    pushSending.value = true;
    try {
        const { data } = await axios.post(
            `${base.value}/send-push`,
            { title: pushForm.title.trim(), body: pushForm.body.trim() },
            { headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }
        );
        pushSendResult.value = { success: true, message: data?.message ?? `Notificação enviada para ${data?.sent ?? 0} destinatário(s).` };
        pushForm.title = '';
        pushForm.body = '';
    } catch (e) {
        const msg = e.response?.data?.message ?? e.response?.data?.errors?.title?.[0] ?? e.message ?? 'Erro ao enviar.';
        pushSendResult.value = { success: false, message: msg };
    } finally {
        pushSending.value = false;
    }
}

const page = usePage();
const baseUrlForLink = computed(() => props.app_url || (page.props.app_url ?? '') || (typeof window !== 'undefined' ? window.location.origin : '') || '');
const memberAreaFullLink = computed(() => {
    const type = configForm.domain_type;
    const val = String(configForm.domain_value || props.produto.checkout_slug || '').trim().toLowerCase();
    const base = baseUrlForLink.value;
    const protocol = base.startsWith('https') ? 'https' : 'http';

    if (type === 'path') {
        const seg = val.replace(/[^a-z0-9]/g, '') || props.produto.checkout_slug;
        return seg ? `${base}/m/${seg}` : `${base}/m/${props.produto.checkout_slug}`;
    }
    if (type === 'custom' && val) {
        const host = val.replace(/^https?:\/\//, '').split('/')[0].trim();
        return host ? `${protocol}://${host}` : '';
    }
    return props.produto.member_area_url || `${base}/m/${props.produto.checkout_slug}`;
});

const tabs = [
    { id: 'aparencia', label: 'Aparência', icon: Palette, hasPreview: true, previewMode: 'area' },
    { id: 'sidebar', label: 'Sidebar', icon: LayoutList, hasPreview: true, previewMode: 'sidebar' },
    { id: 'login', label: 'Login', icon: LogIn, hasPreview: true, previewMode: 'login' },
    { id: 'modulos', label: 'Módulos', icon: Layers, hasPreview: false },
    { id: 'loja', label: 'Loja interna', icon: ShoppingBag, hasPreview: false },
    { id: 'turmas', label: 'Turmas', icon: Users, hasPreview: false },
    { id: 'comentarios', label: 'Comentários', icon: MessageSquare, hasPreview: false },
    { id: 'comunidade', label: 'Comunidade', icon: Globe, hasPreview: false },
    { id: 'certificado', label: 'Certificado', icon: Award, hasPreview: false },
    { id: 'gamificacao', label: 'Gamificação', icon: Trophy, hasPreview: false },
    { id: 'pwa', label: 'PWA e URL', icon: Smartphone, hasPreview: false },
];

const currentTab = computed(() => tabs.find((t) => t.id === activeTab.value));
const showPreview = computed(() => currentTab.value?.hasPreview ?? false);
const previewMode = computed(() => currentTab.value?.previewMode ?? 'area');

function saveConfig() {
    const payload = {
        member_area_config: configForm.member_area_config,
    };
    // Evita bloquear salvamento de outras abas por validação de domínio.
    if (activeTab.value === 'pwa') {
        payload.domain_type = configForm.domain_type ?? 'path';
        payload.domain_value = configForm.domain_value ?? '';
    }

    configForm.transform(() => ({ ...payload, _method: 'PUT' })).post(`${base.value}/config`, {
        preserveScroll: true,
        onSuccess: () => (activeTab.value = activeTab.value),
    });
}
// ── Drag-and-drop for sections ──
const dragSectionIdx = ref(null);
const dragOverSectionIdx = ref(null);

function onSectionDragStart(idx, event) {
    dragSectionIdx.value = idx;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', idx);
    // Add a slight delay to allow browser to create drag ghost
    requestAnimationFrame(() => {
        if (event.target) event.target.style.opacity = '0.4';
    });
}
function onSectionDragEnd(event) {
    if (event.target) event.target.style.opacity = '';
    dragSectionIdx.value = null;
    dragOverSectionIdx.value = null;
}
function onSectionDragOver(idx, event) {
    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
    dragOverSectionIdx.value = idx;
}
function onSectionDragLeave(idx) {
    if (dragOverSectionIdx.value === idx) {
        dragOverSectionIdx.value = null;
    }
}
function onSectionDrop(idx, event) {
    event.preventDefault();
    const from = dragSectionIdx.value;
    const to = idx;
    dragSectionIdx.value = null;
    dragOverSectionIdx.value = null;
    if (from === null || from === to) return;
    // Optimistic local reorder
    const sections = [...props.produto.sections];
    const [moved] = sections.splice(from, 1);
    sections.splice(to, 0, moved);
    props.produto.sections.splice(0, props.produto.sections.length, ...sections);
    // Persist to backend
    const ids = sections.map(s => s.id);
    axios.post(`${base.value}/sections-reorder`, { ids }).catch(() => {
        // Revert on error — reload page to get fresh data
        router.reload({ preserveScroll: true });
    });
}

function addSection() {
    const title = prompt('Título da seção:');
    if (!title) return;
    router.post(`${base.value}/sections`, { title }, { preserveScroll: true });
}
function deleteSection(sectionId) {
    if (!confirm('Remover esta seção e todo o conteúdo?')) return;
    router.delete(`${base.value}/sections/${sectionId}`, { preserveScroll: true });
}
function addModule(sectionId) {
    const title = prompt('Título do módulo:');
    if (!title) return;
    router.post(`${base.value}/sections/${sectionId}/modules`, { title }, { preserveScroll: true });
}
function deleteModule(moduleId) {
    if (!confirm('Remover este módulo e todas as aulas?')) return;
    router.delete(`${base.value}/modules/${moduleId}`, { preserveScroll: true });
}
function addLesson(moduleId) {
    const title = prompt('Título da aula:');
    if (!title) return;
    router.post(`${base.value}/modules/${moduleId}/lessons`, { title, type: 'video', content_url: '', watermark_enabled: false }, { preserveScroll: true });
}
function deleteLesson(lessonId) {
    if (!confirm('Remover esta aula?')) return;
    router.delete(`${base.value}/lessons/${lessonId}`, { preserveScroll: true });
}
function addInternalProduct() {
    const id = prompt('ID do produto relacionado:');
    if (!id) return;
    const relatedId = parseInt(id, 10);
    if (!relatedId) return;
    router.post(`${base.value}/internal-products`, { related_product_id: relatedId }, { preserveScroll: true });
}
function removeInternalProduct(internalProductId) {
    router.delete(`${base.value}/internal-products/${internalProductId}`, { preserveScroll: true });
}
function addTurma() {
    const name = prompt('Nome da turma:');
    if (!name) return;
    router.post(`${base.value}/turmas`, { name }, { preserveScroll: true });
}
function deleteTurma(turmaId) {
    if (!confirm('Remover esta turma?')) return;
    router.delete(`${base.value}/turmas/${turmaId}`, { preserveScroll: true });
}
function addCommunityPage() {
    const title = prompt('Título da página:');
    if (!title) return;
    router.post(`${base.value}/community-pages`, { title, is_public_posting: true }, { preserveScroll: true });
}
function deleteCommunityPage(pageId) {
    if (!confirm('Remover esta página e todos os posts?')) return;
    router.delete(`${base.value}/community-pages/${pageId}`, { preserveScroll: true });
}

const inputClass = 'block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200';

// ── Sidebar menu items helpers ──
const popularFaIcons = [
    { class: 'fa-solid fa-house', label: 'Casa' },
    { class: 'fa-solid fa-book', label: 'Livro' },
    { class: 'fa-solid fa-video', label: 'Vídeo' },
    { class: 'fa-solid fa-play', label: 'Play' },
    { class: 'fa-solid fa-graduation-cap', label: 'Graduação' },
    { class: 'fa-solid fa-star', label: 'Estrela' },
    { class: 'fa-solid fa-heart', label: 'Coração' },
    { class: 'fa-solid fa-trophy', label: 'Troféu' },
    { class: 'fa-solid fa-certificate', label: 'Certificado' },
    { class: 'fa-solid fa-award', label: 'Prêmio' },
    { class: 'fa-solid fa-fire', label: 'Fogo' },
    { class: 'fa-solid fa-bolt', label: 'Raio' },
    { class: 'fa-solid fa-rocket', label: 'Foguete' },
    { class: 'fa-solid fa-gem', label: 'Diamante' },
    { class: 'fa-solid fa-crown', label: 'Coroa' },
    { class: 'fa-solid fa-lightbulb', label: 'Lâmpada' },
    { class: 'fa-solid fa-chart-line', label: 'Gráfico' },
    { class: 'fa-solid fa-users', label: 'Usuários' },
    { class: 'fa-solid fa-comments', label: 'Comentários' },
    { class: 'fa-solid fa-envelope', label: 'E-mail' },
    { class: 'fa-solid fa-bell', label: 'Sino' },
    { class: 'fa-solid fa-calendar', label: 'Calendário' },
    { class: 'fa-solid fa-clock', label: 'Relógio' },
    { class: 'fa-solid fa-gear', label: 'Config' },
    { class: 'fa-solid fa-lock', label: 'Cadeado' },
    { class: 'fa-solid fa-unlock', label: 'Desbloqueado' },
    { class: 'fa-solid fa-shield', label: 'Escudo' },
    { class: 'fa-solid fa-download', label: 'Download' },
    { class: 'fa-solid fa-upload', label: 'Upload' },
    { class: 'fa-solid fa-link', label: 'Link' },
    { class: 'fa-solid fa-image', label: 'Imagem' },
    { class: 'fa-solid fa-music', label: 'Música' },
    { class: 'fa-solid fa-headphones', label: 'Fone' },
    { class: 'fa-solid fa-microphone', label: 'Microfone' },
    { class: 'fa-solid fa-podcast', label: 'Podcast' },
    { class: 'fa-solid fa-file-pdf', label: 'PDF' },
    { class: 'fa-solid fa-file', label: 'Arquivo' },
    { class: 'fa-solid fa-folder', label: 'Pasta' },
    { class: 'fa-solid fa-code', label: 'Código' },
    { class: 'fa-solid fa-laptop', label: 'Laptop' },
    { class: 'fa-solid fa-mobile-screen', label: 'Mobile' },
    { class: 'fa-solid fa-globe', label: 'Globo' },
    { class: 'fa-solid fa-map', label: 'Mapa' },
    { class: 'fa-solid fa-location-dot', label: 'Localização' },
    { class: 'fa-solid fa-cart-shopping', label: 'Carrinho' },
    { class: 'fa-solid fa-bag-shopping', label: 'Sacola' },
    { class: 'fa-solid fa-credit-card', label: 'Cartão' },
    { class: 'fa-solid fa-money-bill', label: 'Dinheiro' },
    { class: 'fa-solid fa-wallet', label: 'Carteira' },
    { class: 'fa-solid fa-circle-check', label: 'Check' },
    { class: 'fa-solid fa-circle-info', label: 'Info' },
    { class: 'fa-solid fa-circle-question', label: 'Ajuda' },
    { class: 'fa-solid fa-circle-exclamation', label: 'Alerta' },
    { class: 'fa-solid fa-wand-magic-sparkles', label: 'Magia' },
    { class: 'fa-solid fa-pen', label: 'Caneta' },
    { class: 'fa-solid fa-palette', label: 'Paleta' },
    { class: 'fa-solid fa-paint-roller', label: 'Rolo' },
    { class: 'fa-solid fa-bullseye', label: 'Alvo' },
    { class: 'fa-solid fa-handshake', label: 'Acordo' },
    { class: 'fa-solid fa-gift', label: 'Presente' },
    { class: 'fa-brands fa-whatsapp', label: 'WhatsApp' },
    { class: 'fa-brands fa-telegram', label: 'Telegram' },
    { class: 'fa-brands fa-instagram', label: 'Instagram' },
    { class: 'fa-brands fa-youtube', label: 'YouTube' },
    { class: 'fa-brands fa-tiktok', label: 'TikTok' },
    { class: 'fa-brands fa-discord', label: 'Discord' },
];

const iconPickerOpen = ref(false);
const iconPickerItemIndex = ref(-1);
const iconPickerSearch = ref('');

const filteredIcons = computed(() => {
    const q = iconPickerSearch.value.toLowerCase().trim();
    if (!q) return popularFaIcons;
    return popularFaIcons.filter(ic => ic.label.toLowerCase().includes(q) || ic.class.toLowerCase().includes(q));
});

function openIconPicker(itemIndex) {
    iconPickerItemIndex.value = itemIndex;
    iconPickerSearch.value = '';
    iconPickerOpen.value = true;
}
function selectIcon(iconClass) {
    const idx = iconPickerItemIndex.value;
    if (idx >= 0 && configForm.member_area_config.sidebar.items[idx]) {
        configForm.member_area_config.sidebar.items[idx].icon = iconClass;
    }
    iconPickerOpen.value = false;
}
function clearIcon(itemIndex) {
    if (configForm.member_area_config.sidebar.items[itemIndex]) {
        configForm.member_area_config.sidebar.items[itemIndex].icon = '';
    }
}
function addSidebarItem() {
    if (!configForm.member_area_config.sidebar.items) {
        configForm.member_area_config.sidebar.items = [];
    }
    configForm.member_area_config.sidebar.items.push({ title: 'Novo link', icon: '', link: '/', open_external: false });
}
function addSidebarSeparator() {
    if (!configForm.member_area_config.sidebar.items) {
        configForm.member_area_config.sidebar.items = [];
    }
    configForm.member_area_config.sidebar.items.push({ type: 'separator' });
}
function removeSidebarItem(index) {
    configForm.member_area_config.sidebar.items.splice(index, 1);
}
function moveSidebarItem(index, direction) {
    const items = configForm.member_area_config.sidebar.items;
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= items.length) return;
    const temp = items[index];
    items[index] = items[newIndex];
    items[newIndex] = temp;
    configForm.member_area_config.sidebar.items = [...items];
}

// ── Icon Bar helpers ──
const iconBarPickerOpen = ref(false);
const iconBarPickerIndex = ref(-1);

function openIconBarPicker(index) {
    iconBarPickerIndex.value = index;
    iconPickerSearch.value = '';
    iconBarPickerOpen.value = true;
}
function selectIconBarIcon(iconClass) {
    const idx = iconBarPickerIndex.value;
    if (idx >= 0 && configForm.member_area_config.sidebar.icon_bar[idx]) {
        configForm.member_area_config.sidebar.icon_bar[idx].icon = iconClass;
    }
    iconBarPickerOpen.value = false;
}
function addIconBarItem() {
    if (!configForm.member_area_config.sidebar.icon_bar) {
        configForm.member_area_config.sidebar.icon_bar = [];
    }
    configForm.member_area_config.sidebar.icon_bar.push({ icon: 'fa-solid fa-house', link: '/', tooltip: '', open_external: false });
}
function removeIconBarItem(index) {
    configForm.member_area_config.sidebar.icon_bar.splice(index, 1);
}
function moveIconBarItem(index, direction) {
    const items = configForm.member_area_config.sidebar.icon_bar;
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= items.length) return;
    const temp = items[index];
    items[index] = items[newIndex];
    items[newIndex] = temp;
    configForm.member_area_config.sidebar.icon_bar = [...items];
}
</script>

<template>
    <Teleport to="body">
    <div
        class="fixed inset-0 z-[100010] flex flex-col bg-zinc-100 dark:bg-zinc-950"
        style="pointer-events: auto"
    >
        <!-- Header: abas + fechar -->
        <header class="flex h-14 shrink-0 items-center justify-between border-b border-zinc-200 bg-white px-4 dark:border-zinc-800 dark:bg-zinc-900">
            <nav class="flex flex-1 items-center gap-1 overflow-x-auto">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    :class="[
                        'flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition',
                        activeTab === tab.id
                            ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900'
                            : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100',
                    ]"
                    @click="activeTab = tab.id"
                >
                    <component :is="tab.icon" class="h-4 w-4 shrink-0" />
                    {{ tab.label }}
                </button>
            </nav>
            <div class="flex shrink-0 items-center gap-2">
                <a
                    :href="produto.member_area_url"
                    target="_blank"
                    rel="noopener"
                    class="hidden items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800 sm:flex"
                >
                    <ExternalLink class="h-4 w-4" />
                    Ver área
                </a>
                <Link
                    :href="`/produtos/${produto.id}/edit?tab=geral`"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-200 hover:text-zinc-900 dark:hover:bg-zinc-700 dark:hover:text-zinc-100"
                    title="Fechar Member Builder"
                >
                    <X class="h-5 w-5" />
                </Link>
            </div>
        </header>

        <!-- Conteúdo: sidebar config + preview -->
        <div :class="['flex min-h-0 flex-1 flex-col overflow-hidden', showPreview ? 'lg:flex-row' : '']">
        <!-- Painel de configuração (esquerda) -->
        <aside
            :class="[
                'min-h-0 shrink-0 overflow-y-auto border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900',
                showPreview ? 'lg:w-80 lg:border-b-0 lg:border-r' : 'flex-1 w-full min-w-0',
            ]"
        >
            <div class="p-4">
                <!-- Aparência -->
                <template v-if="activeTab === 'aparencia'">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Tema e hero</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Favicon (ícone da aba do navegador)</label>
                            <input v-model="configForm.member_area_config.logos.favicon" type="url" :class="inputClass" class="w-full" placeholder="https://... ou /storage/..." />
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">URL do ícone. Usado na aba do navegador e no PWA. 192×192 ou 512×512 px.</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Cor primária</label>
                            <input v-model="configForm.member_area_config.theme.primary" type="color" class="h-9 w-full cursor-pointer rounded-lg border dark:border-zinc-600" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Fundo</label>
                            <input v-model="configForm.member_area_config.theme.background" type="color" class="h-9 w-full cursor-pointer rounded-lg border dark:border-zinc-600" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Título do hero</label>
                            <input v-model="configForm.member_area_config.hero.title" type="text" :class="inputClass" placeholder="Título" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Subtítulo</label>
                            <input v-model="configForm.member_area_config.hero.subtitle" type="text" :class="inputClass" placeholder="Subtítulo" />
                        </div>
                    </div>
                    <Button type="button" class="mt-4" @click="saveConfig" :disabled="configForm.processing">Salvar</Button>
                </template>

                <!-- Sidebar -->
                <template v-else-if="activeTab === 'sidebar'">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Menu da sidebar</h2>
                    <div class="space-y-4">
                        <Toggle v-model="configForm.member_area_config.sidebar.collapsible" label="Sidebar colapsável" />

                        <!-- Icon Bar editor -->
                        <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <label class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Barra de ícones</label>
                                    <p class="text-[11px] text-zinc-400 dark:text-zinc-500">Ícones horizontais exibidos na sidebar lateral.</p>
                                </div>
                                <button
                                    type="button"
                                    class="flex items-center gap-1 rounded-lg bg-zinc-100 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-600"
                                    @click="addIconBarItem"
                                >
                                    <Plus class="h-3.5 w-3.5" /> Ícone
                                </button>
                            </div>

                            <!-- Preview da barra -->
                            <div v-if="configForm.member_area_config.sidebar.icon_bar?.length" class="mb-3 flex items-center justify-center gap-2 rounded-lg bg-zinc-800 p-2.5">
                                <a
                                    v-for="(ib, ibIdx) in configForm.member_area_config.sidebar.icon_bar"
                                    :key="'preview-' + ibIdx"
                                    class="flex h-9 w-9 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/10 hover:text-white"
                                    :title="ib.tooltip || ib.link"
                                >
                                    <i v-if="ib.icon" :class="ib.icon" class="text-base"></i>
                                    <span v-else class="text-xs">?</span>
                                </a>
                            </div>

                            <div class="space-y-2">
                                <div
                                    v-for="(ib, ibIdx) in configForm.member_area_config.sidebar.icon_bar"
                                    :key="ibIdx"
                                    class="flex items-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-2 dark:border-zinc-700 dark:bg-zinc-800/60"
                                >
                                    <!-- Icon preview -->
                                    <button
                                        type="button"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-zinc-300 bg-white transition hover:border-zinc-400 dark:border-zinc-600 dark:bg-zinc-800 dark:hover:border-zinc-500"
                                        :title="ib.icon || 'Escolher ícone'"
                                        @click="openIconBarPicker(ibIdx)"
                                    >
                                        <i v-if="ib.icon" :class="ib.icon" class="text-base text-zinc-700 dark:text-zinc-300"></i>
                                        <span v-else class="text-xs text-zinc-400">?</span>
                                    </button>
                                    <!-- Link -->
                                    <input
                                        v-model="ib.link"
                                        type="text"
                                        :class="inputClass"
                                        class="min-w-0 flex-1 text-xs"
                                        placeholder="/ ou https://..."
                                    />
                                    <!-- Tooltip -->
                                    <input
                                        v-model="ib.tooltip"
                                        type="text"
                                        :class="inputClass"
                                        class="w-24 shrink-0 text-xs"
                                        placeholder="Tooltip"
                                    />
                                    <!-- Ações -->
                                    <div class="flex shrink-0 items-center gap-0.5">
                                        <button
                                            type="button"
                                            :disabled="ibIdx === 0"
                                            class="rounded p-1 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-700 disabled:opacity-30 dark:hover:bg-zinc-700"
                                            title="Mover para esquerda"
                                            @click="moveIconBarItem(ibIdx, -1)"
                                        >
                                            <ArrowUp class="h-3 w-3" />
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="ibIdx === configForm.member_area_config.sidebar.icon_bar.length - 1"
                                            class="rounded p-1 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-700 disabled:opacity-30 dark:hover:bg-zinc-700"
                                            title="Mover para direita"
                                            @click="moveIconBarItem(ibIdx, 1)"
                                        >
                                            <ArrowDown class="h-3 w-3" />
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded p-1 text-red-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/30"
                                            title="Remover"
                                            @click="removeIconBarItem(ibIdx)"
                                        >
                                            <Trash2 class="h-3 w-3" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <p v-if="!configForm.member_area_config.sidebar.icon_bar?.length" class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                                Nenhum ícone. Clique em "Ícone" para adicionar.
                            </p>
                        </div>

                        <!-- Menu items editor -->
                        <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <div class="mb-3 flex items-center justify-between">
                                <label class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Links do menu</label>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="flex items-center gap-1 rounded-lg bg-zinc-100 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-600"
                                        @click="addSidebarSeparator"
                                    >
                                        <Minus class="h-3.5 w-3.5" /> Separador
                                    </button>
                                    <button
                                        type="button"
                                        class="flex items-center gap-1 rounded-lg bg-zinc-100 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-600"
                                        @click="addSidebarItem"
                                    >
                                        <Plus class="h-3.5 w-3.5" /> Link
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <div
                                    v-for="(item, idx) in configForm.member_area_config.sidebar.items"
                                    :key="idx"
                                    :class="[
                                        'rounded-xl border p-3',
                                        item.type === 'separator'
                                            ? 'border-dashed border-zinc-300 bg-zinc-100/50 dark:border-zinc-600 dark:bg-zinc-800/30'
                                            : 'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/60',
                                    ]"
                                >
                                    <div class="flex items-center justify-between" :class="item.type !== 'separator' ? 'mb-2' : ''">
                                        <span class="flex items-center gap-1.5 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                            <GripVertical class="h-3.5 w-3.5" />
                                            <template v-if="item.type === 'separator'">
                                                <Minus class="h-3.5 w-3.5" /> Separador
                                            </template>
                                            <template v-else>
                                                Item {{ idx + 1 }}
                                            </template>
                                        </span>
                                        <div class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                :disabled="idx === 0"
                                                class="rounded p-1 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-700 disabled:opacity-30 dark:hover:bg-zinc-700 dark:hover:text-zinc-200"
                                                title="Mover para cima"
                                                @click="moveSidebarItem(idx, -1)"
                                            >
                                                <ArrowUp class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                :disabled="idx === configForm.member_area_config.sidebar.items.length - 1"
                                                class="rounded p-1 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-700 disabled:opacity-30 dark:hover:bg-zinc-700 dark:hover:text-zinc-200"
                                                title="Mover para baixo"
                                                @click="moveSidebarItem(idx, 1)"
                                            >
                                                <ArrowDown class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded p-1 text-red-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/30"
                                                title="Remover item"
                                                @click="removeSidebarItem(idx)"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Campos de link (não exibe para separador) -->
                                    <div v-if="item.type !== 'separator'" class="space-y-2">
                                        <!-- Título -->
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-zinc-500 dark:text-zinc-400">Título</label>
                                            <input v-model="item.title" type="text" :class="inputClass" placeholder="Ex: Início" />
                                        </div>
                                        <!-- Link -->
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-zinc-500 dark:text-zinc-400">Link</label>
                                            <input v-model="item.link" type="text" :class="inputClass" placeholder="/ ou https://..." />
                                        </div>
                                        <!-- Ícone Font Awesome -->
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-zinc-500 dark:text-zinc-400">Ícone (Font Awesome)</label>
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-zinc-300 bg-white dark:border-zinc-600 dark:bg-zinc-800"
                                                >
                                                    <i v-if="item.icon" :class="item.icon" class="text-base text-zinc-700 dark:text-zinc-300"></i>
                                                    <span v-else class="text-xs text-zinc-400">—</span>
                                                </div>
                                                <input
                                                    v-model="item.icon"
                                                    type="text"
                                                    :class="inputClass"
                                                    class="flex-1 font-mono text-xs"
                                                    placeholder="fa-solid fa-house"
                                                />
                                                <button
                                                    type="button"
                                                    class="shrink-0 rounded-lg bg-zinc-900 px-2.5 py-2 text-xs font-medium text-white transition hover:bg-zinc-800 dark:bg-zinc-600 dark:hover:bg-zinc-500"
                                                    @click="openIconPicker(idx)"
                                                >
                                                    Escolher
                                                </button>
                                                <button
                                                    v-if="item.icon"
                                                    type="button"
                                                    class="shrink-0 rounded-lg p-2 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-600 dark:hover:bg-zinc-700"
                                                    title="Remover ícone"
                                                    @click="clearIcon(idx)"
                                                >
                                                    <X class="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </div>
                                        <!-- Abrir externo -->
                                        <Toggle v-model="item.open_external" label="Abrir em nova aba" />
                                    </div>
                                </div>
                            </div>
                            <p v-if="!configForm.member_area_config.sidebar.items?.length" class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                                Nenhum link. Clique em "Adicionar".
                            </p>
                        </div>
                    </div>
                    <Button type="button" class="mt-4" @click="saveConfig" :disabled="configForm.processing">Salvar</Button>

                    <!-- Icon Picker Modal -->
                    <Teleport to="body">
                        <div v-if="iconPickerOpen" class="fixed inset-0 z-[100020] flex items-center justify-center p-4">
                            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="iconPickerOpen = false" />
                            <div class="relative z-10 w-full max-w-lg rounded-2xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Escolher ícone</h3>
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                                        @click="iconPickerOpen = false"
                                    >
                                        <X class="h-4 w-4" />
                                    </button>
                                </div>
                                <div class="px-5 pt-3">
                                    <div class="relative">
                                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                        <input
                                            v-model="iconPickerSearch"
                                            type="text"
                                            class="block w-full rounded-lg border border-zinc-300 bg-white py-2 pl-9 pr-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200"
                                            placeholder="Buscar ícone..."
                                        />
                                    </div>
                                </div>
                                <div class="grid max-h-[50vh] grid-cols-6 gap-1 overflow-y-auto p-4 sm:grid-cols-8">
                                    <button
                                        v-for="ic in filteredIcons"
                                        :key="ic.class"
                                        type="button"
                                        class="group flex flex-col items-center justify-center gap-1 rounded-xl p-2.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                        :title="ic.label + ' — ' + ic.class"
                                        @click="selectIcon(ic.class)"
                                    >
                                        <i :class="ic.class" class="text-lg text-zinc-600 transition group-hover:text-zinc-900 dark:text-zinc-400 dark:group-hover:text-zinc-100"></i>
                                        <span class="max-w-full truncate text-[9px] text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300">{{ ic.label }}</span>
                                    </button>
                                    <p v-if="!filteredIcons.length" class="col-span-full py-6 text-center text-xs text-zinc-500">
                                        Nenhum ícone encontrado. Você pode digitar a classe manualmente.
                                    </p>
                                </div>
                                <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                        Ou digite diretamente a classe do Font Awesome no campo, ex: <code class="rounded bg-zinc-100 px-1 dark:bg-zinc-800">fa-solid fa-house</code>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </Teleport>

                    <!-- Icon Bar Picker Modal -->
                    <Teleport to="body">
                        <div v-if="iconBarPickerOpen" class="fixed inset-0 z-[100020] flex items-center justify-center p-4">
                            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="iconBarPickerOpen = false" />
                            <div class="relative z-10 w-full max-w-lg rounded-2xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Escolher ícone da barra</h3>
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                                        @click="iconBarPickerOpen = false"
                                    >
                                        <X class="h-4 w-4" />
                                    </button>
                                </div>
                                <div class="px-5 pt-3">
                                    <div class="relative">
                                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                        <input
                                            v-model="iconPickerSearch"
                                            type="text"
                                            class="block w-full rounded-lg border border-zinc-300 bg-white py-2 pl-9 pr-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200"
                                            placeholder="Buscar ícone..."
                                        />
                                    </div>
                                </div>
                                <div class="grid max-h-[50vh] grid-cols-6 gap-1 overflow-y-auto p-4 sm:grid-cols-8">
                                    <button
                                        v-for="ic in filteredIcons"
                                        :key="ic.class"
                                        type="button"
                                        class="group flex flex-col items-center justify-center gap-1 rounded-xl p-2.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                        :title="ic.label + ' — ' + ic.class"
                                        @click="selectIconBarIcon(ic.class)"
                                    >
                                        <i :class="ic.class" class="text-lg text-zinc-600 transition group-hover:text-zinc-900 dark:text-zinc-400 dark:group-hover:text-zinc-100"></i>
                                        <span class="max-w-full truncate text-[9px] text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300">{{ ic.label }}</span>
                                    </button>
                                    <p v-if="!filteredIcons.length" class="col-span-full py-6 text-center text-xs text-zinc-500">
                                        Nenhum ícone encontrado.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </Teleport>
                </template>

                <!-- Login -->
                <template v-else-if="activeTab === 'login'">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Tela de login</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Logo (URL)</label>
                            <input v-model="configForm.member_area_config.login.logo" type="url" :class="inputClass" placeholder="https://..." />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Imagem de fundo (URL)</label>
                            <input v-model="configForm.member_area_config.login.background_image" type="url" :class="inputClass" placeholder="https://..." />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Cor de fundo (sem imagem)</label>
                            <div class="flex items-center gap-2">
                                <input v-model="configForm.member_area_config.login.background_color" type="color" class="h-9 w-20 cursor-pointer rounded-lg border dark:border-zinc-600" />
                                <input v-model="configForm.member_area_config.login.background_color" type="text" :class="inputClass" class="font-mono text-sm" placeholder="#18181b" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Título</label>
                            <input v-model="configForm.member_area_config.login.title" type="text" :class="inputClass" placeholder="Área de Membros" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Subtítulo</label>
                            <input v-model="configForm.member_area_config.login.subtitle" type="text" :class="inputClass" placeholder="Entre com seu e-mail e senha" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Cor primária (botão e links)</label>
                            <input v-model="configForm.member_area_config.login.primary_color" type="color" class="h-9 w-full cursor-pointer rounded-lg border dark:border-zinc-600" />
                        </div>
                        <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <label class="mb-2 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Definir senha (novos acessos)</label>
                            <p class="mb-2 text-xs text-zinc-500 dark:text-zinc-400">Escolha apenas uma opção.</p>
                            <div class="space-y-2">
                                <label class="flex items-center gap-2">
                                    <input v-model="loginAccessMode" type="radio" value="auto" class="rounded border-zinc-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)]" />
                                    <span class="text-sm">Gerada automaticamente (aleatória) — enviada no e-mail de acesso</span>
                                </label>
                                <label class="flex items-center gap-2">
                                    <input v-model="loginAccessMode" type="radio" value="default" class="rounded border-zinc-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)]" />
                                    <span class="text-sm">Senha padrão — todos os novos acessos usam a mesma senha</span>
                                </label>
                                <label class="flex items-center gap-2">
                                    <input v-model="loginAccessMode" type="radio" value="email_only" class="rounded border-zinc-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)]" />
                                    <span class="text-sm">Permitir login apenas com e-mail (menos seguro) — campo de senha não é exibido</span>
                                </label>
                            </div>
                            <div v-if="loginAccessMode === 'default'" class="mt-3">
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Senha padrão</label>
                                <input v-model="configForm.member_area_config.login.default_password" type="password" autocomplete="new-password" :class="inputClass" placeholder="Digite a senha padrão" class="max-w-xs" />
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Será usada por todos os alunos ao acessar esta área. Pode ser incluída no e-mail com a variável {senha} no template.</p>
                            </div>
                        </div>
                    </div>
                    <Button type="button" class="mt-4" @click="saveConfig" :disabled="configForm.processing">Salvar</Button>
                </template>

                <!-- Módulos -->
                <template v-else-if="activeTab === 'modulos'">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Seções e módulos</h2>
                        <Button size="sm" @click="addSection"><Plus class="h-4 w-4" /> Seção</Button>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="(section, sIdx) in produto.sections"
                            :key="section.id"
                            class="rounded-lg border p-3 transition-all duration-150"
                            :class="[
                                dragOverSectionIdx === sIdx && dragSectionIdx !== sIdx
                                    ? 'border-blue-500 bg-blue-50/50 dark:bg-blue-900/20'
                                    : 'border-zinc-200 dark:border-zinc-700',
                                dragSectionIdx === sIdx ? 'opacity-40' : '',
                            ]"
                            draggable="true"
                            @dragstart="onSectionDragStart(sIdx, $event)"
                            @dragend="onSectionDragEnd($event)"
                            @dragover="onSectionDragOver(sIdx, $event)"
                            @dragleave="onSectionDragLeave(sIdx)"
                            @drop="onSectionDrop(sIdx, $event)"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="flex h-7 w-7 shrink-0 cursor-grab items-center justify-center rounded text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-600 active:cursor-grabbing dark:hover:bg-zinc-700 dark:hover:text-zinc-300"
                                        title="Arrastar para reposicionar"
                                    >
                                        <GripVertical class="h-4 w-4" />
                                    </span>
                                    <span class="text-sm font-medium">{{ section.title }}</span>
                                </div>
                                <div class="flex gap-1">
                                    <Button size="sm" variant="outline" @click="addModule(section.id)">+ Módulo</Button>
                                    <button type="button" class="p-1 text-red-600 hover:underline" @click="deleteSection(section.id)"><Trash2 class="h-4 w-4" /></button>
                                </div>
                            </div>
                            <div v-for="mod in section.modules" :key="mod.id" class="ml-2 space-y-1 border-l-2 border-zinc-200 pl-2 dark:border-zinc-700">
                                <div class="flex items-center justify-between py-1">
                                    <span class="text-xs">{{ mod.title }}</span>
                                    <div class="flex gap-1">
                                        <Button size="sm" variant="outline" class="!py-1 !text-xs" @click="addLesson(mod.id)">+ Aula</Button>
                                        <button type="button" class="text-red-600 hover:underline" @click="deleteModule(mod.id)"><Trash2 class="h-3 w-3" /></button>
                                    </div>
                                </div>
                                <div v-for="lesson in mod.lessons" :key="lesson.id" class="flex items-center justify-between py-0.5 pl-2 text-xs text-zinc-500">
                                    <span>— {{ lesson.title }}</span>
                                    <button type="button" class="text-red-600 hover:underline" @click="deleteLesson(lesson.id)"><Trash2 class="h-3 w-3" /></button>
                                </div>
                            </div>
                        </div>
                        <p v-if="!produto.sections?.length" class="text-xs text-zinc-500">Nenhuma seção. Clique em "Seção".</p>
                    </div>
                </template>

                <!-- Loja -->
                <template v-else-if="activeTab === 'loja'">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase text-zinc-500 dark:text-zinc-400">Loja interna</h2>
                        <Button size="sm" @click="addInternalProduct">Adicionar</Button>
                    </div>
                    <ul class="space-y-2">
                        <li v-for="ip in produto.internal_products" :key="ip.id" class="flex items-center justify-between rounded-lg bg-zinc-50 py-2 px-3 text-sm dark:bg-zinc-800/50">
                            <span>{{ ip.related_product?.name ?? '#' + ip.related_product_id }}</span>
                            <button type="button" class="text-red-600 hover:underline" @click="removeInternalProduct(ip.id)">Remover</button>
                        </li>
                    </ul>
                    <p v-if="!produto.internal_products?.length" class="mt-2 text-xs text-zinc-500">Nenhum produto.</p>
                </template>

                <!-- Turmas -->
                <template v-else-if="activeTab === 'turmas'">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase text-zinc-500 dark:text-zinc-400">Turmas</h2>
                        <Button size="sm" @click="addTurma">Nova turma</Button>
                    </div>
                    <ul class="space-y-2">
                        <li v-for="t in produto.turmas" :key="t.id" class="flex items-center justify-between rounded-lg bg-zinc-50 py-2 px-3 text-sm dark:bg-zinc-800/50">
                            <span>{{ t.name }} ({{ t.users_count }})</span>
                            <button type="button" class="text-red-600 hover:underline" @click="deleteTurma(t.id)">Remover</button>
                        </li>
                    </ul>
                </template>

                <!-- Comentários -->
                <template v-else-if="activeTab === 'comentarios'">
                    <h2 class="mb-4 text-sm font-semibold uppercase text-zinc-500 dark:text-zinc-400">Comentários</h2>
                    <Link :href="`/produtos/${produto.id}/member-builder/comments`" class="text-sm text-[var(--color-primary)] hover:underline">
                        Ver e aprovar comentários <ChevronDown class="inline h-4 w-4 rotate-[270deg]" />
                    </Link>
                </template>

                <!-- Comunidade -->
                <template v-else-if="activeTab === 'comunidade'">
                    <Toggle v-model="configForm.member_area_config.community_enabled" label="Habilitar comunidade" class="mb-4" />
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase text-zinc-500 dark:text-zinc-400">Páginas</h2>
                        <Button size="sm" @click="addCommunityPage">Nova página</Button>
                    </div>
                    <ul class="space-y-2">
                        <li v-for="p in produto.community_pages" :key="p.id" class="flex items-center justify-between rounded-lg bg-zinc-50 py-2 px-3 text-sm dark:bg-zinc-800/50">
                            <span>{{ p.title }} ({{ p.is_public_posting ? 'público' : 'só instrutor' }})</span>
                            <button type="button" class="text-red-600 hover:underline" @click="deleteCommunityPage(p.id)">Remover</button>
                        </li>
                    </ul>
                    <Button type="button" class="mt-4" @click="saveConfig" :disabled="configForm.processing">Salvar</Button>
                </template>

                <!-- Certificado -->
                <template v-else-if="activeTab === 'certificado'">
                    <h2 class="mb-4 text-sm font-semibold uppercase text-zinc-500 dark:text-zinc-400">Certificado</h2>
                    <div class="space-y-4">
                        <Toggle v-model="configForm.member_area_config.certificate.enabled" label="Habilitar certificado" />
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">% conclusão mínima</label>
                            <input v-model.number="configForm.member_area_config.certificate.completion_percent" type="number" min="0" max="100" :class="inputClass" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Assinatura</label>
                            <input v-model="configForm.member_area_config.certificate.signature_text" type="text" :class="inputClass" />
                        </div>
                    </div>
                    <Button type="button" class="mt-4" @click="saveConfig" :disabled="configForm.processing">Salvar</Button>
                </template>

                <!-- Gamificação -->
                <template v-else-if="activeTab === 'gamificacao'">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Gamificação</h2>
                    <div class="space-y-4">
                        <Toggle v-model="configForm.member_area_config.gamification.enabled" label="Habilitar gamificação" />
                        <p v-if="configForm.member_area_config.gamification.enabled" class="text-xs text-zinc-600 dark:text-zinc-400">Configure conquistas no Member Builder completo (abrir produto e clicar em Member Builder) para personalizar badges, gatilhos e descrições.</p>
                    </div>
                    <Button type="button" class="mt-4" @click="saveConfig" :disabled="configForm.processing">Salvar</Button>
                </template>

                <!-- PWA e URL -->
                <template v-else-if="activeTab === 'pwa'">
                    <div class="mx-auto max-w-3xl space-y-6">
                        <div class="min-w-0 flex-1 space-y-6">
                            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800/50">
                                <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                    <Globe class="h-4 w-4 text-sky-500" />
                                    URL da área
                                </h3>
                                <div class="space-y-4">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Tipo de URL</label>
                                        <select v-model="configForm.domain_type" :class="inputClass" class="w-full">
                                            <option value="path">Slug</option>
                                            <option value="custom">Domínio</option>
                                        </select>
                                    </div>
                                    <div v-if="configForm.domain_type === 'path'">
                                        <label class="mb-1.5 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Segmento da URL</label>
                                        <input v-model="configForm.domain_value" type="text" :class="inputClass" class="w-full" placeholder="Ex.: meucurso" maxlength="16" />
                                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Vazio = {{ produto.checkout_slug }}</p>
                                    </div>
                                    <div v-else-if="configForm.domain_type === 'custom'">
                                        <label class="mb-1.5 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Domínio ou subdomínio</label>
                                        <input v-model="configForm.domain_value" type="text" :class="inputClass" class="w-full" placeholder="membros.empresa.com ou area.empresa.com.br" />
                                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Ex.: membros.seudominio.com ou area.seudominio.com.br</p>
                                        <div v-if="dns_target_host || dns_target_ip" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-800 dark:bg-amber-950/40">
                                            <p class="mb-2 text-xs font-semibold text-amber-800 dark:text-amber-200">Configure o DNS do seu domínio</p>
                                            <p class="mb-2 text-xs text-amber-700 dark:text-amber-300">Aponte o subdomínio ou domínio para o mesmo servidor desta aplicação:</p>
                                            <ul class="space-y-1.5 text-xs text-amber-800 dark:text-amber-200">
                                                <li v-if="dns_target_ip" class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-medium">Registro A:</span>
                                                    <code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono dark:bg-amber-900/60">{{ dns_target_ip }}</code>
                                                    <span class="text-amber-700 dark:text-amber-300">(aponte o nome para este IP)</span>
                                                </li>
                                                <li v-if="dns_target_host && dns_target_host !== dns_target_ip" class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-medium">Ou CNAME:</span>
                                                    <code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono dark:bg-amber-900/60">{{ dns_target_host }}</code>
                                                    <span class="text-amber-700 dark:text-amber-300">(aponte o nome para este host)</span>
                                                </li>
                                                <li v-else-if="dns_target_host" class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-medium">CNAME:</span>
                                                    <code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono dark:bg-amber-900/60">{{ dns_target_host }}</code>
                                                </li>
                                            </ul>
                                            <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">Após propagar o DNS, salve e acesse o link abaixo para testar.</p>
                                        </div>
                                    </div>
                                    <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                                        <p class="mb-1 text-xs font-medium text-zinc-500 dark:text-zinc-400">Link completo</p>
                                        <p class="break-all text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ memberAreaFullLink }}</p>
                                        <a :href="memberAreaFullLink" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-sm text-sky-600 hover:underline dark:text-sky-400">
                                            <ExternalLink class="h-3.5 w-3.5" /> Abrir link
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800/50">
                                <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                    <Smartphone class="h-4 w-4 text-emerald-500" />
                                    Aparência do app
                                </h3>
                                <div class="space-y-4">
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">O ícone do PWA (favicon) é configurado na aba <strong>Aparência</strong>.</p>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Nome do app</label>
                                        <input v-model="configForm.member_area_config.pwa.name" type="text" :class="inputClass" class="w-full" placeholder="Ex: Meu Curso" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Nome curto</label>
                                        <input v-model="configForm.member_area_config.pwa.short_name" type="text" :class="inputClass" class="w-full" placeholder="Ex: Meu Curso" maxlength="32" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Cor do tema</label>
                                        <div class="flex items-center gap-3">
                                            <input v-model="configForm.member_area_config.pwa.theme_color" type="color" class="h-10 w-14 cursor-pointer rounded-lg border border-zinc-300 dark:border-zinc-600" />
                                            <input v-model="configForm.member_area_config.pwa.theme_color" type="text" :class="inputClass" class="flex-1 font-mono text-sm" placeholder="#0ea5e9" maxlength="20" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800/50">
                                <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                    <Bell class="h-4 w-4 text-violet-500" />
                                    Notificações push
                                </h3>
                                <div class="space-y-4">
                                    <Toggle v-model="configForm.member_area_config.pwa.push_enabled" label="Habilitar notificações push" />
                                    <div v-if="configForm.member_area_config.pwa.push_enabled" class="rounded-lg bg-zinc-50 p-3 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                        <p class="font-medium text-zinc-700 dark:text-zinc-300">Chaves VAPID</p>
                                        <p class="mt-1">As chaves são geradas e armazenadas automaticamente para este produto. Ative e salve para gerar.</p>
                                    </div>
                                    <div v-if="configForm.member_area_config.pwa.push_enabled" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-600">
                                        <p class="text-xs font-medium text-zinc-700 dark:text-zinc-300">Enviar notificação push</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Será enviada somente para os inscritos <strong>nesta área de membros</strong>.</p>
                                        <div v-if="pushSubscribersCount !== null" class="text-xs text-zinc-600 dark:text-zinc-400">
                                            {{ pushSubscribersCount }} {{ pushSubscribersCount === 1 ? 'inscrito' : 'inscritos' }} neste produto.
                                        </div>
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                            <div class="min-w-0 flex-1 space-y-2">
                                                <input
                                                    v-model="pushForm.title"
                                                    type="text"
                                                    :class="inputClass"
                                                    class="w-full"
                                                    placeholder="Título da notificação"
                                                    maxlength="100"
                                                />
                                                <input
                                                    v-model="pushForm.body"
                                                    type="text"
                                                    :class="inputClass"
                                                    class="w-full"
                                                    placeholder="Mensagem"
                                                    maxlength="200"
                                                />
                                            </div>
                                            <button
                                                type="button"
                                                :disabled="pushSending || !pushForm.title.trim() || !pushForm.body.trim()"
                                                class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-medium text-white hover:bg-sky-600 disabled:opacity-50"
                                                @click="sendPushNotification"
                                            >
                                                {{ pushSending ? 'Enviando…' : 'Enviar notificação' }}
                                            </button>
                                        </div>
                                        <p v-if="pushSendResult" class="text-xs" :class="pushSendResult.success ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                                            {{ pushSendResult.message }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <Button type="button" class="w-full" @click="saveConfig" :disabled="configForm.processing">Salvar alterações</Button>
                        </div>
                    </div>
                </template>
            </div>
        </aside>

        <!-- Preview (direita) - só nas abas com preview -->
        <div
            v-if="showPreview"
            class="flex min-h-0 flex-1 flex-col overflow-hidden bg-zinc-200 p-4 dark:bg-zinc-900"
        >
            <p class="mb-2 shrink-0 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Preview</p>
            <div class="min-h-0 flex-1 overflow-auto">
                <MemberBuilderPreview
                    :mode="previewMode"
                    :config="configForm.member_area_config"
                    :product-name="produto.name"
                />
            </div>
        </div>
    </div>
    </div>
    </Teleport>
</template>
