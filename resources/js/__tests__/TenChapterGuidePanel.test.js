import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import TenChapterGuidePanel from '../components/workspace/TenChapterGuidePanel.vue';

const guide = {
    target_title: '十章开书',
    current_chapter: { id: 2, title: '第二章' },
    current_index: 2,
    progress: 35,
    next_action: { action: 'draft_current_chapter', label: '生成下一章' },
    stage_reminder: '先确认前十章节奏。',
    chapters: [
        {
            id: 1,
            title: '第一章',
            status: 'confirmed',
            candidates_count: 2,
            workflow_progress: 100,
        },
        {
            id: 2,
            title: '第二章',
            status: 'drafting',
            candidates_count: 1,
            workflow_progress: 40,
        },
    ],
};

describe('TenChapterGuidePanel', () => {
    it('renders progress and next action button', () => {
        const wrapper = mount(TenChapterGuidePanel, {
            props: { guide },
        });

        expect(wrapper.text()).toContain('十章开书');
        expect(wrapper.text()).toContain('35%');
        expect(wrapper.text()).toContain('生成下一章');
        expect(wrapper.text()).toContain('先确认前十章节奏。');
    });

    it('emits run-action when clicking next action', async () => {
        const wrapper = mount(TenChapterGuidePanel, {
            props: { guide },
        });

        await wrapper.get('[data-testid="ten-guide-next-action"]').trigger('click');

        expect(wrapper.emitted('run-action')[0]).toEqual(['draft_current_chapter', { chapterId: 2 }]);
    });

    it('emits select-chapter when clicking a chapter row', async () => {
        const wrapper = mount(TenChapterGuidePanel, {
            props: { guide },
        });

        await wrapper.get('[data-testid="ten-guide-chapter-2"]').trigger('click');

        expect(wrapper.emitted('select-chapter')[0]).toEqual([2]);
    });

    it('renders backend guide payload shape', () => {
        const wrapper = mount(TenChapterGuidePanel, {
            props: {
                guide: {
                    goal: { title: '10章开书向导', target_chapters: 10 },
                    progress: { percent: 20 },
                    current_chapter: { id: 5, index: 5, title: '第五章' },
                    next_action: { action: 'create_missing_outline', label: '制作下一阶段章纲' },
                    stage_reminder: { message: '已经推进到第5章，建议制作下一阶段章纲。' },
                    chapters: [
                        {
                            id: 5,
                            index: 5,
                            title: '第五章',
                            status: 'candidate_ready',
                            pending_candidates_count: 1,
                            workflow_progress: 60,
                        },
                    ],
                },
            },
        });

        expect(wrapper.text()).toContain('10章开书向导');
        expect(wrapper.text()).toContain('20%');
        expect(wrapper.text()).toContain('已经推进到第5章');
        expect(wrapper.text()).toContain('候选待采纳');
        expect(wrapper.text()).toContain('候选稿 1 篇');
    });
});
