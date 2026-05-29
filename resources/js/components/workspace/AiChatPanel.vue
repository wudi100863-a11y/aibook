<template>
    <section class="ai-chat-panel flex min-h-0 flex-col bg-[var(--studio-sidebar)]" :class="compact ? 'ai-chat-compact' : ''">
        <div class="border-b border-[var(--studio-border)] bg-white/70 p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="section-title">AI 创作</p>
                    <h2 class="mt-2 truncate text-xl font-bold">{{ contextTitle }}</h2>
                    <p class="mt-1 truncate text-xs text-[var(--studio-muted)]">{{ contextHint }}</p>
                </div>
            </div>
        </div>

        <div ref="scroller" class="min-h-0 flex-1 overflow-auto p-4 md:p-5 scrollbar-thin">
            <div v-if="messages.length === 0" class="chat-starter-card mx-auto max-w-3xl rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-5 shadow-sm">
                <div class="chat-starter-intro mb-4 rounded-2xl bg-[var(--studio-accent-soft)] px-4 py-3 text-sm leading-6 text-[var(--studio-soft)]">
                    直接和 AI 聊小说。贾维斯会结合当前项目、章节、资料库和候选稿，边对话边推动工作台。
                </div>
                <div class="chat-starter-prompts grid gap-2">
                    <button
                        v-for="prompt in starterPrompts"
                        :key="prompt"
                        class="rounded-2xl border border-[var(--studio-border)] bg-[var(--studio-subtle)] px-4 py-3 text-left text-sm leading-6 text-[var(--studio-soft)] transition hover:border-[var(--studio-border-strong)] hover:bg-white"
                        @click="aiForm.instruction = prompt"
                    >
                        {{ prompt }}
                    </button>
                </div>
            </div>

            <div
                v-for="message in messages"
                :key="message.id || `${message.role}-${message.content}`"
                class="mx-auto mb-5 flex max-w-3xl"
                :class="message.role === 'user' ? 'justify-end' : 'justify-start'"
            >
                <article
                    class="message-bubble"
                    :class="[
                        message.role === 'user' ? 'message-user' : 'message-ai',
                        message.metadata?.status === 'failed' ? 'message-error' : '',
                    ]"
                >
                    <div class="mb-1 text-xs font-semibold opacity-70">{{ message.role === 'user' ? '无敌' : '贾维斯' }}</div>
                    <p v-if="message.role === 'user'" class="whitespace-pre-wrap">{{ message.content }}</p>
                    <div v-else class="ai-message-content">
                        <template v-for="(block, index) in formatAiMessage(message.content)" :key="`${message.id || index}-${index}`">
                            <h3 v-if="block.type === 'heading'" class="ai-message-heading">{{ block.text }}</h3>
                            <div v-else-if="block.type === 'divider'" class="ai-message-divider"></div>
                            <button
                                v-else-if="block.type === 'choice'"
                                type="button"
                                class="ai-choice-card"
                                @click="selectChoice(block)"
                            >
                                <span class="ai-choice-card-header">
                                    <span class="ai-choice-card-title">{{ block.title }}</span>
                                <span v-if="block.recommended" class="ai-choice-recommend">推荐</span>
                                </span>
                                <span v-if="block.direction" class="ai-choice-direction">{{ block.direction }}</span>
                                <span v-if="block.details" class="ai-choice-details">{{ block.details }}</span>
                                <span v-if="block.rationale" class="ai-choice-rationale">为什么划算：{{ block.rationale }}</span>
                                <span class="ai-choice-action">选择这个方案</span>
                            </button>
                            <p v-else-if="block.type === 'list'" class="ai-message-list-item">{{ block.text }}</p>
                            <p v-else class="ai-message-paragraph">{{ block.text }}</p>
                        </template>
                    </div>
                    <div v-if="knowledgeActions(message).length" class="mt-3 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-3 text-xs text-emerald-900">
                        <p class="mb-2 font-bold">资料更新建议</p>
                        <p v-for="action in knowledgeActions(message)" :key="`${action.type}-${action.id || action.label}`">
                            {{ action.label }}
                        </p>
                    </div>
                    <div v-if="visibleWorkspaceActions(message).length" class="mt-3 rounded-2xl border border-[var(--studio-border)] bg-[var(--studio-accent-soft)] p-3 text-xs text-[var(--studio-soft)]">
                        <p class="mb-2 font-bold">已更新工作台</p>
                        <p v-for="action in visibleWorkspaceActions(message)" :key="`${action.type}-${action.id}`">
                            {{ actionLabel(action.type) }} · {{ action.label }}
                        </p>
                    </div>
                    <div v-if="message.metadata?.candidates?.length" class="mt-3 grid gap-3">
                        <article
                            v-for="candidate in message.metadata.candidates"
                            :key="candidate.id"
                            class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-[var(--studio-soft)]"
                        >
                            <div class="mb-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-amber-700">正文候选稿</p>
                                    <h3 class="mt-1 truncate text-base font-bold text-slate-900">{{ candidate.title || '未命名候选稿' }}</h3>
                                    <p class="mt-1 text-xs text-[var(--studio-muted)]">
                                        {{ candidate.chapter_title || '未绑定章节' }} · {{ candidateWordCount(candidate) }} 字 · {{ candidateStatus(candidate.status) }}
                                    </p>
                                </div>
                            </div>
                            <section v-if="candidate.task_sheet" class="mb-3 rounded-2xl border border-amber-200 bg-white/80 p-3 text-xs leading-6 text-slate-700">
                                <p class="mb-2 font-bold text-slate-900">章节任务单</p>
                                <p v-for="item in taskSheetItems(candidate.task_sheet)" :key="item.label">
                                    <span class="font-semibold">{{ item.label }}：</span>{{ item.value }}
                                </p>
                            </section>
                            <p class="max-h-96 overflow-auto whitespace-pre-wrap rounded-2xl bg-white/80 p-4 text-sm leading-7 text-slate-700 scrollbar-thin">
                                {{ candidate.content || candidate.preview || '候选稿内容为空，请重新生成。' }}
                            </p>
                            <div v-if="candidate.status === 'pending'" class="mt-3 flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    data-testid="chat-candidate-append"
                                    class="primary-button"
                                    @click="emit('accept-candidate', { id: candidate.id, mode: 'append' })"
                                >
                                    追加到正文
                                </button>
                                <button
                                    type="button"
                                    class="secondary-button"
                                    @click="emit('accept-candidate', { id: candidate.id, mode: 'replace' })"
                                >
                                    替换正文
                                </button>
                                <button
                                    type="button"
                                    data-testid="chat-candidate-discard"
                                    class="danger-button"
                                    @click="emit('discard-candidate', candidate.id)"
                                >
                                    丢弃
                                </button>
                            </div>
                            <p v-else class="mt-3 text-xs font-semibold text-[var(--studio-muted)]">
                                这份候选稿已{{ candidateStatus(candidate.status) }}。
                            </p>
                        </article>
                    </div>
                </article>
            </div>

            <div v-if="loading" class="mx-auto mb-5 flex max-w-3xl justify-start">
                <article class="message-bubble message-ai">
                    <div class="mb-1 text-xs font-semibold opacity-70">贾维斯</div>
                    <p class="flex items-center gap-2">
                        <span class="inline-block size-2 animate-pulse rounded-full bg-[var(--studio-accent)]"></span>
                        正在整理资料、请求模型并写入候选结果...
                    </p>
                </article>
            </div>
        </div>

        <form class="chat-composer-shell border-t border-[var(--studio-border)] bg-white/80" @submit.prevent="emit('run-ai')">
            <div class="mx-auto max-w-3xl">
                <div class="chat-composer flex items-end gap-2 border border-[var(--studio-border)] bg-white shadow-sm">
                    <textarea
                        v-model="aiForm.instruction"
                        class="chat-input flex-1 resize-none bg-transparent text-sm text-[var(--studio-soft)] outline-none placeholder:text-[var(--studio-muted)]"
                        :placeholder="placeholder"
                        @keydown.enter.exact="handleEnter"
                    ></textarea>
                    <select
                        v-model.number="aiForm.model_config_id"
                        class="model-mode-select hidden shrink-0 rounded-xl border border-[var(--studio-border)] bg-[var(--studio-subtle)] px-2 py-2 text-xs font-bold text-[var(--studio-soft)] outline-none sm:block"
                        :disabled="selectableModels.length === 0"
                        title="选择本次使用的 AI 模型"
                    >
                        <option v-if="selectableModels.length === 0" :value="null">暂无可用模型</option>
                        <option v-for="model in selectableModels" :key="model.id" :value="model.id">{{ model.name }}</option>
                    </select>
                    <button type="button" class="chat-send-button grid shrink-0 place-items-center bg-[var(--studio-accent)] text-white shadow-lg shadow-blue-500/20 disabled:cursor-not-allowed disabled:opacity-50" :disabled="loading || !canSend" title="发送" @click="emit('run-ai')">
                        <Send class="size-4" />
                    </button>
                </div>
                <div class="mt-2 flex items-center justify-end sm:hidden">
                    <select
                        v-model.number="aiForm.model_config_id"
                        class="model-mode-select rounded-xl border border-[var(--studio-border)] bg-white px-2 py-2 text-xs font-bold text-[var(--studio-soft)] outline-none"
                        :disabled="selectableModels.length === 0"
                        title="选择本次使用的 AI 模型"
                    >
                        <option v-if="selectableModels.length === 0" :value="null">暂无可用模型</option>
                        <option v-for="model in selectableModels" :key="model.id" :value="model.id">{{ model.name }}</option>
                    </select>
                </div>
                <p
                    v-if="message"
                    class="mt-2 rounded-2xl border px-3 py-2 text-xs"
                    :class="message.includes('失败') || message.includes('没有成功') ? 'border-red-200 bg-red-50 text-red-700' : 'border-[var(--studio-border)] bg-white text-[var(--studio-muted)]'"
                >
                    {{ message }}
                </p>
                <div v-if="skillSuggestions.length" class="mt-2 rounded-2xl border border-[var(--studio-border)] bg-white p-2 shadow-sm">
                    <button
                        v-for="skill in skillSuggestions"
                        :key="skill.id"
                        type="button"
                        class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 text-left text-sm hover:bg-[var(--studio-subtle)]"
                        @click="insertSkill(skill)"
                    >
                        <span class="min-w-0">
                            <strong class="block truncate">{{ skill.name }}</strong>
                            <span class="block truncate text-xs text-[var(--studio-muted)]">{{ skill.summary }}</span>
                        </span>
                        <span class="status-pill">{{ skill.owned ? '可用' : '未购买' }}</span>
                    </button>
                </div>
            </div>
        </form>
    </section>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { formatAiMessage } from '../../utils/aiMessageFormatter';
