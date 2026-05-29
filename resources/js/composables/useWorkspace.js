import { computed, nextTick, reactive, ref, watch } from 'vue';
import * as aiApi from '../services/aiApi';
import * as projectsApi from '../services/projectsApi';
import * as tenChapterGuideApi from '../services/tenChapterGuideApi';
import * as userCenterApi from '../services/userCenterApi';
import * as workflowApi from '../services/workflowApi';
import { workspaceContextSummary } from '../utils/workspace';

const AI_FAILURE_MESSAGE = 'AI 生成失败，额度已退回。请稍后重试或联系管理员。';
const NO_MODEL_MESSAGE = '暂无可用模型，请在后台启用模型。';

function blankProjectForm() {
    return { title: '', premise: '', style_guide: '', target_words: 1000000 };
}

function blankChapterForm() {
    return { title: '', content: '', summary: '' };
}

export function useWorkspace() {
    const projects = ref([]);
    const currentProjectId = ref(null);
    const projectData = ref(null);
    const selectedChapterId = ref(null);
    const selectedNodeId = ref(null);
    const mode = ref('ai');
    const loading = ref(false);
    const aiLoading = ref(false);
    const statusMessage = ref('');
    const aiMessage = ref('');
    const optimisticMessages = ref([]);
    const availableSkills = ref([]);
    const selectableModels = ref([]);
    const tenChapterGuide = ref(null);
    const tenChapterGuideLoading = ref(false);

    const projectForm = reactive(blankProjectForm());
    const chapterForm = reactive(blankChapterForm());
    const aiForm = reactive({ task_type: 'chat', instruction: '', model_config_id: null });

    const selectedChapter = computed(() => {
        return projectData.value?.chapters.find((chapter) => chapter.id === selectedChapterId.value) || null;
    });

    const selectedNode = computed(() => {
        return projectData.value?.story_nodes.find((node) => node.id === selectedNodeId.value) || null;
    });

    const chatMessages = computed(() => projectData.value?.ai_messages || []);
    const visibleChatMessages = computed(() => mergeVisibleMessages(chatMessages.value, optimisticMessages.value));
    const pendingCandidates = computed(() => {
        return (projectData.value?.draft_candidates || []).filter((candidate) => candidate.status === 'pending');
    });
    const selectedWorkflow = computed(() => {
        return selectedChapterId.value ? projectData.value?.workflow?.[selectedChapterId.value] || null : null;
    });
    const workflowProgress = computed(() => selectedWorkflow.value?.progress || 0);
    const blockedWorkflowSteps = computed(() => selectedWorkflow.value?.blocked || []);
    const activeContextParts = computed(() => workspaceContextSummary(projectData.value, selectedChapter.value, selectedNode.value));
    const chatContextParts = computed(() => workspaceContextSummary(projectData.value, null, null));

    watch(selectedChapter, (chapter) => {
        Object.assign(chapterForm, {
            title: chapter?.title || '',
            content: chapter?.content || '',
            summary: chapter?.summary || '',
        });
    }, { immediate: true });

    async function loadProjects() {
        loading.value = true;
        try {
            const data = await projectsApi.listProjects();
            projects.value = data.projects || [];

            if (!currentProjectId.value && projects.value.length) {
                await selectProject(projects.value[0].id);
            }
            await loadSelectableModels();
            await loadAvailableSkills();
        } finally {
            loading.value = false;
        }
    }

    async function loadAvailableSkills() {
        const data = await userCenterApi.listSkills().catch(() => null);
        availableSkills.value = data?.skills || [];
    }

    async function loadSelectableModels() {
        const data = await aiApi.listSelectableModels().catch(() => null);
        selectableModels.value = data?.models || [];

        if (!selectableModels.value.some((model) => model.id === aiForm.model_config_id)) {
            aiForm.model_config_id = selectableModels.value[0]?.id || null;
        }
    }

    async function selectProject(id, options = {}) {
        const previousChapterId = options.keepSelection ? selectedChapterId.value : null;
        const previousNodeId = options.keepSelection ? selectedNodeId.value : null;
        const switchingProject = currentProjectId.value !== id;

        currentProjectId.value = id;
        if (switchingProject) {
            optimisticMessages.value = [];
            aiMessage.value = '';
            statusMessage.value = '';
        }

        const data = await projectsApi.getProject(id);
        projectData.value = syncMessageCandidates(data);

        Object.assign(projectForm, {
            title: data.project.title,
            premise: data.project.premise || '',
            style_guide: data.project.style_guide || '',
            target_words: data.project.target_words || 1000000,
        });

        selectedChapterId.value = previousChapterId && data.chapters.some((chapter) => chapter.id === previousChapterId)
            ? previousChapterId
            : data.chapters[0]?.id || null;

        selectedNodeId.value = previousNodeId && data.story_nodes.some((node) => node.id === previousNodeId)
            ? previousNodeId
            : data.story_nodes[0]?.id || null;

        await loadTenChapterGuide(id);
    }

    async function createProject(payload) {
        const data = await projectsApi.createProject({
            genre: '网文',
            target_words: 1000000,
            ...payload,
        });

        projects.value.unshift(data.project);
        await selectProject(data.project.id);
        statusMessage.value = '新项目已创建';
    }

    async function saveProject() {
        if (!currentProjectId.value) return;

        const data = await projectsApi.updateProject(currentProjectId.value, projectForm);
        projectData.value.project = data.project;

        const found = projects.value.find((project) => project.id === data.project.id);
        if (found) Object.assign(found, data.project);

        statusMessage.value = '项目设置已保存';
        await loadTenChapterGuide();
    }

    async function deleteProject(projectId = currentProjectId.value) {
        if (!projectId) return;

        await projectsApi.deleteProject(projectId);
        projects.value = projects.value.filter((project) => project.id !== projectId);

        if (currentProjectId.value === projectId) {
            currentProjectId.value = null;
            projectData.value = null;
            selectedChapterId.value = null;
            selectedNodeId.value = null;
            optimisticMessages.value = [];
            aiMessage.value = '';
            Object.assign(projectForm, blankProjectForm());

            if (projects.value.length > 0) {
                await selectProject(projects.value[0].id);
            } else {
                tenChapterGuide.value = null;
            }
        }

        statusMessage.value = '项目已删除';
    }

    async function addWorldItem(payload) {
        if (!currentProjectId.value) return;

        await projectsApi.createWorldItem(currentProjectId.value, payload);
        await selectProject(currentProjectId.value, { keepSelection: true });
        statusMessage.value = '资料已加入资料库';
    }

    async function updateWorldItem(itemId, payload) {
        if (!currentProjectId.value || !itemId) return;

        await projectsApi.updateWorldItem(currentProjectId.value, itemId, payload);
        await selectProject(currentProjectId.value, { keepSelection: true });
        statusMessage.value = '资料已更新';
    }

    async function deleteWorldItem(itemId) {
        if (!currentProjectId.value || !itemId) return;

        await projectsApi.deleteWorldItem(currentProjectId.value, itemId);
        await selectProject(currentProjectId.value, { keepSelection: true });
        statusMessage.value = '资料已删除';
    }

    async function addStoryNode(payload) {
        if (!currentProjectId.value) return;

        const data = await projectsApi.createStoryNode(currentProjectId.value, payload);
        await selectProject(currentProjectId.value, { keepSelection: true });
        selectedNodeId.value = data.node?.id || selectedNodeId.value;
        statusMessage.value = '目录节点已创建';
    }

    async function addChapter(payload) {
        if (!currentProjectId.value) return;

        const data = await projectsApi.createChapter(currentProjectId.value, {
            story_node_id: selectedNodeId.value,
            ...payload,
        });
        await selectProject(currentProjectId.value, { keepSelection: true });
        selectedChapterId.value = data.chapter.id;
        statusMessage.value = '章节已创建';
    }

    async function saveChapter() {
        if (!currentProjectId.value || !selectedChapterId.value) return;

        await projectsApi.updateChapter(currentProjectId.value, selectedChapterId.value, chapterForm);
        await selectProject(currentProjectId.value, { keepSelection: true });
        statusMessage.value = '章节已保存';
    }

    async function runAi(options = {}) {
        const instruction = aiForm.instruction.trim();
        if (aiLoading.value) {
            aiMessage.value = '上一条消息还在处理，请等它结束后再发送。';
            return;
        }

        if (!instruction) {
            aiMessage.value = '请输入内容后再发送。';
            return;
        }

        if (!currentProjectId.value) {
            aiMessage.value = '还没有选中小说项目，先创建或切换一个项目。';
            optimisticMessages.value = [failureMessage('这条消息没有发出去：当前没有选中小说项目。')];
            return;
        }

        if (!aiForm.model_config_id) {
            await loadSelectableModels();
        }

        if (!aiForm.model_config_id) {
            aiMessage.value = NO_MODEL_MESSAGE;
            optimisticMessages.value = [failureMessage(NO_MODEL_MESSAGE)];
            return;
        }

        const requestProjectId = currentProjectId.value;
        const activeSkillIds = extractSkillIds(instruction);
        aiLoading.value = true;
        aiMessage.value = '';
        aiForm.instruction = '';
        optimisticMessages.value = [{
            role: 'user',
            content: instruction,
            id: `local-${Date.now()}`,
        }];

        await nextTick();

        try {
            const taskType = options.taskType || 'chat';
            const bindSelection = shouldBindAiToSelection(taskType, options.bindSelection ?? null);
            const data = await aiApi.runAi(requestProjectId, {
                task_type: taskType,
                instruction,
                chapter_id: bindSelection ? options.chapterId ?? selectedChapterId.value : null,
                story_node_id: bindSelection ? options.storyNodeId ?? selectedNodeId.value : null,
                skill_ids: activeSkillIds,
                model_config_id: aiForm.model_config_id,
            });

            if (currentProjectId.value !== requestProjectId) {
                return;
            }

            aiMessage.value = 'AI 任务已提交，等待队列处理...';
            await pollAiJob(data.job_id, requestProjectId, instruction);
            await selectProject(requestProjectId, { keepSelection: true });
            aiForm.task_type = 'chat';
        } catch (error) {
            if (currentProjectId.value !== requestProjectId) {
                return;
            }

            const message = userFacingRequestError(error);
            optimisticMessages.value = [
                {
                    role: 'user',
                    content: instruction,
                    id: `local-user-${Date.now()}`,
                },
                failureMessage(message),
            ];
            aiMessage.value = message;
            aiForm.instruction = instruction;
        } finally {
            if (aiMessage.value && !optimisticMessages.value.some((message) => message.metadata?.status === 'failed')) {
                optimisticMessages.value = [];
            }
            aiLoading.value = false;
        }
    }

    async function pollAiJob(jobId, projectId, instruction) {
        if (!jobId) {
            throw new Error('AI 任务创建失败，没有返回任务编号。');
        }

        for (let attempt = 0; attempt < 80; attempt += 1) {
            await delay(attempt === 0 ? 700 : 2000);
            if (currentProjectId.value !== projectId) return;

            const data = await aiApi.fetchAiJob(jobId);
            const job = data.job || {};
            if (data.messages) {
                projectData.value.ai_messages = data.messages;
            }

            if (job.status === 'queued') {
                aiMessage.value = phaseMessage(job);
                continue;
            }

            if (job.status === 'running') {
                aiMessage.value = phaseMessage(job);
                continue;
            }

            if (job.status === 'succeeded') {
                optimisticMessages.value = [];
            aiMessage.value = job.consumed_words
                ? `AI 已回复，本次消耗 ${job.consumed_words} 字额度`
                : 'AI 已回复';
                await loadTenChapterGuide(projectId);
                return;
            }

            if (job.status === 'failed') {
                const visibleError = job.error_message || AI_FAILURE_MESSAGE;
                optimisticMessages.value = [
                    { role: 'user', content: instruction, id: `local-user-${Date.now()}` },
                    failureMessage(visibleError),
                ];
                aiMessage.value = visibleError;
                aiForm.instruction = instruction;
                return;
            }
        }

        throw new Error('AI 任务还在后台执行，请稍后刷新消息记录。');
    }

    function phaseMessage(job) {
        if (job.phase_message) {
            const suffix = job.queue_wait_seconds >= 10 && job.status === 'queued'
                ? `，已等待 ${Math.round(job.queue_wait_seconds)} 秒`
                : '';

            return `${job.phase_message}${suffix}`;
        }

        if (job.status === 'queued') {
            return (job.queue_wait_seconds || 0) >= 10
                ? `等待队列处理，已等待 ${Math.round(job.queue_wait_seconds)} 秒`
                : '等待队列处理';
        }

        return 'AI 正在生成...';
    }

    function mergeVisibleMessages(persistedMessages, localMessages) {
        const persistedIds = new Set(persistedMessages.map((message) => message.id));
        return [
            ...persistedMessages,
            ...localMessages.filter((message) => {
                if (persistedIds.has(message.id)) return false;
                return !persistedMessages.some((persisted) => {
                    return persisted.role === message.role && persisted.content === message.content;
                });
            }),
        ];
    }

    function syncMessageCandidates(data) {
        const candidates = data?.draft_candidates || [];
        const candidateById = new Map(candidates.map((candidate) => [Number(candidate.id), candidate]));

        return {
            ...data,
            ai_messages: (data?.ai_messages || []).map((message) => {
                const messageCandidates = message.metadata?.candidates || [];
                if (messageCandidates.length === 0) return message;

                return {
                    ...message,
                    metadata: {
                        ...(message.metadata || {}),
                        candidates: messageCandidates.map((candidate) => ({
                            ...candidate,
                            ...(candidateById.get(Number(candidate.id)) || {}),
                        })),
                    },
                };
            }),
        };
    }

    function lastPersistedMessageId() {
        return Math.max(0, ...chatMessages.value.map((message) => Number(message.id) || 0));
    }

    async function recoverPersistedAiReply(afterMessageId, options = {}) {
        const projectId = options.projectId ?? currentProjectId.value;
        if (!projectId) return false;

        const attempts = options.attempts ?? 6;
        const intervalMs = options.intervalMs ?? 2500;
        const initialDelayMs = options.initialDelayMs ?? 0;
        const shouldStop = options.shouldStop || (() => false);

        if (initialDelayMs > 0) {
            await delay(initialDelayMs);
        }

        for (let attempt = 0; attempt < attempts; attempt += 1) {
            if (shouldStop()) return false;

            if (attempt > 0) {
                await delay(intervalMs);
                if (shouldStop()) return false;
            }

            if (currentProjectId.value !== projectId) return false;

            const data = await aiApi.fetchMessages(projectId).catch(() => null);
            const messages = data?.messages || [];
            if (messages.length === 0) continue;

            if (!projectData.value) {
                projectData.value = { ai_messages: messages };
            } else {
                projectData.value.ai_messages = messages;
            }

            const hasNewAssistantReply = messages.some((message) => {
                return message.role === 'assistant' && (Number(message.id) || 0) > afterMessageId;
            });

            if (hasNewAssistantReply) return true;
        }

        return false;
    }

    function delay(ms) {
        return new Promise((resolve) => {
            setTimeout(resolve, ms);
        });
    }

    async function refreshWorkflow(chapterId = selectedChapterId.value) {
        if (!currentProjectId.value || !chapterId) return;

        const data = await workflowApi.getWorkflow(currentProjectId.value, chapterId);
        projectData.value.workflow = {
            ...(projectData.value.workflow || {}),
            [chapterId]: data.workflow,
        };
        await loadTenChapterGuide();
    }

    async function updateWorkflowStep(stepKey, payload) {
        if (!currentProjectId.value || !selectedChapterId.value) return;

        const data = await workflowApi.updateWorkflowStep(currentProjectId.value, selectedChapterId.value, stepKey, payload);
        projectData.value.workflow = {
            ...(projectData.value.workflow || {}),
            [selectedChapterId.value]: data.workflow,
        };
        statusMessage.value = '流程状态已更新';
        await loadTenChapterGuide();
    }

    async function runWorkflowStepAi(stepKey) {
        if (!currentProjectId.value || !selectedChapterId.value) return;

        const data = await workflowApi.runWorkflowStepAi(currentProjectId.value, selectedChapterId.value, stepKey);
        aiForm.task_type = data.task_type || 'chat';
        aiForm.instruction = data.instruction;
        mode.value = 'ai';
        await runAi({
            taskType: data.task_type || 'chat',
            chapterId: data.chapter_id,
            storyNodeId: data.story_node_id,
            bindSelection: true,
        });
        await refreshWorkflow(selectedChapterId.value);
        await loadTenChapterGuide();
    }

    async function loadTenChapterGuide(projectId = currentProjectId.value) {
        if (!projectId) {
            tenChapterGuide.value = null;
            return;
        }

        tenChapterGuideLoading.value = true;
        try {
            const data = await tenChapterGuideApi.fetchTenChapterGuide(projectId);
            if (currentProjectId.value === projectId) {
                tenChapterGuide.value = data.guide || data;
            }
        } catch (error) {
            if (currentProjectId.value === projectId) {
                tenChapterGuide.value = null;
            }
        } finally {
            if (currentProjectId.value === projectId) {
                tenChapterGuideLoading.value = false;
            }
        }
    }

    async function runTenChapterAction(action, payload = {}) {
        if (!currentProjectId.value) return;

        const fallbackChapterId = selectedChapterId.value || tenChapterGuide.value?.current_chapter?.id || null;
        const data = await tenChapterGuideApi.runTenChapterGuideAction(currentProjectId.value, {
            action,
            chapter_id: payload.chapterId || fallbackChapterId,
        });

        aiForm.task_type = data.task_type || 'chat';
        aiForm.instruction = data.instruction || '';
        mode.value = 'ai';

        if (data.chapter_id) {
            selectedChapterId.value = data.chapter_id;
        }
        if (data.story_node_id) {
            selectedNodeId.value = data.story_node_id;
        }

        await runAi({
            taskType: data.task_type || 'chat',
            chapterId: data.chapter_id,
            storyNodeId: data.story_node_id,
            bindSelection: data.bind_selection ?? true,
        });
        await loadTenChapterGuide();
    }

    function failureMessage(content) {
        return {
            role: 'assistant',
            content,
            id: `local-error-${Date.now()}`,
            metadata: { status: 'failed' },
        };
    }

    function userFacingRequestError(error) {
        const message = error.message || '请求失败，请稍后重试';
        const keepDetails = ['额度', 'Skill', '登录', '权限', '项目', '章节', '邀请码'];

        if (keepDetails.some((keyword) => message.includes(keyword))) {
            return message;
        }

        return AI_FAILURE_MESSAGE;
    }

    function shouldBindAiToSelection(taskType = 'chat', override = null) {
        if (override !== null) return override;

        return Boolean(selectedChapterId.value || selectedNodeId.value);
    }

    function extractSkillIds(instruction) {
        if (!instruction.includes('@')) return [];

        return availableSkills.value
            .filter((skill) => instruction.includes(`@${skill.name}`))
            .filter((skill) => skill.owned)
            .map((skill) => skill.id);
    }

    async function acceptCandidate(candidateId, acceptMode = 'append') {
        if (!currentProjectId.value) return;

        const data = await aiApi.acceptCandidate(currentProjectId.value, candidateId, acceptMode);
        await selectProject(currentProjectId.value, { keepSelection: true });
        selectedChapterId.value = data.chapter?.id || selectedChapterId.value;
        mode.value = 'writing';
        statusMessage.value = acceptedCandidateMessage(acceptMode);
        await loadTenChapterGuide();
    }

    function acceptedCandidateMessage(acceptMode) {
        const action = acceptMode === 'replace' ? '候选稿已替换正文' : '候选稿已追加到正文';
        const chapterCount = projectData.value?.chapters?.filter((chapter) => Number(chapter.word_count || 0) > 0).length || 0;
        const totalWords = Number(projectData.value?.project?.current_words || 0);

        return `${action}，已写章节数 ${chapterCount} / 全书 ${totalWords} 字`;
    }

    async function discardCandidate(candidateId) {
        if (!currentProjectId.value) return;

        await aiApi.discardCandidate(currentProjectId.value, candidateId);
        await selectProject(currentProjectId.value, { keepSelection: true });
        statusMessage.value = '候选稿已丢弃';
        await loadTenChapterGuide();
    }

    function switchMode(nextMode) {
        mode.value = nextMode;
    }

    return {
        projects,
        currentProjectId,
        projectData,
        selectedChapterId,
        selectedNodeId,
        selectedChapter,
        selectedNode,
        chatMessages,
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
        loading,
        aiLoading,
        statusMessage,
        aiMessage,
        projectForm,
        chapterForm,
        aiForm,
        loadProjects,
        loadAvailableSkills,
        loadSelectableModels,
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
        refreshWorkflow,
        updateWorkflowStep,
        runWorkflowStepAi,
        loadTenChapterGuide,
        runTenChapterAction,
        runAi,
        acceptCandidate,
        discardCandidate,
        switchMode,
    };
}
