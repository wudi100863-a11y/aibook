<template>
    <aside class="workspace-panel flex min-h-0 flex-col overflow-hidden rounded-[1.125rem] bg-[var(--studio-sidebar)]">
        <div class="knowledge-header border-b border-[var(--studio-border)] p-4">
            <div class="knowledge-title-row flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="section-title">资料库</p>
                    <h2 class="mt-2 truncate text-xl font-bold">{{ project?.title || '尚未选择项目' }}</h2>
                    <p class="knowledge-subtitle mt-1 text-xs text-[var(--studio-muted)]">结构化记忆服务当前章节</p>
                </div>
                <button class="icon-button" title="新建资料" @click="openItemDrawer">
                    <Plus class="size-4" />
                </button>
            </div>

            <div v-if="project" class="knowledge-progress-card studio-card mt-4 rounded-2xl p-4">
                <div class="mb-3 flex items-center justify-between text-xs text-[var(--studio-muted)]">
                    <span>全书进度</span>
                    <span>{{ progressPercent(project) }}%</span>
                </div>
                <div class="text-lg font-bold">{{ formatNumber(project.current_words) }} / {{ formatNumber(project.target_words) }} 字</div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-[var(--studio-subtle)]">
                    <div class="h-full rounded-full bg-[var(--studio-accent)]" :style="{ width: `${progressPercent(project)}%` }"></div>
                </div>
            </div>

            <label class="knowledge-search mt-4 flex items-center gap-2 rounded-2xl border border-[var(--studio-border)] bg-white px-3 py-3 text-sm shadow-sm">
                <Search class="size-4 shrink-0 text-[var(--studio-muted)]" />
                <input v-model="search" class="min-w-0 flex-1 bg-transparent outline-none placeholder:text-[var(--studio-muted)]" placeholder="搜索人物、伏笔、设定">
            </label>

            <div class="knowledge-actions mt-3 grid grid-cols-2 gap-2">
                <button class="secondary-button" @click="openProjectDrawer">项目设置</button>
                <button class="secondary-button" @click="openProjectSwitcher">切换项目</button>
            </div>
        </div>

        <div v-if="!projectData" class="grid flex-1 place-items-center p-5 text-center">
            <div class="max-w-64">
                <div class="mx-auto mb-4 grid size-14 place-items-center rounded-3xl bg-[var(--studio-accent-soft)] text-[var(--studio-accent)]">
                    <Plus class="size-6" />
                </div>
                <h3 class="text-base font-bold">还没有小说项目</h3>
                <p class="mt-2 empty-note">先写一句粗糙创意，AI 会陪你补人物、世界观和第一卷结构。</p>
                <button class="primary-button mt-4" @click="openProjectSwitcher">创建第一个项目</button>
            </div>
        </div>

        <template v-else>
            <div class="min-h-0 flex-1 overflow-auto p-4 scrollbar-thin">
                <section class="mb-5">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="section-title">资料分组</h3>
                        <span class="text-xs text-[var(--studio-muted)]">{{ filteredItems.length }} 条</span>
                    </div>
                    <div class="space-y-2">
                        <button
                            v-for="group in groupedItems"
                            :key="group.value"
                            class="group-row"
                            :class="[activeType === group.value ? 'group-row-active' : '', group.value === 'note' ? 'opacity-75' : '']"
                            @click="activeType = group.value"
                        >
                            <span class="truncate font-semibold">{{ group.group }}</span>
                            <span class="rounded-full bg-[var(--studio-subtle)] px-2 py-0.5 text-xs text-[var(--studio-muted)]">{{ group.items.length }}</span>
                        </button>
                    </div>
                </section>

                <section class="mb-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="section-title">当前章相关</h3>
                        <span class="truncate text-xs text-[var(--studio-muted)]">{{ selectedChapter?.title || '未选章节' }}</span>
                    </div>
                    <div class="space-y-2">
                        <article v-for="item in currentRelatedItems" :key="item.id" class="compact-card">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="mb-1 text-xs font-semibold text-[var(--studio-muted)]">{{ typeLabel(item.type) }}</div>
                                    <strong class="block truncate text-sm">{{ item.name }}</strong>
                                </div>
                                <div class="knowledge-card-actions">
                                    <button class="knowledge-edit-button" title="编辑资料" @click="openEditItemDrawer(item)">编辑</button>
                                    <button class="knowledge-delete-button" title="删除资料" @click="confirmDeleteItem(item)">删除</button>
                                </div>
                            </div>
                            <p class="mt-1 line-clamp-3 text-xs leading-5 text-[var(--studio-muted)]">{{ item.summary || '暂无摘要' }}</p>
                        </article>
                        <p v-if="currentRelatedItems.length === 0" class="empty-note rounded-2xl border border-dashed border-[var(--studio-border)] p-4">
                            还没有与当前章节明显关联的资料。
                        </p>
                    </div>
                </section>

                <section class="mb-5">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="section-title">章节工程</h3>
                        <button class="text-xs font-bold text-[var(--studio-accent)]" @click="openNodeDrawer">新建节点</button>
                    </div>
                    <StoryOutlinePanel
                        :nodes="projectData.story_nodes"
                        :chapters="projectData.chapters"
                        :selected-node-id="selectedNodeId"
                        :selected-chapter-id="selectedChapterId"
                        @select-node="$emit('select-node', $event)"
                        @select-chapter="$emit('select-chapter', $event)"
                    />
                </section>

                <section>
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="section-title">{{ activeGroupLabel }}</h3>
                        <button class="text-xs font-bold text-[var(--studio-accent)]" @click="openItemDrawer">新增</button>
                    </div>
                    <div class="space-y-2">
                        <article v-for="item in activeItems" :key="item.id" class="compact-card">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="mb-1 text-xs font-semibold text-[var(--studio-muted)]">{{ typeLabel(item.type) }}</div>
                                    <strong class="block truncate text-sm">{{ item.name }}</strong>
                                </div>
                                <div class="knowledge-card-actions">
                                    <button class="knowledge-edit-button" title="编辑资料" @click="openEditItemDrawer(item)">编辑</button>
                                    <button class="knowledge-delete-button" title="删除资料" @click="confirmDeleteItem(item)">删除</button>
                                </div>
                            </div>
                            <p class="mt-1 line-clamp-4 text-xs leading-5 text-[var(--studio-muted)]">{{ item.summary || '暂无摘要' }}</p>
                        </article>
                        <p v-if="activeItems.length === 0" class="empty-note rounded-2xl border border-dashed border-[var(--studio-border)] p-4">
                            这个分组还没有资料，可以让 AI 在聊天中补，也可以手动新增。
                        </p>
                    </div>
                </section>
            </div>
        </template>

        <div v-if="drawer" class="drawer-backdrop fixed inset-0 z-40" @click.self="drawer = null">
            <section class="drawer-panel ml-auto flex h-full w-full max-w-md flex-col">
                <div class="flex items-center justify-between border-b border-[var(--studio-border)] p-5">
                    <div>
                        <p class="section-title">抽屉</p>
                        <h3 class="mt-1 text-xl font-bold">{{ drawerTitle }}</h3>
                    </div>
                    <button class="icon-button" title="关闭" @click="drawer = null">
                        <X class="size-4" />
                    </button>
                </div>

                <form v-if="drawer === 'item'" class="grid gap-4 overflow-auto p-5" @submit.prevent="submitItem">
                    <label class="field-label">
                        类型
                        <select v-model="itemForm.type" class="field-control">
                            <option v-for="type in itemTypeOptions" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                    </label>
                    <label class="field-label">
                        名称
                        <input v-model="itemForm.name" class="field-control" placeholder="例如：林照 / 断剑伏笔 / 北境规则">
                    </label>
                    <label class="field-label">
                        摘要
                        <textarea v-model="itemForm.summary" class="field-control min-h-32" placeholder="写清楚它对长篇连续性的作用"></textarea>
                    </label>
                    <button class="primary-button">{{ editingItemId ? '保存资料' : '加入资料库' }}</button>
                </form>

                <form v-else-if="drawer === 'node'" class="grid gap-4 overflow-auto p-5" @submit.prevent="submitNode">
                    <label class="field-label">
                        上级
                        <select v-model="nodeForm.parent_id" class="field-control">
                            <option :value="null">作为最外层节点</option>
                            <option v-for="node in projectData.story_nodes" :key="node.id" :value="node.id">
                                {{ '　'.repeat(nodeDepth(node, projectData.story_nodes)) }}{{ nodeLabel(node.type) }} - {{ node.title }}
                            </option>
                        </select>
                    </label>
                    <label class="field-label">
                        类型
                        <select v-model="nodeForm.type" class="field-control">
                            <option v-for="type in storyNodeOptions" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                    </label>
                    <label class="field-label">
                        标题
                        <input v-model="nodeForm.title" class="field-control" placeholder="例如：第一卷 觉醒">
                    </label>
                    <label class="field-label">
                        目标
                        <textarea v-model="nodeForm.goal" class="field-control min-h-24" placeholder="这个结构节点需要完成什么叙事任务"></textarea>
                    </label>
                    <button class="primary-button">创建目录节点</button>
                </form>

                <form v-else-if="drawer === 'project'" class="grid gap-4 overflow-auto p-5" @submit.prevent="submitProject">
                    <label class="field-label">
                        项目名称
                        <input v-model="projectForm.title" class="field-control">
                    </label>
                    <label class="field-label">
                        创意与卖点
                        <textarea v-model="projectForm.premise" class="field-control min-h-32"></textarea>
                    </label>
                    <label class="field-label">
                        风格手册与禁忌
                        <textarea v-model="projectForm.style_guide" class="field-control min-h-32"></textarea>
                    </label>
                    <label class="field-label">
                        目标字数
                        <input v-model.number="projectForm.target_words" type="number" min="1000" class="field-control">
                    </label>
                    <button class="primary-button">保存项目设置</button>
                    <button type="button" class="secondary-button border-red-200 bg-red-50 text-red-700 hover:bg-red-100" @click="confirmDeleteProject(project)">
                        删除当前项目
                    </button>
                </form>

                <form v-else class="grid gap-4 overflow-auto p-5" @submit.prevent="submitProjectCreate">
                    <label class="field-label">
                        新项目名称
                        <input v-model="projectCreateForm.title" class="field-control" placeholder="例如：星河长夜">
                    </label>
                    <label class="field-label">
                        一句话创意
                        <textarea v-model="projectCreateForm.premise" class="field-control min-h-28" placeholder="可以很粗糙，后面让 AI 一起扩展"></textarea>
                    </label>
                    <button class="primary-button">创建并进入</button>

                    <div class="border-t border-[var(--studio-border)] pt-4">
                        <p class="mb-3 section-title">已有项目</p>
                        <button
                            v-for="projectItem in projects"
                            :key="projectItem.id"
                            type="button"
                            class="mb-2 w-full rounded-2xl border border-[var(--studio-border)] bg-white px-4 py-3 text-left text-sm shadow-sm"
                            @click="selectExistingProject(projectItem.id)"
                        >
                            <span class="flex items-start justify-between gap-3">
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ projectItem.title }}</strong>
                                    <span class="text-xs text-[var(--studio-muted)]">{{ formatNumber(projectItem.current_words) }} 字</span>
                                </span>
                                <span
                                    class="shrink-0 rounded-full border border-red-200 px-2 py-0.5 text-xs font-bold text-red-600"
                                    title="删除项目"
                                    @click.stop="confirmDeleteProject(projectItem)"
                                >
                                    删除
                                </span>
                            </span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </aside>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import StoryOutlinePanel from './StoryOutlinePanel.vue';
