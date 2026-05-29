import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useWorkspace } from '../composables/useWorkspace';
import * as aiApi from '../services/aiApi';
import * as projectsApi from '../services/projectsApi';
import * as tenChapterGuideApi from '../services/tenChapterGuideApi';

vi.mock('../services/projectsApi', () => ({
    listProjects: vi.fn(),
    getProject: vi.fn(),
    createProject: vi.fn(),
    updateProject: vi.fn(),
    deleteProject: vi.fn(),
    createWorldItem: vi.fn(),
    updateWorldItem: vi.fn(),
    deleteWorldItem: vi.fn(),
    createStoryNode: vi.fn(),
    createChapter: vi.fn(),
    updateChapter: vi.fn(),
}));

vi.mock('../services/aiApi', () => ({
    runAi: vi.fn(),
    fetchMessages: vi.fn(),
    fetchAiJob: vi.fn(),
    listSelectableModels: vi.fn(),
    acceptCandidate: vi.fn(),
    discardCandidate: vi.fn(),
}));

vi.mock('../services/workflowApi', () => ({
    getWorkflow: vi.fn(),
    updateWorkflowStep: vi.fn(),
    runWorkflowStepAi: vi.fn(),
}));

vi.mock('../services/tenChapterGuideApi', () => ({
    fetchTenChapterGuide: vi.fn(),
    runTenChapterGuideAction: vi.fn(),
}));

function workspacePayload(id, title, messages = []) {
    return {
        project: {
            id,
            title,
            premise: '',
            style_guide: '',
            target_words: 1000000,
            current_words: 0,
        },
        world_items: [],
        story_nodes: [],
        chapters: [],
        draft_candidates: [],
        workflow: {},
        ai_messages: messages,
    };
}

function workspacePayloadWithChapter(id, title, chapter, messages = [], candidates = []) {
    return {
        ...workspacePayload(id, title),
        project: {
            id,
            title,
            premise: '',
            style_guide: '',
            target_words: 1000000,
            current_words: chapter.word_count || 0,
        },
        chapters: [chapter],
        draft_candidates: candidates,
        ai_messages: messages,
    };
}

