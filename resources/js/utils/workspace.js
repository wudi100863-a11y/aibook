export const itemTypeOptions = [
    { value: 'setting', label: '写作圣经', group: '写作圣经' },
    { value: 'character', label: '人物', group: '人物' },
    { value: 'world', label: '世界', group: '世界 / 体系' },
    { value: 'foreshadow', label: '伏笔', group: '伏笔' },
    { value: 'timeline', label: '时间线', group: '时间线' },
    { value: 'note', label: '临时备忘', group: '临时备忘' },
];

export const storyNodeOptions = [
    { value: 'volume', label: '卷' },
    { value: 'part', label: '篇' },
    { value: 'chapter', label: '章' },
    { value: 'beat', label: '节拍' },
];

export function typeLabel(type) {
    return itemTypeOptions.find((item) => item.value === type)?.label || type;
}

export function nodeLabel(type) {
    return storyNodeOptions.find((node) => node.value === type)?.label || type;
}

export function actionLabel(type) {
    return {
        create_world_item: '资料',
        update_world_item: '资料更新',
        create_story_node: '结构',
        create_chapter: '章节',
        update_chapter: '章节更新',
        create_candidate: '候选稿',
    }[type] || type;
}

export function formatNumber(value) {
    return new Intl.NumberFormat('zh-CN').format(Number(value || 0));
}

export function progressPercent(project) {
    if (!project?.target_words) return 0;
    return Math.min(100, Math.round((project.current_words / project.target_words) * 100));
}

export function nodeDepth(node, nodes = []) {
    let depth = 0;
    let parentId = node?.parent_id;

    while (parentId && depth < 6) {
        const parent = nodes.find((item) => item.id === parentId);
        if (!parent) break;
        depth += 1;
        parentId = parent.parent_id;
    }

    return depth;
}

export function groupKnowledgeItems(items = []) {
    const groups = itemTypeOptions.map((option) => ({
        ...option,
        items: [],
    }));

    for (const item of items) {
        const group = groups.find((entry) => entry.value === item.type) || groups[groups.length - 1];
        group.items.push(item);
    }

    return groups;
}

export function filterKnowledgeItems(items = [], query = '') {
    const keyword = query.trim().toLowerCase();
    if (!keyword) return items;

    return items.filter((item) => {
        return `${item.name || ''} ${item.summary || ''}`.toLowerCase().includes(keyword);
    });
}

export function relatedKnowledgeItems(chapter, items = []) {
    if (!chapter) return items.slice(0, 5);

    const source = `${chapter.title || ''} ${chapter.summary || ''} ${chapter.content || ''}`.toLowerCase();
    const related = items.filter((item) => item.name && source.includes(item.name.toLowerCase()));

    return (related.length ? related : items.slice(0, 5)).slice(0, 8);
}

export function workspaceContextSummary(projectData, selectedChapter, selectedNode) {
    const items = projectData?.world_items || [];
    const counts = {
        characters: items.filter((item) => item.type === 'character').length,
        foreshadows: items.filter((item) => item.type === 'foreshadow').length,
        timelines: items.filter((item) => item.type === 'timeline').length,
    };

    return [
        projectData?.project?.title,
        selectedNode?.title,
        selectedChapter?.title,
        counts.characters ? `人物 ${counts.characters}` : null,
        counts.foreshadows ? `伏笔 ${counts.foreshadows}` : null,
        counts.timelines ? `时间线 ${counts.timelines}` : null,
    ].filter(Boolean);
}
