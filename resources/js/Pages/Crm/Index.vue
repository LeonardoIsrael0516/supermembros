<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import LayoutInfoprodutor from '@/Layouts/LayoutInfoprodutor.vue';
import {
    LayoutGrid, Plus, GripVertical, MoreHorizontal, Pencil, Trash2,
    User, Tag, ChevronRight, X, Check,
} from 'lucide-vue-next';

defineOptions({ layout: LayoutInfoprodutor });

const props = defineProps({
    boards: { type: Array, default: () => [] },
    active_board: { type: Object, default: null },
    stages: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
});

const page = usePage();
const activeBoard = ref(props.active_board);
const stages = ref(props.stages ?? []);
const tags = ref(props.tags ?? []);

/* ── Board management ── */
const showNewBoard = ref(false);
const newBoardName = ref('');
const editingBoardId = ref(null);
const editBoardName = ref('');

function createBoard() {
    if (!newBoardName.value.trim()) return;
    router.post('/crm/boards', { name: newBoardName.value.trim() }, {
        preserveScroll: true,
        onSuccess: () => { newBoardName.value = ''; showNewBoard.value = false; },
    });
}

function startEditBoard(board) {
    editingBoardId.value = board.id;
    editBoardName.value = board.name;
}

function saveBoard(board) {
    router.put(`/crm/boards/${board.id}`, { name: editBoardName.value.trim() }, {
        preserveScroll: true,
        onSuccess: () => { editingBoardId.value = null; },
    });
}

function deleteBoard(board) {
    if (!confirm(`Excluir quadro "${board.name}" e todos os cards?`)) return;
    router.delete(`/crm/boards/${board.id}`, { preserveScroll: true });
}

function selectBoard(board) {
    router.get('/crm', { board: board.id }, { preserveState: false });
}

/* ── Stage management ── */
const showNewStage = ref(false);
const newStageName = ref('');

function createStage() {
    if (!activeBoard.value || !newStageName.value.trim()) return;
    router.post(`/crm/boards/${activeBoard.value.id}/stages`, { name: newStageName.value.trim() }, {
        preserveScroll: true,
        onSuccess: () => { newStageName.value = ''; showNewStage.value = false; },
    });
}

function deleteStage(stage) {
    if (!confirm(`Excluir etapa "${stage.name}" e todos os cards?`)) return;
    router.delete(`/crm/stages/${stage.id}`, { preserveScroll: true });
}

/* ── Card management ── */
const showNewCard = ref(null); // stage_id
const newCardTitle = ref('');

function createCard(stageId) {
    if (!activeBoard.value || !newCardTitle.value.trim()) return;
    router.post(`/crm/boards/${activeBoard.value.id}/cards`, {
        stage_id: stageId,
        title: newCardTitle.value.trim(),
    }, {
        preserveScroll: true,
        onSuccess: () => { newCardTitle.value = ''; showNewCard.value = null; },
    });
}

function deleteCard(card) {
    if (!confirm(`Excluir card "${card.title}"?`)) return;
    router.delete(`/crm/cards/${card.id}`, { preserveScroll: true });
}

function moveCard(card, newStageId) {
    router.put(`/crm/cards/${card.id}/move`, {
        stage_id: newStageId,
        position: 0,
    }, { preserveScroll: true });
}

/* ── Drag & Drop ── */
const dragCard = ref(null);

function onDragStart(e, card) {
    dragCard.value = card;
    e.dataTransfer.effectAllowed = 'move';
}

function onDragOver(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
}

function onDrop(e, stageId) {
    e.preventDefault();
    if (dragCard.value && dragCard.value.crm_stage_id !== stageId) {
        moveCard(dragCard.value, stageId);
    }
    dragCard.value = null;
}

/* ── Tag colors ── */
const tagColors = [
    '#6366f1', '#f43f5e', '#10b981', '#f59e0b', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6',
];

function tagColor(tagId) {
    const tag = tags.value.find(t => t.id === tagId);
    return tag?.color ?? '#6366f1';
}

/* ── Computed ── */
const boardList = computed(() => props.boards ?? []);
</script>