import { actionLabel } from '../../utils/workspace';

const props = defineProps({
    messages: { type: Array, default: () => [] },
    aiForm: { type: Object, required: true },
    loading: { type: Boolean, default: false },
    message: { type: String, default: '' },
    contextParts: { type: Array, default: () => [] },
    availableSkills: { type: Array, default: () => [] },
    selectableModels: { type: Array, default: () => [] },
    selectedChapter: { type: Object, default: null },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(['run-ai', 'accept-candidate', 'discard-candidate']);

const scroller = ref(null);
const starterPrompts = [
    '我们先从我的想法开始，边聊边把人物、世界观和第一卷大纲整理到工作台。',
    '你先作为网文编辑，判断这个故事适合走什么卖点，并把关键设定补到资料库。',
    '我们正常聊故事推进，你根据对话需要帮我拆章节、补资料或生成候选稿。',
];

const contextTitle = computed(() => props.contextParts.slice(0, 3).join(' / ') || '等待选择项目');
const contextHint = computed(() => props.contextParts.slice(1).join(' · ') || 'AI 默认按项目整体聊天，不强制绑定某一章');
const canSend = computed(() => props.aiForm.instruction.trim().length > 0 && props.selectableModels.length > 0);
const skillQuery = computed(() => {
    const match = props.aiForm.instruction.match(/@([^\s@]*)$/u);
    return match ? match[1] : null;
});
const skillSuggestions = computed(() => {
    if (skillQuery.value === null) return [];

    return props.availableSkills
        .filter((skill) => skill.name.includes(skillQuery.value) || skill.summary?.includes(skillQuery.value))
        .slice(0, 6);
});
const placeholder = computed(() => props.selectedChapter
    ? `输入你的想法，Enter 发送，Shift+Enter 换行`
    : '输入你的想法，Enter 发送，Shift+Enter 换行');

watch(() => props.messages.length, scrollToBottom);
watch(() => props.loading, scrollToBottom);

async function scrollToBottom() {
    await nextTick();
    if (scroller.value) {
        scroller.value.scrollTop = scroller.value.scrollHeight;
    }
}

function handleEnter(event) {
    if (event.isComposing) return;

    event.preventDefault();
    emit('run-ai');
}

function insertSkill(skill) {
    props.aiForm.instruction = props.aiForm.instruction.replace(/@([^\s@]*)$/u, `@${skill.name} `);
}

function selectChoice(block) {
    props.aiForm.instruction = `我确认采用${block.title}。请直接生成候选稿，不要再次给方案，也不要直接写入正式正文。`;
}

function candidateStatus(status) {
    return {
        pending: '待确认',
        accepted: '已采纳',
        discarded: '已丢弃',
    }[status] || status || '待确认';
}

function candidateWordCount(candidate) {
    return Number(candidate.word_count || String(candidate.content || candidate.preview || '').trim().length);
}

function taskSheetItems(taskSheet) {
    const labels = {
        goal: '本章目标',
        characters: '出场人物',
        must_happen: '必发生剧情',
        forbidden: '禁用设定',
        pace: '节奏',
        foreshadow: '伏笔',
        ending_state: '结尾状态',
    };

    return Object.entries(labels)
        .map(([key, label]) => ({ label, value: formatTaskSheetValue(taskSheet[key]) }))
        .filter((item) => item.value);
}

function formatTaskSheetValue(value) {
    if (Array.isArray(value)) return value.filter(Boolean).join('；');
    return String(value || '').trim();
}

function knowledgeActions(message) {
    return (message.metadata?.workspace_actions || []).filter((action) => action.type === 'knowledge_update_suggestion');
}

function visibleWorkspaceActions(message) {
    return (message.metadata?.workspace_actions || []).filter((action) => action.type !== 'knowledge_update_suggestion');
}
</script>
