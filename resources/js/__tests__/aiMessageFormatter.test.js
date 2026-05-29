import { describe, expect, it } from 'vitest';
import { formatAiMessage } from '../utils/aiMessageFormatter';

describe('formatAiMessage', () => {
    it('turns markdown-heavy AI text into clean Chinese blocks', () => {
        const blocks = formatAiMessage([
            '- 参考 **world**：幽州边地开局',
            '- foreshadow/timeline：尚未成条',
            '',
            '## 写法选项1：白狼山下立寨——边患第一刀（推荐）',
            '**方向**：开篇就让刘壤遇到冲突。',
        ].join('\n'));

        expect(blocks).toEqual([
            { type: 'list', text: '参考 世界：幽州边地开局' },
            { type: 'list', text: '伏笔、时间线：尚未成条' },
            { type: 'heading', text: '选项1：白狼山下立寨：边患第一刀（推荐）' },
            { type: 'paragraph', text: '方向：开篇就让刘壤遇到冲突。' },
        ]);
    });

    it('turns three writing options into selectable cards', () => {
        const blocks = formatAiMessage([
            '选项一：（推荐）',
            '方向：从觉醒仪式开局，主角在圣魂村被迫卷入冲突。',
            '为什么划算：进入门槛最低，读者熟悉，适合长篇升级。',
            '',
            '选项二：',
            '方向：从猎魂森林死亡现场开局。',
            '为什么划算：悬疑感更强，但信息量更大。',
        ].join('\n'));

        expect(blocks).toEqual([
            {
                type: 'choice',
                option: '一',
                title: '选项一',
                recommended: true,
                direction: '从觉醒仪式开局，主角在圣魂村被迫卷入冲突。',
                rationale: '进入门槛最低，读者熟悉，适合长篇升级。',
            },
            {
                type: 'choice',
                option: '二',
                title: '选项二',
                recommended: false,
                direction: '从猎魂森林死亡现场开局。',
                rationale: '悬疑感更强，但信息量更大。',
            },
        ]);
    });

    it('turns numbered directions into selectable cards', () => {
        const blocks = formatAiMessage([
            '评书三国的书胆，通常有几个经典路数，我结合网文爽点和评书传统，给您三个主角设定方向，您看看哪个更对味。',
            '',
            '方向一：穿越成历史名将的“无名兄弟”',
            '主角设定：现代人穿到三国，成了某位著名武将的结拜兄弟或同乡。',
            '为什么划算：读者熟悉名将，进入快，方便写长线升级。',
            '',
            '方向二：从寒门说书人起家',
            '主角设定：主角靠一张嘴游走诸侯之间。',
            '为什么划算：评书味最强，适合智斗和江湖线。',
        ].join('\n'));

        expect(blocks).toEqual([
            {
                type: 'paragraph',
                text: '评书三国的书胆，通常有几个经典路数，我结合网文爽点和评书传统，给您三个主角设定方向，您看看哪个更对味。',
            },
            {
                type: 'choice',
                option: '一',
                title: '方向一',
                recommended: false,
                direction: '穿越成历史名将的“无名兄弟”',
                details: '主角设定：现代人穿到三国，成了某位著名武将的结拜兄弟或同乡。',
                rationale: '读者熟悉名将，进入快，方便写长线升级。',
            },
            {
                type: 'choice',
                option: '二',
                title: '方向二',
                recommended: false,
                direction: '从寒门说书人起家',
                details: '主角设定：主角靠一张嘴游走诸侯之间。',
                rationale: '评书味最强，适合智斗和江湖线。',
            },
        ]);
    });

    it('keeps repeated A/B choices separated by module boundaries', () => {
        const blocks = formatAiMessage([
            '模块一：主角基础设定',
            '给您三个方向：',
            '',
            '选项A',
            '刘瞒，字元朗：保留曹家气质。',
            '',
            '选项B',
            '刘毅，字子望：更像隐忍开局。',
            '',
            '模块二：主角性格设定',
            '接下来决定他怎么做事：',
            '',
            '选项A',
            '沉稳谋定：适合慢热权谋。',
            '',
            '选项B',
            '锋芒外露：适合强冲突开局。',
        ].join('\n'));

        const choiceTitles = blocks
            .filter((block) => block.type === 'choice')
            .map((block) => block.title);

        expect(choiceTitles).toEqual(['选项A', '选项B', '选项A', '选项B']);
        expect(blocks.find((block) => block.text === '模块二：主角性格设定')).toEqual({
            type: 'heading',
            text: '模块二：主角性格设定',
        });
        expect(blocks[2]).toMatchObject({ type: 'choice', title: '选项A' });
        expect(blocks[3]).toMatchObject({ type: 'choice', title: '选项B' });
        expect(blocks[4]).toEqual({ type: 'heading', text: '模块二：主角性格设定' });
    });
});
