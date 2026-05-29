<template>
    <section class="workflow-board-panel flex h-full min-h-0 flex-col bg-[var(--studio-sidebar)]">
        <header class="border-b border-[var(--studio-border)] bg-white/80 p-4">
            <p class="section-title">Chapter Workflow</p>
            <div class="mt-2 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold">{{ chapter?.title || '未选择章节' }}</h2>
                    <p class="mt-1 text-xs text-[var(--studio-muted)]">{{ completed }}/{{ total }} 步完成 · {{ progress }}%</p>
                </div>
                <div class="workflow-ring">{{ progress }}%</div>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-[var(--studio-subtle)]">
                <div class="h-full rounded-full bg-[var(--studio-accent)] transition-all" :style="{ width: `${progress}%` }"></div>
            </div>
        </header>

        <div v-if="!chapter" class="grid flex-1 place-items-center p-6 text-center">
            <div>
                <p class="font-bold">先选择一章</p>
                <p class="mt-2 empty-note">流程看板会跟随当前章节，记录十步创作闭环。</p>
            </div>
        </div>

        <div v-else class="min-h-0 flex-1 overflow-auto p-4 scrollbar-thin">
            <article
                v-for="step in steps"
                :key="step.step_key"
                class="workflow-step-card"
                :class="`workflow-step-${step.status}`"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="workflow-step-index">{{ step.metadata?.position || indexOf(step) }}</span>
                            <h3 class="truncate font-bold">{{ step.title }}</h3>
                        </div>
                        <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-[var(--studio-soft)]">
                            {{ step.result_summary || statusHint(step.status) }}
                        </p>
                    </div>
                    <span class="workflow-status-pill" :class="`workflow-status-${step.status}`">{{ statusLabel(step.status) }}</span>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button class="secondary-button" :disabled="loading" @click="$emit('run-ai-step', step.step_key)">让 AI 推进</button>
                    <button class="primary-button" :disabled="loading" @click="$emit('update-step', step.step_key, { status: 'confirmed' })">标记完成</button>
                    <button class="secondary-button" :disabled="loading" @click="$emit('update-step', step.step_key, { status: 'skipped' })">跳过</button>
                    <button class="danger-button" :disabled="loading" @click="$emit('update-step', step.step_key, { status: 'blocked' })">标记卡住</button>
                </div>
            </article>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    workflow: { type: Object, default: null },
    chapter: { type: Object, default: null },
    loading: { type: Boolean, default: false },
});

defineEmits(['update-step', 'run-ai-step']);

const steps = computed(() => props.workflow?.steps || []);
const total = computed(() => props.workflow?.total || steps.value.length || 0);
const completed = computed(() => props.workflow?.completed || steps.value.filter((step) => ['confirmed', 'skipped'].includes(step.status)).length);
const progress = computed(() => Math.round(props.workflow?.progress || (total.value ? (completed.value / total.value) * 100 : 0)));

function indexOf(step) {
    return steps.value.findIndex((item) => item.step_key === step.step_key) + 1;
}

function statusLabel(status) {
    return {
        pending: '待处理',
        suggested: '已建议',
        confirmed: '已完成',
        skipped: '已跳过',
        blocked: '卡住',
    }[status] || '待处理';
}

function statusHint(status) {
    return {
        pending: '等待 AI 或用户推进这一步。',
        suggested: 'AI 已给出建议，等待你确认。',
        confirmed: '这一步已确认完成。',
        skipped: '这一步已跳过，后续可重新推进。',
        blocked: '这一步被标记为卡住，需要回到聊天或资料里解决。',
    }[status] || '等待推进。';
}
</script>
