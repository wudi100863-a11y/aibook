<template>
    <section class="studio-shell app-workspace-shell h-[100dvh] overflow-hidden text-[var(--studio-text)]" :class="{ 'mobile-ai-focused': mobilePanel === 'ai' }">
        <div class="mx-auto flex h-full w-full max-w-[1680px] flex-col overflow-hidden p-3 md:p-5">
            <header class="mobile-workspace-header studio-topbar shrink-0 flex h-auto min-h-16 items-center justify-between gap-3 rounded-[1.375rem] px-4 py-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="grid size-10 shrink-0 place-items-center rounded-2xl bg-[var(--studio-text)] text-white shadow-lg shadow-slate-900/10">
                        <BookOpen class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-bold md:text-lg">长篇小说 AI 工作台</h1>
                        <p class="truncate text-xs text-[var(--studio-muted)] md:text-sm">{{ currentHeader }}</p>
                    </div>
                </div>

                <div class="hidden items-center gap-1 rounded-full border border-[var(--studio-border)] bg-white/45 p-1 md:flex">
                    <button class="mode-button" :class="mode === 'ai' ? 'mode-button-active' : ''" @click="switchMode('ai')">
                        <Bot class="size-4" />
                        AI 创作
                    </button>
                    <button class="mode-button" :class="mode === 'writing' ? 'mode-button-active' : ''" @click="switchMode('writing')">
                        <BookOpen class="size-4" />
                        写作编辑
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button v-if="tenChapterGuide" class="workflow-top-progress hidden lg:inline-flex" @click="openRightDrawer('workflow')">
                        <span class="workflow-top-dot bg-[var(--studio-accent)]"></span>
                        10章 {{ tenChapterProgress }}% · 第{{ tenChapterCurrentIndex || 0 }}章
                    </button>
                    <button v-if="selectedChapter" class="workflow-top-progress hidden lg:inline-flex" @click="openRightDrawer('workflow')">
                        <span class="workflow-top-dot" :class="blockedWorkflowSteps.length ? 'bg-[var(--studio-danger)]' : 'bg-[var(--studio-accent)]'"></span>
                        流程 {{ Math.round(workflowProgress) }}%
                    </button>
                    <span v-if="statusMessage || aiLoading" class="hidden rounded-full bg-[var(--studio-accent-soft)] px-3 py-2 text-xs font-semibold text-[var(--studio-soft)] lg:inline-flex">
                        <span class="mr-2 mt-0.5 size-2 rounded-full" :class="aiLoading ? 'animate-pulse bg-[var(--studio-accent)]' : 'bg-[var(--studio-success)]'"></span>
                        {{ aiLoading ? 'AI 正在读取上下文' : statusMessage }}
                    </span>
                    <a v-if="user.role === 'admin'" class="secondary-button hidden sm:inline-flex" href="/admin">
                        <ShieldCheck class="size-4" />
                        后台
                    </a>
                    <a class="secondary-button hidden sm:inline-flex" href="/user">
                        <Sparkles class="size-4" />
                        用户中心
                    </a>
                    <span class="hidden max-w-28 truncate text-sm font-semibold text-[var(--studio-muted)] sm:inline">{{ user.name }}</span>
                    <button class="icon-button" title="退出登录" @click="$emit('logout')">
                        <LogOut class="size-4" />
                    </button>
                </div>
            </header>

            <div class="mobile-mode-switcher mt-3 grid shrink-0 grid-cols-2 gap-2 md:hidden">
                <button class="mode-button rounded-2xl border border-[var(--studio-border)] bg-white" :class="mode === 'ai' ? 'mode-button-active' : ''" @click="switchMode('ai')">
                    AI 创作
                </button>
                <button class="mode-button rounded-2xl border border-[var(--studio-border)] bg-white" :class="mode === 'writing' ? 'mode-button-active' : ''" @click="switchMode('writing')">
                    写作编辑
                </button>
            </div>

            <div class="desktop-workspace-frame mt-4 hidden min-h-0 flex-1 overflow-hidden lg:flex">
                <aside class="desktop-tool-rail">
                    <button class="tool-rail-button" data-testid="desktop-project-overview-button" title="项目总览" @click="openRightDrawer('overview')">
                        <LayoutDashboard class="size-4" />
                        <span>项目</span>
                    </button>
                    <button class="tool-rail-button" title="资料库" @click="leftDrawerOpen = true">
                        <BookOpen class="size-4" />
                        <span>资料</span>
                    </button>
                    <button class="tool-rail-button" title="章节" @click="openRightDrawer('chapter')">
                        <Layers3 class="size-4" />
                        <span>章节</span>
                    </button>
                    <button class="tool-rail-button" title="候选稿" @click="openRightDrawer('candidate')">
                        <Check class="size-4" />
                        <span>候选</span>
                    </button>
                    <button class="tool-rail-button" title="流程" @click="openRightDrawer('workflow')">
                        <ListChecks class="size-4" />
                        <span>流程</span>
                    </button>
                    <button class="tool-rail-button" title="上下文" @click="openRightDrawer('context')">
                        <Sparkles class="size-4" />
                        <span>上下文</span>
                    </button>
                </aside>

                <main class="workspace-main-stage min-h-0 flex-1 overflow-hidden rounded-[1.125rem] border border-[var(--studio-border)] bg-[var(--studio-sidebar)]">
                    <AiChatPanel
                        v-if="mode === 'ai'"
                        class="h-full"
                        :messages="visibleChatMessages"
                        :ai-form="aiForm"
                        :loading="aiLoading"
                        :message="aiMessage"
                        :context-parts="chatContextParts"
                        :available-skills="availableSkills"
                        :selectable-models="selectableModels"
                        :selected-chapter="null"
                        @run-ai="runAi"
                        @accept-candidate="acceptCandidateFromChat"
                        @discard-candidate="discardCandidateFromChat"
                    />
                    <ChapterEditorPanel
                        v-else
                        class="h-full"
                        variant="focused"
                        :project-data="projectData"
                        :chapter-form="chapterForm"
                        :selected-chapter="selectedChapter"
                        :selected-node="selectedNode"
                        :selected-chapter-id="selectedChapterId"
                        @select-chapter="selectedChapterId = $event"
                        @add-chapter="createChapterFromDialog"
                        @save-chapter="saveChapter"
                    />
                </main>
            </div>

            <div v-if="leftDrawerOpen" class="workspace-drawer-layer hidden lg:block" @click.self="leftDrawerOpen = false">
                <aside class="workspace-side-drawer workspace-side-drawer-left">
                    <button class="workspace-drawer-close" title="关闭资料库" @click="leftDrawerOpen = false">
                        <X class="size-4" />
                    </button>
                    <KnowledgeSidebar
                        class="h-full rounded-none"
                        :projects="projects"
                        :project-data="projectData"
                        :project-form="projectForm"
                        :selected-chapter="selectedChapter"
                        :selected-node-id="selectedNodeId"
                        :selected-chapter-id="selectedChapterId"
                        @create-project="createProject"
                        @save-project="saveProject"
                        @delete-project="deleteProject"
                        @add-world-item="addWorldItem"
                        @update-world-item="updateWorldItem"
                        @delete-world-item="deleteWorldItem"
                        @add-story-node="addStoryNode"
                        @select-project="selectProject"
                        @select-node="selectedNodeId = $event"
                        @select-chapter="selectedChapterId = $event"
                    />
                </aside>
            </div>

            <div v-if="rightDrawerOpen" class="workspace-drawer-layer hidden lg:block" @click.self="rightDrawerOpen = false">
                <aside class="workspace-side-drawer workspace-side-drawer-right">
                    <header class="tool-drawer-header">
                        <div class="min-w-0">
                            <p class="section-title">工具抽屉</p>
                            <h2 class="mt-1 truncate text-lg font-bold">{{ rightDrawerTitle }}</h2>
                        </div>
                        <button class="icon-button" title="关闭工具抽屉" @click="rightDrawerOpen = false">
                            <X class="size-4" />
                        </button>
                    </header>

                    <div class="tool-drawer-tabs">
                        <button
                            v-for="tab in rightToolTabs"
                            :key="tab.value"
                            class="tool-tab-button"
                            :class="rightToolTab === tab.value ? 'tool-tab-button-active' : ''"
                            @click="rightToolTab = tab.value"
                        >
                            <component :is="tab.icon" class="size-4" />
                            {{ tab.label }}
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-hidden">
                        <ProjectOverviewPanel
                            v-if="rightToolTab === 'overview'"
                            class="h-full"
                            :project-data="projectData"
                            :project-form="projectForm"
                            @save-project="saveProject"
                        />
                        <ChapterEditorPanel
                            v-else-if="rightToolTab === 'chapter'"
                            class="h-full"
                            variant="inspector"
                            :project-data="projectData"
                            :chapter-form="chapterForm"
                            :selected-chapter="selectedChapter"
                            :selected-node="selectedNode"
                            :selected-chapter-id="selectedChapterId"
                            @select-chapter="selectedChapterId = $event"
                            @add-chapter="createChapterFromDialog"
                            @save-chapter="saveChapter"
                        />
                        <DraftCandidatesPanel
                            v-else-if="rightToolTab === 'candidate'"
                            class="h-full"
                            :candidates="pendingCandidates"
                            :context-parts="activeContextParts"
                            @accept-candidate="acceptCandidateFromPanel"
                            @discard-candidate="discardCandidate"
                        />
                        <section v-else-if="rightToolTab === 'workflow'" class="h-full overflow-auto bg-white scrollbar-thin">
                            <TenChapterGuidePanel
                                class="min-h-[28rem] border-b border-[var(--studio-border)]"
                                compact
                                :guide="tenChapterGuide"
                                :loading="tenChapterGuideLoading || aiLoading"
                                @run-action="runTenChapterAction"
                                @select-chapter="selectedChapterId = $event"
                            />
                            <WorkflowBoardPanel
                                class="min-h-[34rem]"
                                :workflow="selectedWorkflow"
                                :chapter="selectedChapter"
                                :loading="aiLoading"
                                @update-step="updateWorkflowStep"
                                @run-ai-step="runWorkflowStepAi"
                            />
                        </section>
                        <section v-else class="workspace-context-panel h-full overflow-auto p-5 scrollbar-thin">
                            <div class="rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                                <p class="section-title">当前上下文</p>
                                <h3 class="mt-2 text-xl font-bold">{{ projectData?.project?.title || '尚未选择项目' }}</h3>
                                <p class="mt-2 text-sm leading-6 text-[var(--studio-muted)]">
                                    AI 会优先参考当前项目、章节、结构节点和资料分组。这里用于快速确认本次对话范围。
                                </p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <span v-for="part in activeContextParts" :key="part" class="context-pill">{{ part }}</span>
                                    <span v-if="activeContextParts.length === 0" class="empty-note">暂无上下文标签。</span>
                                </div>
                            </div>

                            <div class="mt-4 rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                                <p class="section-title">当前章节</p>
                                <h3 class="mt-2 text-lg font-bold">{{ selectedChapter?.title || '未选择章节' }}</h3>
                                <p class="mt-2 whitespace-pre-wrap text-sm leading-7 text-[var(--studio-soft)]">
                                    {{ selectedChapter?.summary || '当前章节还没有摘要。写完或更新章节后，可以让 AI 补充章节摘要、伏笔和时间线。' }}
                                </p>
                            </div>

                            <div v-if="projectData" class="mt-4 grid grid-cols-2 gap-2">
                                <a class="secondary-button" :href="`/api/projects/${projectData.project.id}/export/txt`">
                                    <FileDown class="size-4" /> TXT
                                </a>
                                <a class="secondary-button" :href="`/api/projects/${projectData.project.id}/export/md`">
                                    <FileDown class="size-4" /> Markdown
                                </a>
                            </div>
                        </section>
                    </div>
                </aside>
            </div>

            <div class="mobile-main-area mt-3 min-h-0 flex-1 overflow-hidden pb-[4.75rem] lg:hidden">
                <div class="h-full overflow-hidden rounded-[1.125rem] border border-[var(--studio-border)] bg-white">
                    <ProjectOverviewPanel
                        v-if="mobilePanel === 'overview'"
                        class="h-full"
                        :project-data="projectData"
                        :project-form="projectForm"
                        @save-project="saveProject"
                    />
                    <KnowledgeSidebar
                        v-else-if="mobilePanel === 'knowledge'"
                        class="h-full border-r-0"
                        :projects="projects"
                        :project-data="projectData"
                        :project-form="projectForm"
                        :selected-chapter="selectedChapter"
                        :selected-node-id="selectedNodeId"
                        :selected-chapter-id="selectedChapterId"
                        @create-project="createProject"
                        @save-project="saveProject"
                        @delete-project="deleteProject"
                        @add-world-item="addWorldItem"
                        @update-world-item="updateWorldItem"
                        @delete-world-item="deleteWorldItem"
                        @add-story-node="addStoryNode"
                        @select-project="selectProject"
                        @select-node="selectedNodeId = $event"
                        @select-chapter="selectedChapterId = $event"
                    />
                    <AiChatPanel
                        v-else-if="mobilePanel === 'ai'"
                        class="h-full"
                        :messages="visibleChatMessages"
                        :ai-form="aiForm"
                        :loading="aiLoading"
                        :message="aiMessage"
                        :context-parts="chatContextParts"
                        :available-skills="availableSkills"
                        :selectable-models="selectableModels"
                        :selected-chapter="null"
                        @run-ai="runAi"
                        @accept-candidate="acceptCandidateFromChat"
                        @discard-candidate="discardCandidateFromChat"
                    />
                    <ChapterEditorPanel
                        v-else-if="mobilePanel === 'chapter'"
                        class="h-full"
                        variant="focused"
                        :project-data="projectData"
                        :chapter-form="chapterForm"
                        :selected-chapter="selectedChapter"
                        :selected-node="selectedNode"
                        :selected-chapter-id="selectedChapterId"
                        @select-chapter="selectedChapterId = $event"
                        @add-chapter="createChapterFromDialog"
                        @save-chapter="saveChapter"
                    />
                    <DraftCandidatesPanel
                        v-else-if="mobilePanel === 'candidate'"
                        class="h-full"
                        :candidates="pendingCandidates"
                        :context-parts="activeContextParts"
                        @accept-candidate="acceptCandidateFromPanel"
                        @discard-candidate="discardCandidate"
                    />
                    <section v-else class="h-full overflow-auto bg-white scrollbar-thin">
                        <TenChapterGuidePanel
                            class="min-h-[27rem] border-b border-[var(--studio-border)]"
                            compact
                            :guide="tenChapterGuide"
                            :loading="tenChapterGuideLoading || aiLoading"
                            @run-action="runTenChapterAction"
                            @select-chapter="selectedChapterId = $event"
                        />
                        <WorkflowBoardPanel
                            class="min-h-[32rem]"
                            :workflow="selectedWorkflow"
                            :chapter="selectedChapter"
                            :loading="aiLoading"
                            @update-step="updateWorkflowStep"
                            @run-ai-step="runWorkflowStepAi"
                        />
                    </section>
                </div>
            </div>

            <nav class="mobile-app-tabbar fixed inset-x-3 bottom-3 z-30 grid grid-cols-5 rounded-[1.375rem] border border-[var(--studio-border)] bg-white/95 px-2 py-1 shadow-2xl shadow-slate-900/10 backdrop-blur md:inset-x-5 lg:hidden">
                <button
                    v-for="item in mobilePanels"
                    :key="item.value"
                    class="mobile-tab-button"
                    :class="mobilePanel === item.value ? 'mobile-tab-button-active' : ''"
                    @click="mobilePanel = item.value"
                >
                    <component :is="item.icon" class="size-4" />
                    <span>{{ item.label }}</span>
                </button>
            </nav>

            <div v-if="chapterCreatorOpen" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/35 p-5 backdrop-blur-sm" @click.self="closeChapterCreator">
                <form data-testid="confirm-create-chapter" class="w-full max-w-md rounded-[1.125rem] border border-[var(--studio-border)] bg-white p-5 shadow-2xl shadow-slate-900/20" @submit.prevent="submitNewChapter">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="section-title">New Chapter</p>
                            <h2 class="mt-2 text-xl font-bold">新建章节</h2>
                        </div>
                        <button type="button" class="icon-button" title="关闭新建章节" @click="closeChapterCreator">
                            <X class="size-4" />
                        </button>
                    </div>

                    <label class="field-label mt-5">
                        章节标题
                        <input
                            v-model="newChapterTitle"
                            data-testid="new-chapter-title"
                            class="field-control"
                            maxlength="160"
                            placeholder="例如：第一章 霜港无眠"
                        >
                    </label>

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" class="secondary-button" @click="closeChapterCreator">取消</button>
                        <button type="submit" class="primary-button" :disabled="chapterCreatorLoading || !newChapterTitle.trim()">
                            {{ chapterCreatorLoading ? '创建中...' : '创建章节' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import AiChatPanel from './workspace/AiChatPanel.vue';
import ChapterEditorPanel from './workspace/ChapterEditorPanel.vue';
import DraftCandidatesPanel from './workspace/DraftCandidatesPanel.vue';
import KnowledgeSidebar from './workspace/KnowledgeSidebar.vue';
import ProjectOverviewPanel from './workspace/ProjectOverviewPanel.vue';
import TenChapterGuidePanel from './workspace/TenChapterGuidePanel.vue';
import WorkflowBoardPanel from './workspace/WorkflowBoardPanel.vue';
import { useWorkspace } from '../composables/useWorkspace';

defineProps({ user: { type: Object, required: true } });
defineEmits(['logout']);

const mobilePanel = ref('ai');
const leftDrawerOpen = ref(false);
const rightDrawerOpen = ref(false);
const rightToolTab = ref('overview');
const chapterCreatorOpen = ref(false);
const chapterCreatorLoading = ref(false);
const newChapterTitle = ref('');
const mobilePanels = [
    { value: 'ai', label: 'AI', icon: 'Bot' },
    { value: 'chapter', label: '正文', icon: 'FileDown' },
    { value: 'workflow', label: '流程', icon: 'ListChecks' },
    { value: 'knowledge', label: '资料', icon: 'BookOpen' },
    { value: 'overview', label: '我的', icon: 'LayoutDashboard' },
];
const rightToolTabs = [
    { value: 'overview', label: '项目', icon: 'LayoutDashboard' },
    { value: 'chapter', label: '章节', icon: 'Layers3' },
    { value: 'candidate', label: '候选', icon: 'Check' },
    { value: 'workflow', label: '流程', icon: 'ListChecks' },
    { value: 'context', label: '上下文', icon: 'Sparkles' },
];

const {
    projects,
    projectData,
    selectedChapterId,
    selectedNodeId,
    selectedChapter,
    selectedNode,
    visibleChatMessages,
    pendingCandidates,
    selectedWorkflow,
    workflowProgress,
    blockedWorkflowSteps,
    activeContextParts,
    chatContextParts,
    availableSkills,
    selectableModels,
    tenChapterGuide,
    tenChapterGuideLoading,
    mode,
    aiLoading,
    statusMessage,
    aiMessage,
    projectForm,
    chapterForm,
    aiForm,
    loadProjects,
    selectProject,
    createProject,
    saveProject,
    deleteProject,
    addWorldItem,
    updateWorldItem,
    deleteWorldItem,
    addStoryNode,
    addChapter,
    saveChapter,
    updateWorkflowStep,
    runWorkflowStepAi,
    runTenChapterAction,
    runAi,
    acceptCandidate,
    discardCandidate,
    switchMode,
} = useWorkspace();

const currentHeader = computed(() => {
    if (!projectData.value) return '无敌，先创建一个项目，我们从创意聊起。';

    const modeLabel = mode.value === 'ai' ? 'AI 对话主导' : '正文写作主导';
    const chapter = mode.value === 'writing' && selectedChapter.value?.title ? ` · ${selectedChapter.value.title}` : '';
    return `${projectData.value.project.title} · ${modeLabel}${chapter}`;
});
const rightDrawerTitle = computed(() => {
    return rightToolTabs.find((tab) => tab.value === rightToolTab.value)?.label || '工具';
});
const tenChapterProgress = computed(() => {
    return Math.round(Number(tenChapterGuide.value?.progress?.percent ?? tenChapterGuide.value?.progress ?? 0));
});
const tenChapterCurrentIndex = computed(() => {
    return tenChapterGuide.value?.current_chapter?.index || tenChapterGuide.value?.current_index || 0;
});

function openRightDrawer(tab) {
    rightToolTab.value = tab;
    rightDrawerOpen.value = true;
}

function createChapterFromDialog() {
    newChapterTitle.value = '';
    chapterCreatorOpen.value = true;
}

function closeChapterCreator() {
    if (chapterCreatorLoading.value) return;

    chapterCreatorOpen.value = false;
    newChapterTitle.value = '';
}

async function submitNewChapter() {
    const title = newChapterTitle.value.trim();
    if (!title) return;

    chapterCreatorLoading.value = true;
    try {
        await addChapter({ title });
        chapterCreatorOpen.value = false;
        newChapterTitle.value = '';
    } finally {
        chapterCreatorLoading.value = false;
    }
}

async function acceptCandidateFromPanel(payload) {
    await acceptCandidate(payload.id, payload.mode);
}

async function acceptCandidateFromChat(payload) {
    await acceptCandidate(payload.id, payload.mode);
}

async function discardCandidateFromChat(candidateId) {
    await discardCandidate(candidateId);
}

onMounted(loadProjects);
</script>
