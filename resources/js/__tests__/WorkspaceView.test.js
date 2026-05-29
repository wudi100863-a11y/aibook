import { mount } from '@vue/test-utils';
import { reactive, ref } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import WorkspaceView from '../components/WorkspaceView.vue';

const workspace = vi.hoisted(() => ({
    addChapter: vi.fn(),
    loadProjects: vi.fn(),
    saveProject: vi.fn(),
}));

vi.mock('../composables/useWorkspace', () => ({
    useWorkspace: () => ({
        projects: ref([]),
        projectData: ref({
            project: {
                id: 1,
                title: '浏览器验收项目',
                current_words: 0,
                target_words: 1000000,
            },
            chapters: [],
            story_nodes: [],
            draft_candidates: [],
            workflow: {},
            ai_messages: [],
        }),
        selectedChapterId: ref(null),
        selectedNodeId: ref(null),
        selectedChapter: ref(null),
        selectedNode: ref(null),
        visibleChatMessages: ref([]),
        pendingCandidates: ref([]),
        selectedWorkflow: ref(null),
        workflowProgress: ref(0),
        blockedWorkflowSteps: ref([]),
        activeContextParts: ref([]),
        chatContextParts: ref([]),
        availableSkills: ref([]),
        selectableModels: ref([]),
        tenChapterGuide: ref(null),
        tenChapterGuideLoading: ref(false),
        mode: ref('writing'),
        aiLoading: ref(false),
        statusMessage: ref(''),
        aiMessage: ref(''),
        projectForm: reactive({ title: '', premise: '', style_guide: '', target_words: 1000000 }),
        chapterForm: reactive({ title: '', content: '', summary: '' }),
        aiForm: reactive({ task_type: 'chat', instruction: '', model_config_id: null }),
        loadProjects: workspace.loadProjects,
        selectProject: vi.fn(),
        createProject: vi.fn(),
        saveProject: workspace.saveProject,
        deleteProject: vi.fn(),
        addWorldItem: vi.fn(),
        updateWorldItem: vi.fn(),
        deleteWorldItem: vi.fn(),
        addStoryNode: vi.fn(),
        addChapter: workspace.addChapter,
        saveChapter: vi.fn(),
        updateWorkflowStep: vi.fn(),
        runWorkflowStepAi: vi.fn(),
        runTenChapterAction: vi.fn(),
        runAi: vi.fn(),
        acceptCandidate: vi.fn(),
        discardCandidate: vi.fn(),
        switchMode: vi.fn(),
    }),
}));

describe('WorkspaceView', () => {
    beforeEach(() => {
        workspace.addChapter.mockReset().mockResolvedValue();
        workspace.loadProjects.mockReset().mockResolvedValue();
        workspace.saveProject.mockReset().mockResolvedValue();
        window.prompt = vi.fn(() => '第一章');
    });

    it('creates a chapter from an inline form without using native prompt', async () => {
        const wrapper = mount(WorkspaceView, {
            props: {
                user: { id: 1, name: '作者', role: 'writer' },
            },
            global: {
                stubs: {
                    AiChatPanel: true,
                    DraftCandidatesPanel: true,
                    KnowledgeSidebar: true,
                    TenChapterGuidePanel: true,
                    WorkflowBoardPanel: true,
                    ChapterEditorPanel: {
                        template: '<button type="button" data-testid="open-create-chapter" @click="$emit(\'add-chapter\')">新建章节</button>',
                    },
                    BookOpen: true,
                    Bot: true,
                    Check: true,
                    FileDown: true,
                    Layers3: true,
                    LayoutDashboard: true,
                    ListChecks: true,
                    LogOut: true,
                    ShieldCheck: true,
                    Sparkles: true,
                    X: true,
                },
            },
        });

        await wrapper.get('[data-testid="open-create-chapter"]').trigger('click');

        expect(window.prompt).not.toHaveBeenCalled();
        const input = wrapper.get('[data-testid="new-chapter-title"]');
        await input.setValue('第一章 霜港无眠');
        await wrapper.get('[data-testid="confirm-create-chapter"]').trigger('submit');

        expect(workspace.addChapter).toHaveBeenCalledWith({ title: '第一章 霜港无眠' });
    });

    it('opens project overview from the desktop tool rail', async () => {
        const wrapper = mount(WorkspaceView, {
            props: {
                user: { id: 1, name: '作者', role: 'writer' },
            },
            global: {
                stubs: {
                    AiChatPanel: true,
                    DraftCandidatesPanel: true,
                    KnowledgeSidebar: true,
                    TenChapterGuidePanel: true,
                    WorkflowBoardPanel: true,
                    ProjectOverviewPanel: {
                        template: '<form data-testid="project-overview-panel" @submit.prevent="$emit(\'save-project\')">项目总览</form>',
                    },
                    ChapterEditorPanel: true,
                    BookOpen: true,
                    Bot: true,
                    Check: true,
                    FileDown: true,
                    Layers3: true,
                    LayoutDashboard: true,
                    ListChecks: true,
                    LogOut: true,
                    ShieldCheck: true,
                    Sparkles: true,
                    X: true,
                },
            },
        });

        await wrapper.get('[data-testid="desktop-project-overview-button"]').trigger('click');

        expect(wrapper.get('[data-testid="project-overview-panel"]').exists()).toBe(true);
        await wrapper.get('[data-testid="project-overview-panel"]').trigger('submit');
        expect(workspace.saveProject).toHaveBeenCalledTimes(1);
    });

    it('does not render the mobile project shortcut above the mode switcher', async () => {
        const wrapper = mount(WorkspaceView, {
            props: {
                user: { id: 1, name: '作者', role: 'writer' },
            },
            global: {
                stubs: {
                    AiChatPanel: true,
                    DraftCandidatesPanel: true,
                    KnowledgeSidebar: true,
                    TenChapterGuidePanel: true,
                    WorkflowBoardPanel: true,
                    ProjectOverviewPanel: true,
                    ChapterEditorPanel: true,
                    BookOpen: true,
                    Bot: true,
                    Check: true,
                    FileDown: true,
                    Layers3: true,
                    LayoutDashboard: true,
                    ListChecks: true,
                    LogOut: true,
                    ShieldCheck: true,
                    Sparkles: true,
                    X: true,
                },
            },
        });

        expect(wrapper.find('[data-testid="mobile-project-overview-button"]').exists()).toBe(false);
        expect(wrapper.findAll('.mobile-tab-button')).toHaveLength(5);
    });
});
