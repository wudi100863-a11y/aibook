import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import DraftCandidatesPanel from '../components/workspace/DraftCandidatesPanel.vue';

describe('DraftCandidatesPanel', () => {
    it('emits append directly and confirms replace or discard', async () => {
        const wrapper = mount(DraftCandidatesPanel, {
            global: {
                stubs: {
                    Check: true,
                },
            },
            props: {
                candidates: [{
                    id: 8,
                    title: '正文候选',
                    task_type: 'draft',
                    status: 'pending',
                    content: '林夜踏入旧城。',
                }],
                contextParts: ['星河长夜', '第一章'],
            },
        });

        const buttons = wrapper.findAll('button');
        await buttons[0].trigger('click');
        await buttons[1].trigger('click');

        expect(wrapper.emitted('accept-candidate')[0]).toEqual([{ id: 8, mode: 'append' }]);
        expect(wrapper.text()).toContain('确认替换正文？');

        await wrapper.findAll('button').at(-1).trigger('click');
        expect(wrapper.emitted('accept-candidate')[1]).toEqual([{ id: 8, mode: 'replace' }]);

        await wrapper.findAll('button')[2].trigger('click');
        expect(wrapper.text()).toContain('确认丢弃候选稿？');

        await wrapper.findAll('button').at(-1).trigger('click');
        expect(wrapper.emitted('discard-candidate')[0]).toEqual([8]);
    });
});