import {
    filterKnowledgeItems,
    formatNumber,
    groupKnowledgeItems,
    itemTypeOptions,
    nodeDepth,
    nodeLabel,
    progressPercent,
    relatedKnowledgeItems,
    storyNodeOptions,
    typeLabel,
} from '../../utils/workspace';

const props = defineProps({
    projects: { type: Array, default: () => [] },
    projectData: { type: Object, default: null },
    projectForm: { type: Object, required: true },
    selectedChapter: { type: Object, default: null },
    selectedNodeId: { type: [Number, null], default: null },
    selectedChapterId: { type: [Number, null], default: null },
});

const emit = defineEmits([
    'create-project',
    'save-project',
    'delete-project',
    'add-world-item',
    'update-world-item',
    'delete-world-item',
    'add-story-node',
    'select-project',
    'select-node',
    'select-chapter',
]);

const search = ref('');
const activeType = ref('character');
const drawer = ref(null);
const editingItemId = ref(null);
const itemForm = reactive({ type: 'character', name: '', summary: '' });
const nodeForm = reactive({ parent_id: null, type: 'chapter', title: '', goal: '' });
const projectCreateForm = reactive({ title: '', premise: '' });

const project = computed(() => props.projectData?.project);
const filteredItems = computed(() => filterKnowledgeItems(props.projectData?.world_items || [], search.value));
const groupedItems = computed(() => groupKnowledgeItems(filteredItems.value));
const activeGroupLabel = computed(() => itemTypeOptions.find((item) => item.value === activeType.value)?.group || '资料');
const activeItems = computed(() => filteredItems.value.filter((item) => item.type === activeType.value));
const currentRelatedItems = computed(() => relatedKnowledgeItems(props.selectedChapter, filteredItems.value));
const drawerTitle = computed(() => ({
    item: editingItemId.value ? '编辑资料' : '新增资料',
    node: '新增故事结构',
    project: '项目设置',
    switcher: '项目切换',
}[drawer.value] || '工作台'));

