import { describe, expect, it } from 'vitest';
import { filterKnowledgeItems, groupKnowledgeItems, relatedKnowledgeItems } from '../utils/workspace';

describe('workspace utils', () => {
    const items = [
        { id: 1, type: 'character', name: '林夜', summary: '主角' },
        { id: 2, type: 'foreshadow', name: '断剑', summary: '第十二章埋下' },
        { id: 3, type: 'timeline', name: '雨夜', summary: '时间线节点' },
    ];

    it('groups knowledge items by writing categories', () => {
        const groups = groupKnowledgeItems(items);

        expect(groups.find((group) => group.value === 'character').items).toHaveLength(1);
        expect(groups.find((group) => group.value === 'foreshadow').items[0].name).toBe('断剑');
    });

    it('filters knowledge items by name and summary', () => {
        expect(filterKnowledgeItems(items, '断剑')).toHaveLength(1);
        expect(filterKnowledgeItems(items, '时间线')[0].name).toBe('雨夜');
    });

    it('prefers chapter-related knowledge when possible', () => {
        const related = relatedKnowledgeItems({ title: '旧城重逢', summary: '林夜握住断剑。', content: '' }, items);

        expect(related.map((item) => item.name)).toContain('断剑');
    });
});
