<template>
    <section
        class="ten-chapter-guide-panel flex min-h-0 flex-col bg-white"
        :class="{ 'ten-chapter-guide-panel-compact': compact }"
    >
        <header class="border-b border-[var(--studio-border)] bg-white/80 p-4">
            <p class="section-title">十章向导</p>
            <div class="mt-2 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold">{{ targetTitle }}</h2>
                    <p class="mt-1 text-xs text-[var(--studio-muted)]">
                        {{ currentChapterTitle }} · 第 {{ currentIndex }} / {{ totalChapters }} 章
                    </p>
                </div>
                <span class="context-pill shrink-0 bg-[var(--studio-accent-soft)]">{{ progress }}%</span>
            </div>

            <div class="mt-3 h-2 overflow-hidden rounded-full bg-[var(--studio-subtle)]">
                <div class="h-full rounded-full bg-[var(--studio-accent)] transition-all" :style="{ width: `${progress}%` }"></div>
            </div>

            <p v-if="stageReminder" class="mt-3 text-sm leading-6 text-[var(--studio-soft)]">{{ stageReminder }}</p>

            <div class="mt-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs text-[var(--studio-muted)]">下一步</p>
                    <p class="truncate text-sm font-bold">{{ nextActionLabel }}</p>
                </div>
                <button
                    data-testid="ten-guide-next-action"
                    class="primary-button shrink-0"
                    :disabled="loading || !nextAction?.action"
                    @click="runNextAction"
                >
                    执行下一步
                </button>
            </div>
        </header>

        <div v-if="loading && !guide" class="grid flex-1 place-items-center p-6 text-center">
            <p class="empty-note">正在加载十章开书向导...</p>
        </div>

        <div v-else-if="!guide" class="grid flex-1 place-items-center p-6 text-center">
            <div>
                <h3 class="font-bold">暂无十章开书向导</h3>
                <p class="mt-2 empty-note">创建或刷新项目后会在这里展示前十章推进状态。</p>
            </div>
        </div>

        <div v-else class="min-h-0 flex-1 overflow-auto p-4 scrollbar-thin">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="section-title">前十章</h3>
                <span class="text-xs text-[var(--studio-muted)]">{{ chapters.length }} 章</span>
            </div>

            <button
                v-for="(chapter, index) in chapters"
                :key="chapter.id ?? index"
                class="mb-3 w-full rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-4 text-left shadow-sm transition hover:border-[var(--studio-accent)] disabled:cursor-wait disabled:opacity-70"
                :data-testid="chapter.id ? `ten-guide-chapter-${chapter.id}` : undefined"
                :disabled="loading"
                type="button"
                @click="$emit('select-chapter', chapter.id)"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="context-pill bg-[var(--studio-subtle)]">#{{ chapter.index || index + 1 }}</span>
                            <strong class="truncate text-sm">{{ chapter.title || `第 ${index + 1} 章` }}</strong>
                        </div>
                        <p class="mt-2 text-xs text-[var(--studio-muted)]">
                            {{ statusLabel(chapter.status) }} · 候选稿 {{ candidateCount(chapter) }} 篇
                        </p>
                    </div>
                    <span class="context-pill shrink-0 bg-[var(--studio-accent-soft)]">{{ chapterProgress(chapter) }}%</span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[var(--studio-subtle)]">
                    <div class="h-full rounded-full bg-[var(--studio-accent)]" :style="{ width: `${chapterProgress(chapter)}%` }"></div>
                </div>
            </button>

            <div v-if="chapters.length === 0" class="rounded-[1.125rem] border border-dashed border-[var(--studio-border)] bg-white p-5 text-center">
                <h3 class="font-bold">暂无章节</h3>
                <p class="mt-2 empty-note">向导会在生成前十章结构后展示章节清单。</p>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    guide: { type: Object, default: null },
    loading: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(['run-action', 'select-chapter']);

const chapters = computed(() => props.guide?.chapters?.slice(0, 10) || []);
const nextAction = computed(() => props.guide?.next_action || null);
const progress = computed(() => clampPercent(props.guide?.progress?.percent ?? props.guide?.progress));
const targetTitle = computed(() => props.guide?.goal?.title || props.guide?.target_title || '十章开书向导');
const currentIndex = computed(() => props.guide?.current_index || props.guide?.current_chapter?.index || 0);
const totalChapters = computed(() => props.guide?.goal?.target_chapters || props.guide?.total_chapters || Math.max(chapters.value.length, 10));
const currentChapterTitle = computed(() => props.guide?.current_chapter?.title || '未选择章节');
const stageReminder = computed(() => props.guide?.stage_reminder?.message || props.guide?.stage_reminder || '');
const nextActionLabel = computed(() => nextAction.value?.label || nextAction.value?.title || nextAction.value?.action || '暂无可执行动作');

function runNextAction() {
    if (!nextAction.value?.action) return;

    emit('run-action', nextAction.value.action, { chapterId: props.guide?.current_chapter?.id || null });
}

function candidateCount(chapter) {
    return Number(chapter.pending_candidates_count ?? chapter.candidates_count ?? chapter.candidate_count ?? chapter.candidates?.length ?? 0);
}

function chapterProgress(chapter) {
    return clampPercent(chapter.workflow_progress ?? chapter.progress);
}

function clampPercent(value) {
    const numeric = Number(value || 0);
    if (!Number.isFinite(numeric)) return 0;

    return Math.min(100, Math.max(0, Math.round(numeric)));
}

function statusLabel(status) {
    return {
        pending: '待开始',
        drafting: '生成中',
        suggested: '待确认',
        confirmed: '已确认',
        completed: '已完成',
        candidate_ready: '候选待采纳',
        needs_work: '待推进',
        blocked: '卡住',
    }[status] || status || '待开始';
}
</script>
