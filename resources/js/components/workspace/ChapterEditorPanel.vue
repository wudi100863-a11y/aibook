<template>
    <section class="flex min-h-0 flex-col bg-white" :class="[isInspector ? 'chapter-inspector' : 'chapter-editor', isFocused ? 'chapter-editor-focused' : '']">
        <div class="border-b border-[var(--studio-border)] bg-white/80 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="section-title">{{ isInspector ? '章节检查器' : '正文写作' }}</p>
                    <h2 class="mt-2 truncate font-bold" :class="isInspector ? 'text-xl' : 'text-2xl'">{{ selectedChapter?.title || '未选择章节' }}</h2>
                    <p class="mt-1 text-xs text-[var(--studio-muted)]">{{ isInspector ? '章节切换、字数、摘要和上下文状态' : '大文本输入、章节列表、摘要和导出动作' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button class="secondary-button" @click="$emit('add-chapter')">
                        <Plus class="size-4" />
                        {{ isInspector ? '新建' : '新建章节' }}
                    </button>
                    <button class="primary-button" :disabled="!selectedChapter" @click="$emit('save-chapter')">{{ isInspector ? '保存' : '保存正文' }}</button>
                </div>
            </div>

            <div v-if="projectData" class="mt-4 flex flex-wrap gap-2">
                <span class="status-pill">全书 {{ formatNumber(projectData.project.current_words) }} 字</span>
                <span v-if="selectedChapter" class="status-pill">本章 {{ formatNumber(selectedChapter.word_count) }} 字</span>
                <span v-if="selectedNode" class="status-pill">{{ nodeLabel(selectedNode.type) }} · {{ selectedNode.title }}</span>
            </div>
        </div>

        <div v-if="!projectData" class="grid flex-1 place-items-center p-8 text-center">
            <div class="max-w-64">
                <BookOpen class="mx-auto mb-4 size-10 text-[var(--studio-muted)]" />
                <h3 class="font-bold">先创建或选择一个小说项目</h3>
                <p class="mt-2 empty-note">项目建立后，正文、候选稿和上下文会在这里联动。</p>
            </div>
        </div>

        <div v-else-if="isInspector" class="min-h-0 flex-1 overflow-auto p-4 scrollbar-thin">
            <section class="mb-4 rounded-2xl border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 class="section-title">章节切换</h3>
                    <span class="text-xs text-[var(--studio-muted)]">{{ chapters.length }} 章</span>
                </div>
                <div class="max-h-40 space-y-2 overflow-auto pr-1 scrollbar-thin">
                    <button
                        v-for="chapter in chapters"
                        :key="chapter.id"
                        class="chapter-tab"
                        :class="chapter.id === selectedChapterId ? 'chapter-tab-active' : ''"
                        @click="$emit('select-chapter', chapter.id)"
                    >
                        <strong class="block truncate">{{ chapter.title }}</strong>
                        <span class="text-xs text-[var(--studio-muted)]">{{ formatNumber(chapter.word_count) }} 字</span>
                    </button>
                    <p v-if="chapters.length === 0" class="empty-note">还没有章节，可以让 AI 先生成候选稿。</p>
                </div>
            </section>

            <section v-if="selectedChapter" class="mb-4 rounded-2xl border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 class="section-title">正文预览</h3>
                    <span class="text-xs text-[var(--studio-muted)]">{{ formatNumber(selectedChapter.word_count) }} 字</span>
                </div>
                <p class="max-h-64 overflow-auto whitespace-pre-wrap rounded-2xl bg-[var(--studio-subtle)] p-4 text-sm leading-7 text-[var(--studio-soft)] scrollbar-thin">
                    {{ chapterForm.content || '当前章节还没有正文。AI 生成的内容会先进入候选稿，确认后再写入这里。' }}
                </p>
            </section>

            <section v-if="selectedChapter" class="mb-4 rounded-2xl border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                <label class="field-label">
                    章节摘要
                    <textarea
                        v-model="chapterForm.summary"
                        class="field-control min-h-28"
                        placeholder="用于长篇上下文，不需要塞全文给模型"
                        @change="$emit('save-chapter')"
                    ></textarea>
                </label>
            </section>

            <div v-if="projectData" class="grid grid-cols-2 gap-2">
                <a class="secondary-button" :href="`/api/projects/${projectData.project.id}/export/txt`">
                    <FileDown class="size-4" /> TXT
                </a>
                <a class="secondary-button" :href="`/api/projects/${projectData.project.id}/export/md`">
                    <FileDown class="size-4" /> Markdown
                </a>
            </div>
        </div>

        <div
            v-else
            class="grid min-h-0 flex-1 grid-cols-1 bg-[var(--studio-sidebar)]"
            :class="isFocused ? '' : 'xl:grid-cols-[220px_minmax(0,1fr)]'"
        >
            <aside
                v-if="!isFocused"
                class="min-h-0 overflow-auto border-b border-[var(--studio-border)] bg-white/70 p-4 xl:border-b-0 xl:border-r scrollbar-thin"
                :class="chapters.length === 0 ? 'hidden xl:block' : ''"
            >
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="section-title">章节</h3>
                    <span class="text-xs text-[var(--studio-muted)]">{{ chapters.length }}</span>
                </div>
                <div class="space-y-2">
                    <button
                        v-for="chapter in chapters"
                        :key="chapter.id"
                        class="chapter-tab"
                        :class="chapter.id === selectedChapterId ? 'chapter-tab-active' : ''"
                        @click="$emit('select-chapter', chapter.id)"
                    >
                        <strong class="block truncate">{{ chapter.title }}</strong>
                        <span class="text-xs text-[var(--studio-muted)]">{{ formatNumber(chapter.word_count) }} 字</span>
                    </button>
                    <p v-if="chapters.length === 0" class="empty-note rounded-2xl border border-dashed border-[var(--studio-border)] p-4">
                        还没有章节，可以新建章节，或让 AI 生成第一章候选稿。
                    </p>
                </div>

                <div class="mt-5 grid gap-2">
                    <a class="secondary-button" :href="`/api/projects/${projectData.project.id}/export/txt`">
                        <FileDown class="size-4" /> 导出 TXT
                    </a>
                    <a class="secondary-button" :href="`/api/projects/${projectData.project.id}/export/md`">
                        <FileDown class="size-4" /> 导出 Markdown
                    </a>
                </div>
            </aside>

            <article v-if="selectedChapter" class="min-h-0 overflow-auto p-5 scrollbar-thin">
                <div class="mx-auto" :class="isFocused ? 'max-w-5xl' : 'max-w-3xl'">
                    <input
                        v-model="chapterForm.title"
                        class="mb-4 w-full bg-transparent text-3xl font-bold tracking-normal outline-none placeholder:text-[var(--studio-muted)]"
                        placeholder="章节标题"
                        @change="$emit('save-chapter')"
                    >
                    <textarea
                        v-model="chapterForm.content"
                        class="w-full resize-y rounded-[1.125rem] border border-[var(--studio-border)] bg-white px-6 py-5 text-[15px] leading-8 text-[var(--studio-soft)] shadow-sm outline-none placeholder:text-[var(--studio-muted)] focus:border-[var(--studio-accent)] focus:shadow-[0_0_0_3px_rgba(10,132,255,0.12)]"
                        :class="isFocused ? 'min-h-[62vh]' : 'min-h-[48vh]'"
                        placeholder="正式正文写在这里。AI 候选稿需要确认后才会进入正文。"
                        @change="$emit('save-chapter')"
                    ></textarea>
                    <div class="mt-4 rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                        <label class="field-label">
                            章节摘要
                            <textarea
                                v-model="chapterForm.summary"
                                class="field-control min-h-24"
                                placeholder="用于长篇上下文，不需要塞全文给模型"
                                @change="$emit('save-chapter')"
                            ></textarea>
                        </label>
                    </div>
                </div>
            </article>

            <div v-else class="grid min-h-80 place-items-center p-8 text-center">
                <div class="max-w-64">
                    <BookOpen class="mx-auto mb-4 size-10 text-[var(--studio-muted)]" />
                    <h3 class="font-bold">请选择或新建章节</h3>
                    <p class="mt-2 empty-note">章节选中后，正文编辑器、检查器和 AI 上下文会自动联动。</p>
                    <button class="primary-button mt-4" @click="$emit('add-chapter')">新建章节</button>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue';
import { formatNumber, nodeLabel } from '../../utils/workspace';

const props = defineProps({
    variant: { type: String, default: 'editor' },
    projectData: { type: Object, default: null },
    chapterForm: { type: Object, required: true },
    selectedChapter: { type: Object, default: null },
    selectedNode: { type: Object, default: null },
    selectedChapterId: { type: [Number, null], default: null },
});

defineEmits(['select-chapter', 'add-chapter', 'save-chapter']);

const chapters = computed(() => props.projectData?.chapters || []);
const isInspector = computed(() => props.variant === 'inspector');
const isFocused = computed(() => props.variant === 'focused');
</script>