<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <LayoutGrid class="h-5 w-5 text-zinc-500 dark:text-zinc-400" />
                <h1 class="text-lg font-semibold text-zinc-900 dark:text-white">CRM</h1>
            </div>
        </div>

        <!-- Board Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            <button
                v-for="board in boardList"
                :key="board.id"
                type="button"
                class="rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                :class="activeBoard?.id === board.id
                    ? 'bg-[var(--color-primary)] text-white'
                    : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-200'"
                @click="selectBoard(board)"
            >
                {{ board.name }}
            </button>
            <button
                v-if="!showNewBoard"
                type="button"
                class="flex items-center gap-1 rounded-lg px-3 py-2 text-sm text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                @click="showNewBoard = true"
            >
                <Plus class="h-4 w-4" />
                Novo quadro
            </button>
            <div v-if="showNewBoard" class="flex items-center gap-2">
                <input
                    v-model="newBoardName"
                    type="text"
                    placeholder="Nome do quadro"
                    class="h-9 rounded-lg border border-zinc-300 bg-white px-3 text-sm outline-none focus:border-[var(--color-primary)] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                    @keydown.enter="createBoard"
                    @keydown.escape="showNewBoard = false"
                />
                <button type="button" class="text-emerald-500 hover:text-emerald-400" @click="createBoard">
                    <Check class="h-5 w-5" />
                </button>
                <button type="button" class="text-zinc-400 hover:text-zinc-600" @click="showNewBoard = false">
                    <X class="h-5 w-5" />
                </button>
            </div>
        </div>

        <!-- Active Board Actions -->
        <div v-if="activeBoard" class="flex items-center gap-3">
            <template v-if="editingBoardId === activeBoard.id">
                <input
                    v-model="editBoardName"
                    type="text"
                    class="h-8 rounded-lg border border-zinc-300 bg-white px-3 text-sm outline-none focus:border-[var(--color-primary)] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                    @keydown.enter="saveBoard(activeBoard)"
                    @keydown.escape="editingBoardId = null"
                />
                <button type="button" class="text-emerald-500" @click="saveBoard(activeBoard)">
                    <Check class="h-4 w-4" />
                </button>
                <button type="button" class="text-zinc-400" @click="editingBoardId = null">
                    <X class="h-4 w-4" />
                </button>
            </template>
            <template v-else>
                <button
                    type="button"
                    class="flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-zinc-500 transition hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-700"
                    @click="startEditBoard(activeBoard)"
                >
                    <Pencil class="h-3 w-3" /> Renomear
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-red-500 transition hover:bg-red-50 dark:hover:bg-red-900/20"
                    @click="deleteBoard(activeBoard)"
                >
                    <Trash2 class="h-3 w-3" /> Excluir
                </button>
            </template>
        </div>

        <!-- Kanban Board -->
        <div v-if="activeBoard" class="flex gap-4 overflow-x-auto pb-4">
            <!-- Stages -->
            <div
                v-for="stage in stages"
                :key="stage.id"
                class="flex w-72 min-w-[288px] shrink-0 flex-col rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/50"
                @dragover="onDragOver"
                @drop="onDrop($event, stage.id)"
            >
                <!-- Stage Header -->
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    <div class="flex items-center gap-2">
                        <div class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: stage.color || '#6366f1' }"></div>
                        <span class="text-sm font-semibold text-zinc-900 dark:text-white">{{ stage.name }}</span>
                        <span class="rounded-full bg-zinc-200 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                            {{ (stage.cards || []).length }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="rounded p-1 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-600 dark:hover:bg-zinc-600 dark:hover:text-zinc-200"
                            @click="showNewCard = stage.id"
                        >
                            <Plus class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 text-zinc-400 transition hover:bg-red-100 hover:text-red-600 dark:hover:bg-red-900/20"
                            @click="deleteStage(stage)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- Cards -->
                <div class="flex-1 space-y-2 overflow-y-auto p-3" style="max-height: 500px">
                    <!-- New Card Input -->
                    <div v-if="showNewCard === stage.id" class="rounded-lg border border-[var(--color-primary)] bg-white p-3 shadow-sm dark:bg-zinc-800">
                        <input
                            v-model="newCardTitle"
                            type="text"
                            placeholder="Título do card"
                            class="w-full rounded border border-zinc-300 bg-transparent px-2 py-1.5 text-sm outline-none focus:border-[var(--color-primary)] dark:border-zinc-600 dark:text-white"
                            @keydown.enter="createCard(stage.id)"
                            @keydown.escape="showNewCard = null"
                        />
                        <div class="mt-2 flex gap-2">
                            <button
                                type="button"
                                class="rounded-lg bg-[var(--color-primary)] px-3 py-1 text-xs font-medium text-white transition hover:opacity-90"
                                @click="createCard(stage.id)"
                            >
                                Criar
                            </button>
                            <button
                                type="button"
                                class="rounded-lg px-3 py-1 text-xs text-zinc-500 transition hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-700"
                                @click="showNewCard = null"
                            >
                                Cancelar
                            </button>
                        </div>
                    </div>

                    <!-- Cards List -->
                    <div
                        v-for="card in (stage.cards || [])"
                        :key="card.id"
                        draggable="true"
                        class="group cursor-grab rounded-lg border border-zinc-200 bg-white p-3 shadow-sm transition hover:shadow-md dark:border-zinc-600 dark:bg-zinc-700/50 active:cursor-grabbing"
                        @dragstart="onDragStart($event, card)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ card.title }}</p>
                                <div v-if="card.user_name" class="mt-1.5 flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    <User class="h-3 w-3" />
                                    <span>{{ card.user_name }}</span>
                                </div>
                                <!-- Tags -->
                                <div v-if="card.tags && card.tags.length" class="mt-2 flex flex-wrap gap-1">
                                    <span
                                        v-for="tag in card.tags"
                                        :key="tag.id"
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium text-white"
                                        :style="{ backgroundColor: tag.color || '#6366f1' }"
                                    >
                                        <Tag class="h-2.5 w-2.5" />
                                        {{ tag.name }}
                                    </span>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="shrink-0 rounded p-1 text-zinc-400 opacity-0 transition group-hover:opacity-100 hover:bg-red-100 hover:text-red-500 dark:hover:bg-red-900/20"
                                @click.stop="deleteCard(card)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Empty state -->
                    <p
                        v-if="!(stage.cards || []).length && showNewCard !== stage.id"
                        class="py-8 text-center text-xs text-zinc-400 dark:text-zinc-500"
                    >
                        Nenhum card nesta etapa
                    </p>
                </div>
            </div>

            <!-- Add Stage -->
            <div class="flex w-72 min-w-[288px] shrink-0 flex-col items-center justify-center rounded-xl border-2 border-dashed border-zinc-300 bg-transparent p-4 transition hover:border-zinc-400 dark:border-zinc-600 dark:hover:border-zinc-500">
                <template v-if="!showNewStage">
                    <button
                        type="button"
                        class="flex items-center gap-2 text-sm text-zinc-500 transition hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200"
                        @click="showNewStage = true"
                    >
                        <Plus class="h-5 w-5" />
                        Adicionar etapa
                    </button>
                </template>
                <template v-else>
                    <input
                        v-model="newStageName"
                        type="text"
                        placeholder="Nome da etapa"
                        class="mb-2 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm outline-none focus:border-[var(--color-primary)] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                        @keydown.enter="createStage"
                        @keydown.escape="showNewStage = false"
                    />
                    <div class="flex gap-2">
                        <button type="button" class="text-emerald-500 hover:text-emerald-400" @click="createStage">
                            <Check class="h-5 w-5" />
                        </button>
                        <button type="button" class="text-zinc-400 hover:text-zinc-600" @click="showNewStage = false">
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- No Board Selected -->
        <div v-if="!activeBoard" class="flex flex-col items-center justify-center rounded-xl border border-zinc-200 bg-zinc-50 py-16 dark:border-zinc-700 dark:bg-zinc-800/50">
            <LayoutGrid class="mb-3 h-12 w-12 text-zinc-300 dark:text-zinc-600" />
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Crie um quadro para começar a usar o CRM</p>
            <button
                type="button"
                class="mt-4 flex items-center gap-2 rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-medium text-white transition hover:opacity-90"
                @click="showNewBoard = true"
            >
                <Plus class="h-4 w-4" />
                Criar primeiro quadro
            </button>
        </div>
    </div>
</template>