function openItemDrawer() {
    editingItemId.value = null;
    Object.assign(itemForm, { type: activeType.value || 'character', name: '', summary: '' });
    drawer.value = 'item';
}

function openEditItemDrawer(item) {
    editingItemId.value = item.id;
    Object.assign(itemForm, {
        type: item.type,
        name: item.name || '',
        summary: item.summary || '',
    });
    drawer.value = 'item';
}

function openNodeDrawer() {
    drawer.value = 'node';
}

function openProjectDrawer() {
    drawer.value = 'project';
}

function openProjectSwitcher() {
    drawer.value = 'switcher';
}

function submitItem() {
    if (!itemForm.name.trim()) return;

    const payload = { ...itemForm, name: itemForm.name.trim() };
    if (editingItemId.value) {
        emit('update-world-item', editingItemId.value, payload);
    } else {
        emit('add-world-item', payload);
    }

    editingItemId.value = null;
    itemForm.name = '';
    itemForm.summary = '';
    drawer.value = null;
}

function confirmDeleteItem(item) {
    if (!window.confirm(`确认删除资料「${item.name}」？`)) return;

    emit('delete-world-item', item.id);
}

function confirmDeleteProject(projectItem) {
    if (!projectItem?.id) return;
    const title = projectItem.title || '当前项目';
    const confirmed = window.confirm(`确认删除项目「${title}」？\n\n项目正文、资料、章节、候选稿和聊天记录都会被删除，此操作不可恢复。`);
    if (!confirmed) return;

    emit('delete-project', projectItem.id);
    drawer.value = null;
}

function submitNode() {
    if (!nodeForm.title.trim()) return;

    emit('add-story-node', { ...nodeForm });
    Object.assign(nodeForm, { parent_id: null, type: 'chapter', title: '', goal: '' });
    drawer.value = null;
}

function submitProject() {
    emit('save-project');
    drawer.value = null;
}

function submitProjectCreate() {
    if (!projectCreateForm.title.trim()) return;

    emit('create-project', { ...projectCreateForm });
    projectCreateForm.title = '';
    projectCreateForm.premise = '';
    drawer.value = null;
}

function selectExistingProject(projectId) {
    emit('select-project', projectId);
    drawer.value = null;
}
</script>
