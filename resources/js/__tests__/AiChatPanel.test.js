import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import AiChatPanel from '../components/workspace/AiChatPanel.vue';

describe('AiChatPanel', () => {
    it('renders AI writing options as clickable choice cards', async () => {
        const aiForm = { instruction: '', model_config_id: 1 };
        const wrapper = mount(AiChatPanel, {
            global: {
                stubs: {
                    Send: true,
                },
            },
            props: {
                aiForm,
                selectableModels: [{ id: 1, name: 'DeepSeek V3' }],
                messages: [{
                    id: 1,
                    role: 'assistant',
                    content: [
                        '选项一：（推荐）',
                        '方向：从觉醒仪式开局，主角被迫卷入冲突。',
                        '为什么划算：读者进入门槛最低。',
                        '',
                        '选项二：',
                        '方向：从猎魂森林死亡现场开局。',
                        '为什么划算：悬疑感更强。',
                    ].join('\n'),
                }],
            },
        });

        const choiceCards = wrapper.findAll('.ai-choice-card');
        expect(choiceCards).toHaveLength(2);
        expect(wrapper.text()).toContain('选择这个方案');

        await choiceCards[0].trigger('click');
        expect(aiForm.instruction).toBe('我确认采用选项一。请直接生成候选稿，不要再次给方案，也不要直接写入正式正文。');
    });

    it('renders draft candidates inside the chat timeline with confirmation actions', async () => {
        const aiForm = { instruction: '', model_config_id: 1 };
        const wrapper = mount(AiChatPanel, {
            global: {
                stubs: {
                    Send: true,
                },
            },
            props: {
                aiForm,
                selectableModels: [{ id: 1, name: 'DeepSeek V3' }],
                messages: [{
                    id: 2,
                    role: 'assistant',
                    content: '已生成候选稿，请确认是否写入正文。',
                    metadata: {
                        candidates: [{
                            id: 8,
                            title: '第一章候选',
                            chapter_title: '第一章',
                            word_count: 6,
                            content: '正文内容预览。',
                            status: 'pending',
                        }],
                    },
                }],
            },
        });

        expect(wrapper.text()).toContain('第一章候选');
        expect(wrapper.text()).toContain('正文内容预览。');
        expect(wrapper.text()).toContain('追加到正文');

        await wrapper.find('[data-testid="chat-candidate-append"]').trigger('click');
        expect(wrapper.emitted('accept-candidate')[0]).toEqual([{ id: 8, mode: 'append' }]);

        await wrapper.find('[data-testid="chat-candidate-discard"]').trigger('click');
        expect(wrapper.emitted('discard-candidate')[0]).toEqual([8]);
    });

    it('renders task sheet and knowledge suggestion cards inside chat', () => {
        const aiForm = { instruction: '', model_config_id: 1 };
        const wrapper = mount(AiChatPanel, {
            global: {
                stubs: {
                    Send: true,
                },
            },
            props: {
                aiForm,
                selectableModels: [{ id: 1, name: 'DeepSeek V3' }],
                messages: [{
                    id: 3,
                    role: 'assistant',
                    content: '先确认任务单，再生成正文候选稿。',
                    metadata: {
                        candidates: [{
                            id: 9,
                            title: 'Chapter 2 Draft',
                            chapter_title: 'Chapter 2',
                            word_count: 12,
                            content: '正文候选稿',
                            status: 'pending',
                            task_sheet: {
                                goal: '让主角进入霜港。',
                                characters: ['Lin', 'Mira'],
                                must_happen: ['发现失踪船队线索'],
                                forbidden: ['不要新增第二个主角'],
                                pace: '快节奏悬疑',
                                foreshadow: ['黑色潮汐'],
                                ending_state: '主角决定夜探码头',
                            },
                        }],
                        workspace_actions: [{
                            type: 'knowledge_update_suggestion',
                            label: 'Mira saved Lin before the chapter began.',
                        }],
                    },
                }],
            },
        });

        expect(wrapper.text()).toContain('章节任务单');
        expect(wrapper.text()).toContain('让主角进入霜港。');
        expect(wrapper.text()).toContain('不要新增第二个主角');
        expect(wrapper.text()).toContain('资料更新建议');
        expect(wrapper.text()).toContain('Mira saved Lin before the chapter began.');
    });
});