describe('useWorkspace', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        aiApi.listSelectableModels.mockResolvedValue({
            models: [
                {
                    id: 7,
                    name: 'DeepSeek V3',
                    model: 'deepseek-chat',
                    provider: 'deepseek',
                },
            ],
        });
        tenChapterGuideApi.fetchTenChapterGuide.mockResolvedValue({ guide: null });
    });

    it('clears temporary chat state when selecting a project', async () => {
        projectsApi.getProject.mockResolvedValue(workspacePayload(9, '新项目'));

        const workspace = useWorkspace();
        workspace.aiForm.instruction = '先写一段';

        await workspace.runAi();

        expect(workspace.visibleChatMessages.value[0].content).toContain('当前没有选中小说项目');
        expect(workspace.aiMessage.value).toContain('还没有选中小说项目');

        await workspace.selectProject(9);

        expect(workspace.currentProjectId.value).toBe(9);
        expect(workspace.visibleChatMessages.value).toEqual([]);
        expect(workspace.aiMessage.value).toBe('');
        expect(workspace.statusMessage.value).toBe('');
    });

    it('shows waiting worker message for queued jobs', async () => {
        vi.useFakeTimers();
        projectsApi.getProject.mockResolvedValue(workspacePayload(11, '队列项目'));
        aiApi.runAi.mockResolvedValue({ job_id: 99 });
        aiApi.fetchAiJob
            .mockResolvedValueOnce({
                job: {
                    status: 'queued',
                    phase: 'waiting_worker',
                    phase_message: '等待队列处理',
                    queue_wait_seconds: 12,
                },
                messages: [],
            })
            .mockResolvedValueOnce({
                job: {
                    status: 'failed',
                    error_message: 'AI 队列等待超时，额度已退回。',
                },
                messages: [],
            });

        const workspace = useWorkspace();
        await workspace.selectProject(11);
        workspace.aiForm.instruction = '写一个短回复';
        const runPromise = workspace.runAi();

        await vi.advanceTimersByTimeAsync(700);
        expect(workspace.aiMessage.value).toContain('等待队列处理');

        await vi.advanceTimersByTimeAsync(2000);
        await runPromise;

        expect(workspace.aiMessage.value).toContain('队列等待超时');
        vi.useRealTimers();
    });
    it('loads selectable models and sends selected model_config_id', async () => {
        projectsApi.listProjects.mockResolvedValue({
            projects: [{ id: 12, title: '模型项目' }],
        });
        projectsApi.getProject.mockResolvedValue(workspacePayload(12, '模型项目'));
        aiApi.runAi.mockResolvedValue({ job_id: 100 });
        aiApi.fetchAiJob.mockResolvedValue({
            job: {
                status: 'succeeded',
                consumed_words: 8,
            },
            messages: [],
        });

        const workspace = useWorkspace();
        await workspace.loadProjects();

        expect(workspace.selectableModels.value[0].name).toBe('DeepSeek V3');
        expect(workspace.aiForm.model_config_id).toBe(7);

        workspace.aiForm.instruction = 'write with selected model';
        await workspace.runAi();

        expect(aiApi.runAi).toHaveBeenCalledWith(12, expect.objectContaining({
            model_config_id: 7,
        }));
        expect(aiApi.runAi.mock.calls[0][1]).not.toHaveProperty('model_mode');
    });

    it('binds normal chat runs to the selected chapter by default', async () => {
        projectsApi.getProject.mockResolvedValue(workspacePayloadWithChapter(13, '章节绑定项目', {
            id: 77,
            title: 'Chapter 2',
            content: '',
            summary: '',
            word_count: 0,
        }));
        aiApi.runAi.mockResolvedValue({ job_id: 101 });
        aiApi.fetchAiJob.mockResolvedValue({
            job: {
                status: 'succeeded',
                consumed_words: 8,
            },
            messages: [],
        });

        const workspace = useWorkspace();
        await workspace.selectProject(13);
        workspace.selectedChapterId.value = 77;
        workspace.aiForm.instruction = '修改刚才那版';

        await workspace.runAi();

        expect(aiApi.runAi).toHaveBeenCalledWith(13, expect.objectContaining({
            task_type: 'chat',
            chapter_id: 77,
        }));
    });

    it('resets manual chat back to chat after a guide action changes task type', async () => {
        projectsApi.getProject.mockResolvedValue(workspacePayload(31, '乱世三国'));
        tenChapterGuideApi.runTenChapterGuideAction.mockResolvedValue({
            task_type: 'guide',
            instruction: '这是用户主动触发的十章向导动作。',
            chapter_id: null,
            story_node_id: null,
            bind_selection: false,
        });
        aiApi.runAi.mockResolvedValueOnce({ job_id: 301 }).mockResolvedValueOnce({ job_id: 302 });
        aiApi.fetchAiJob.mockResolvedValue({
            job: {
                status: 'succeeded',
                consumed_words: 8,
            },
            messages: [],
        });

        const workspace = useWorkspace();
        await workspace.selectProject(31);

        await workspace.runTenChapterAction('create_missing_outline');
        expect(aiApi.runAi.mock.calls[0][1]).toMatchObject({ task_type: 'guide' });

        workspace.aiForm.instruction = '继续聊李毅下一章怎么走';
        await workspace.runAi();

        expect(aiApi.runAi.mock.calls[1][1]).toMatchObject({ task_type: 'chat' });
        expect(workspace.aiForm.task_type).toBe('chat');
    });

    it('deletes current project and selects the next available project', async () => {
        projectsApi.listProjects.mockResolvedValue({
            projects: [
                { id: 21, title: '待删除项目' },
                { id: 22, title: '保留项目' },
            ],
        });
        projectsApi.getProject
            .mockResolvedValueOnce(workspacePayload(21, '待删除项目'))
            .mockResolvedValueOnce(workspacePayload(22, '保留项目'));
        projectsApi.deleteProject.mockResolvedValue({ ok: true });

        const workspace = useWorkspace();
        await workspace.loadProjects();

        await workspace.deleteProject(21);

        expect(projectsApi.deleteProject).toHaveBeenCalledWith(21);
        expect(workspace.projects.value.map((project) => project.id)).toEqual([22]);
        expect(workspace.currentProjectId.value).toBe(22);
        expect(workspace.projectData.value.project.title).toBe('保留项目');
        expect(workspace.statusMessage.value).toBe('项目已删除');
    });

    it('switches to writing mode and selects accepted candidate chapter', async () => {
        const pendingMessage = {
            id: 501,
            role: 'assistant',
            content: '候选稿已生成',
            metadata: {
                candidates: [{
                    id: 8,
                    title: 'Chapter 2 Draft',
                    chapter_id: 102,
                    status: 'pending',
                    content: 'Accepted body',
                }],
            },
        };
        const acceptedCandidate = {
            id: 8,
            title: 'Chapter 2 Draft',
            chapter_id: 102,
            status: 'accepted',
            content: 'Accepted body',
        };
        projectsApi.getProject
            .mockResolvedValueOnce(workspacePayload(41, 'Chat Flow', [pendingMessage]))
            .mockResolvedValueOnce(workspacePayloadWithChapter(41, 'Chat Flow', {
                id: 102,
                title: 'Chapter 2',
                content: 'Accepted body',
                summary: 'Accepted summary',
                word_count: 2,
            }, [pendingMessage], [acceptedCandidate]));
        aiApi.acceptCandidate.mockResolvedValue({
            chapter: {
                id: 102,
                title: 'Chapter 2',
                content: 'Accepted body',
                summary: 'Accepted summary',
                word_count: 2,
            },
            candidate: {
                id: 8,
                status: 'accepted',
            },
        });

        const workspace = useWorkspace();
        await workspace.selectProject(41);

        await workspace.acceptCandidate(8, 'replace');

        expect(aiApi.acceptCandidate).toHaveBeenCalledWith(41, 8, 'replace');
        expect(workspace.mode.value).toBe('writing');
        expect(workspace.selectedChapterId.value).toBe(102);
        expect(workspace.chapterForm.content).toBe('Accepted body');
        expect(workspace.statusMessage.value).toContain('已写章节数 1 / 全书 2 字');
        expect(workspace.visibleChatMessages.value[0].metadata.candidates[0].status).toBe('accepted');
    });
});
