<template>
    <section class="flex min-h-0 flex-col bg-white">
        <div class="border-b border-[var(--studio-border)] bg-white/80 p-4">
            <p class="section-title">候选稿</p>
            <h2 class="mt-2 text-xl font-bold">候选稿确认</h2>
            <p class="mt-1 text-xs text-[var(--studio-muted)]">AI 产物必须确认后才进入正文</p>
        </div>

        <div class="min-h-0 flex-1 overflow-auto p-4 scrollbar-thin">
            <section class="mb-5 rounded-2xl border border-[var(--studio-border)] bg-[var(--studio-accent-soft)] p-4">
                <h3 class="section-title mb-3">AI 本次参考</h3>
                <div class="flex flex-wrap gap-2">
                    <span v-for="part in contextParts" :key="part" class="context-pill bg-white/80">{{ part }}</span>
                    <span v-if="contextParts.length === 0" class="text-sm text-[var(--studio-muted)]">选择项目后显示上下文范围。</span>
                </div>
            </section>

            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="section-title">待采纳</h3>
                    <span class="text-xs text-[var(--studio-muted)]">{{ candidates.length }} 条</span>
                </div>

                <article v-for="candidate in candidates" :key="candidate.id" class="mb-3 rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <strong class="block truncate text-sm">{{ candidate.title }}</strong>
                            <span class="text-xs text-[var(--studio-muted)]">
                                {{ candidateChapterTitle(candidate) }} · {{ candidateStatus(candidate.status) }} · {{ candidateReason(candidate) }} · {{ formatNumber(candidateWordCount(candidate)) }} 字
                            </span>
                        </div>
                    </div>
                    <p class="max-h-52 overflow-auto whitespace-pre-wrap rounded-2xl bg-[var(--studio-subtle)] p-4 text-sm leading-7 text-[var(--studio-soft)] scrollbar-thin">{{ candidate.content }}</p>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        <button class="primary-button" @click="$emit('accept-candidate', { id: candidate.id, mode: 'append' })">
                            <Check class="size-4" />
                            追加
                        </button>
                        <button class="secondary-button" @click="openConfirm(candidate, 'replace')">
                            替换
                        </button>
                        <button class="danger-button" @click="openConfirm(candidate, 'discard')">
                            丢弃
                        </button>
                    </div>
                </article>

                <div v-if="candidates.length === 0" class="rounded-[1.125rem] border border-dashed border-[var(--studio-border)] bg-white p-5 text-center">
                    <div class="mx-auto mb-4 grid size-12 place-items-center rounded-2xl bg-[var(--studio-subtle)] text-[var(--studio-muted)]">
                        <Check class="size-5" />
                    </div>
                    <h3 class="font-bold">暂无候选稿</h3>
                    <p class="mt-2 empty-note">
                        和贾维斯对话生成内容后，会先进入这里等待确认。
                    </p>
                </div>
            </section>
        </div>

        <div v-if="confirmState" class="confirm-backdrop fixed inset-0 z-50 grid place-items-center p-4">
            <section class="confirm-panel w-full max-w-lg rounded-[1.5rem] p-6">
                <h3 class="text-xl font-bold">{{ confirmState.mode === 'replace' ? '确认替换正文？' : '确认丢弃候选稿？' }}</h3>
                <p class="mt-3 text-sm leading-6 text-[var(--studio-muted)]">
                    {{ confirmDescription }}
                </p>
                <div class="mt-5 rounded-2xl border border-[#ffd6d6] bg-[var(--studio-danger-soft)] p-4 text-sm leading-6 text-[#a43f3f]">
                    影响范围：{{ confirmState.candidate.title }}。此操作会改变候选稿处理状态。
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button class="secondary-button" @click="confirmState = null">取消</button>
                    <button class="danger-button" @click="confirmAction">
                        {{ confirmState.mode === 'replace' ? '确认替换' : '确认丢弃' }}
                    </button>
                </div>
            </section>
        </div>
    </section>
</template>

<script setup>
import { computed, ref } from 'vue';
import { formatNumber } from '../../utils/workspace';

defineProps({
    candidates: { type: Array, default: () => [] },
    contextParts: { type: Array, default: () => [] },
});

const emit = defineEmits(['accept-candidate', 'discard-candidate']);
const confirmState = ref(null);

const confirmDescription = computed(() => {
    if (!confirmState.value) return '';
    if (confirmState.value.mode === 'replace') {
        return '候选稿会覆盖当前章节正文。建议只在你明确要用 AI 候选稿替代当前正文时执行。';
    }
    return '候选稿会从待采纳列表移除。正文、摘要和资料库不会被修改。';
});

function candidateStatus(status) {
    return {
        pending: '待确认',
        accepted: '已采纳',
        discarded: '已丢弃',
    }[status] || status || '候选稿';
}

function candidateChapterTitle(candidate) {
    return candidate.chapter?.title || candidate.chapter_title || '未绑定章节';
}

function candidateReason(candidate) {
    return {
        draft: '正文候选',
        plan: '规划建议',
        polish: '润色稿',
        summarize: '摘要补充',
        check: '一致性检查',
        chat: '对话生成',
    }[candidate.task_type] || candidate.task_type || 'AI 生成';
}

function candidateWordCount(candidate) {
    return String(candidate.content || '').trim().length;
}

function openConfirm(candidate, mode) {
    confirmState.value = { candidate, mode };
}

function confirmAction() {
    if (!confirmState.value) return;

    const { candidate, mode } = confirmState.value;
    if (mode === 'replace') {
        emit('accept-candidate', { id: candidate.id, mode: 'replace' });
    } else {
        emit('discard-candidate', candidate.id);
    }
    confirmState.value = null;
}
</script>
