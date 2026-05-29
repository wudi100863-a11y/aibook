import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import WorkflowBoardPanel from '../components/workspace/WorkflowBoardPanel.vue';

describe('WorkflowBoardPanel', () => {
    it('renders workflow progress and emits step actions', async () => {
        const wrapper = mount(WorkflowBoardPanel, {
            props: {
                chapter: { id: 1, title: '第二章' },
                workflow: {
                    total: 10,
                    completed: 1,
                    progress: 10,
                    steps: [{
                        step_key: 'three_options',
                        title: '三方案',
                        status: 'suggested',
                        result_summary: '已给出三种写法。',
                        metadata: { position: 3 },
                    }],
                },
            },
        });

        expect(wrapper.text()).toContain('第二章');
        expect(wrapper.text()).toContain('1/10 步完成');
        expect(wrapper.text()).toContain('已给出三种写法。');

        const buttons = wrapper.findAll('button');
        await buttons[0].trigger('click');
        await buttons[1].trigger('click');

        expect(wrapper.emitted('run-ai-step')[0]).toEqual(['three_options']);
        expect(wrapper.emitted('update-step')[0]).toEqual(['three_options', { status: 'confirmed' }]);
    });
});
