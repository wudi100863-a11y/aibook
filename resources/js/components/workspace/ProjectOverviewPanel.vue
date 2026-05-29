<template>
    <section class="project-overview-panel h-full overflow-auto bg-[var(--studio-sidebar)] p-5 scrollbar-thin">
        <div v-if="!projectData" class="grid min-h-full place-items-center text-center">
            <div class="max-w-72">
                <div class="mx-auto mb-4 grid size-14 place-items-center rounded-3xl bg-[var(--studio-accent-soft)] text-[var(--studio-accent)]">
                    <LayoutDashboard class="size-6" />
                </div>
                <h2 class="text-lg font-bold">尚未选择项目</h2>
                <p class="mt-2 empty-note">创建或选择项目后，这里会显示全书档案、进度和导出入口。</p>
            </div>
        </div>

        <template v-else>
            <header class="project-overview-hero studio-card rounded-[1.125rem] p-4">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="section-title">项目总览</p>
                        <h2 class="mt-2 truncate text-2xl font-bold">{{ project.title || '未命名项目' }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[var(--studio-muted)]">
                            管理全书级档案，快速确认目标字数、章节推进和可导出的正文。
                        </p>
                    </div>
                    <div class="project-overview-progress shrink-0">
                        <span>{{ progress }}%</span>
                    </div>
                </div>

                <div class="mt-4 h-2 overflow-hidden rounded-full bg-[var(--studio-subtle)]">
                    <div class="h-full rounded-full bg-[var(--studio-accent)]" :style="{ width: `${progress}%` }"></div>
                </div>
                <p class="mt-2 text-xs font-semibold text-[var(--studio-muted)]">
                    {{ formatNumber(project.current_words) }} / {{ formatNumber(project.target_words) }} 字
                </p>
            </header>

            <div class="project-overview-stats mt-4 grid gap-2">
                <article v-for="metric in metrics" :key="metric.label" class="project-overview-stat studio-card rounded-[1rem] p-3">
                    <span class="text-xs font-bold text-[var(--studio-muted)]">{{ metric.label }}</span>
                    <strong class="mt-1 block text-2xl">{{ metric.value }}</strong>
                </article>
            </div>

            <form data-testid="project-overview-form" class="project-overview-form mt-4 grid gap-4" @submit.prevent="$emit('save-project')">
                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_9rem]">
                    <label class="field-label">
                        项目名称
                        <input
                            v-model="projectForm.title"
                            data-testid="project-overview-title"
                            class="field-control"
                            maxlength="120"
                            placeholder="例如：星河长夜"
                        >
                    </label>
                    <label class="field-label">
                        目标字数
                        <input
                            v-model.number="projectForm.target_words"
                            data-testid="project-overview-target-words"
                            type="number"
                            min="1000"
                            max="10000000"
                            class="field-control"
                        >
                    </label>
                </div>

                <label class="field-label">
                    创意卖点
                    <textarea
                        v-model="projectForm.premise"
                        data-testid="project-overview-premise"
                        class="field-control min-h-32"
                        placeholder="写清楚故事核心设定、主冲突和读者卖点"
                    ></textarea>
                </label>

                <label class="field-label">
                    风格手册
                    <textarea
                        v-model="projectForm.style_guide"
                        data-testid="project-overview-style-guide"
                        class="field-control min-h-32"
                        placeholder="写作语气、节奏偏好、禁忌和长期一致性要求"
                    ></textarea>
                </label>

                <div class="grid gap-2 sm:grid-cols-[1fr_auto_auto]">
                    <button class="primary-button" type="submit">保存项目</button>
                    <a class="secondary-button" :href="exportUrl('txt')">
                        <FileDown class="size-4" />
                        TXT
                    </a>
                    <a class="secondary-button" :href="exportUrl('md')">
                        <FileDown class="size-4" />
                        Markdown
                    </a>
                </div>
            </form>
        </template>
    </section>
</template>

<script setup>
import { computed } from 'vue';
import { formatNumber, progressPercent } from '../../utils/workspace';

const props = defineProps({
    projectData: { type: Object, default: null },
    projectForm: { type: Object, required: true },
});

defineEmits(['save-project']);

const project = computed(() => props.projectData?.project || {});
const pendingCandidateCount = computed(() => {
    return (props.projectData?.draft_candidates || []).filter((candidate) => candidate.status === 'pending').length;
});
const progress = computed(() => progressPercent(project.value));
const metrics = computed(() => [
    { label: '章节', value: formatNumber(props.projectData?.chapters?.length || 0) },
    { label: '资料', value: formatNumber(props.projectData?.world_items?.length || 0) },
    { label: '待处理候选', value: formatNumber(pendingCandidateCount.value) },
]);

function exportUrl(format) {
    return `/api/projects/${project.value.id}/export/${format}`;
}
</script>
