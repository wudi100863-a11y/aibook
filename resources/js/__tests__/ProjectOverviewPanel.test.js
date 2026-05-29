import { mount } from '@vue/test-utils';
import { reactive } from 'vue';
import { describe, expect, it } from 'vitest';
import ProjectOverviewPanel from '../components/workspace/ProjectOverviewPanel.vue';

describe('ProjectOverviewPanel', () => {
    function mountPanel() {
        return mount(ProjectOverviewPanel, {
            props: {
                projectData: {
                    project: {
                        id: 7,
                        title: '星河长夜',
                        premise: '失忆舰长在边境星港重组旧部。',
                        style_guide: '冷峻、克制、强节奏。',
                        current_words: 25000,
                        target_words: 100000,
                    },
                    chapters: [{ id: 1 }, { id: 2 }],
                    world_items: [{ id: 1 }, { id: 2 }, { id: 3 }],
                    draft_candidates: [{ id: 1, status: 'pending' }, { id: 2, status: 'accepted' }],
                },
                projectForm: reactive({
                    title: '星河长夜',
                    premise: '失忆舰长在边境星港重组旧部。',
                    style_guide: '冷峻、克制、强节奏。',
                    target_words: 100000,
                }),
            },
            global: {
                stubs: {
                    FileDown: true,
                    LayoutDashboard: true,
                },
            },
        });
    }

    it('renders editable project fields, progress metrics, and export links', () => {
        const wrapper = mountPanel();

        expect(wrapper.text()).toContain('项目总览');
        expect(wrapper.get('[data-testid="project-overview-title"]').element.value).toBe('星河长夜');
        expect(wrapper.get('[data-testid="project-overview-premise"]').element.value).toBe('失忆舰长在边境星港重组旧部。');
        expect(wrapper.get('[data-testid="project-overview-style-guide"]').element.value).toBe('冷峻、克制、强节奏。');
        expect(wrapper.text()).toContain('25,000 / 100,000 字');
        expect(wrapper.text()).toContain('章节');
        expect(wrapper.text()).toContain('2');
        expect(wrapper.text()).toContain('资料');
        expect(wrapper.text()).toContain('3');
        expect(wrapper.text()).toContain('待处理候选');
        expect(wrapper.text()).toContain('1');
        expect(wrapper.get('a[href="/api/projects/7/export/txt"]').text()).toContain('TXT');
        expect(wrapper.get('a[href="/api/projects/7/export/md"]').text()).toContain('Markdown');
    });

    it('emits save-project when the editable form is submitted', async () => {
        const wrapper = mountPanel();

        await wrapper.get('[data-testid="project-overview-title"]').setValue('星河长夜·修订版');
        await wrapper.get('[data-testid="project-overview-form"]').trigger('submit');

        expect(wrapper.emitted('save-project')).toHaveLength(1);
    });
});
