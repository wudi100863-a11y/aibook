const labelMap = {
    setting: '写作圣经',
    bible: '写作圣经',
    style: '风格',
    world: '世界',
    worldview: '世界',
    character: '人物',
    person: '人物',
    role: '人物',
    foreshadow: '伏笔',
    clue: '伏笔',
    timeline: '时间线',
    event: '时间线',
    note: '笔记',
};

export function formatAiMessage(content = '') {
    const normalized = normalizeText(content);
    const lines = normalized.split('\n').map((line) => line.trim()).filter(Boolean);
    const choiceBlocks = parseChoiceBlocks(lines);

    if (choiceBlocks) {
        return choiceBlocks.length ? choiceBlocks : [{ type: 'paragraph', text: '贾维斯暂时没有返回内容。' }];
    }

    const blocks = lines.map(formatLine);

    return blocks.length ? blocks : [{ type: 'paragraph', text: '贾维斯暂时没有返回内容。' }];
}

function formatLine(line) {
    if (/^[-*_]{3,}$/.test(line)) {
        return { type: 'divider' };
    }

    const heading = parseHeading(line);
    if (heading) {
        return heading;
    }

    const listItem = parseListItem(line);
    if (listItem) {
        return listItem;
    }

    return { type: 'paragraph', text: cleanupInline(line) };
}

function normalizeText(content) {
    return String(content)
        .replace(/\r\n?/g, '\n')
        .replace(/```[\s\S]*?```/g, '')
        .replace(/\*\*([^*]+)\*\*/g, '$1')
        .replace(/`([^`]+)`/g, '$1')
        .replace(/[ \t]+$/gm, '')
        .trim();
}

function parseHeading(line) {
    const markdown = line.match(/^#{1,4}\s*(.+)$/);
    if (markdown) {
        return parseHeading(markdown[1]) || { type: 'heading', text: cleanupInline(markdown[1]) };
    }

    if (isSectionHeading(line)) {
        return { type: 'heading', text: cleanupInline(line) };
    }

    const option = line.match(/^(?:写法)?选项\s*([一二三四五六七八九十\dA-C])\s*[：:、.-]?\s*(.+)$/i);
    if (option) {
        return {
            type: 'heading',
            text: `选项${option[1]}：${cleanupInline(option[2])}`,
        };
    }

    return null;
}

function isSectionHeading(line) {
    const value = cleanupInline(line);

    return /^(模块|问题|阶段|步骤|第[一二三四五六七八九十\d]+问|第[一二三四五六七八九十\d]+步)\s*[一二三四五六七八九十\dA-C]*\s*[：:]/.test(value);
}

function parseChoiceBlocks(lines) {
    const blocks = [];
    let choiceCount = 0;
    let index = 0;

    while (index < lines.length) {
        const title = parseChoiceTitle(lines[index]);

        if (!title) {
            blocks.push(formatLine(lines[index]));
            index += 1;
            continue;
        }

        const choice = {
            type: 'choice',
            option: title.option,
            title: `${title.kind}${title.option}`,
            recommended: title.recommended,
        };
        const details = [];

        if (title.detail) {
            choice.direction = title.detail;
        }

        index += 1;

        while (index < lines.length && !parseChoiceTitle(lines[index]) && !isChoiceGroupBoundary(lines[index])) {
            const line = cleanupInline(lines[index]);
            const field = parseChoiceField(line);

            if (/推荐/.test(line)) {
                choice.recommended = true;
            }

            if (field?.type === 'direction') {
                choice.direction = field.text;
            } else if (field?.type === 'details') {
                details.push(`${field.label}：${field.text}`);
            } else if (field?.type === 'rationale') {
                choice.rationale = field.text;
            } else if (line && !/^[-*_]{3,}$/.test(line)) {
                details.push(line);
            }

            index += 1;
        }

        if (!choice.rationale && details.length) {
            choice.rationale = details.join(' ');
        } else if (details.length) {
            choice.details = details.join(' ');
        }

        blocks.push(choice);
        choiceCount += 1;
    }

    return choiceCount >= 2 ? blocks : null;
}

function isChoiceGroupBoundary(line) {
    const value = cleanupInline(line);

    if (!value) return false;

    return /^(模块|问题|阶段|步骤|第[一二三四五六七八九十\d]+问|第[一二三四五六七八九十\d]+步|接下来|下面|然后|再来|继续确认|下一项|下一个)\s*[一二三四五六七八九十\dA-C]*\s*[：:]/.test(value)
        || /^(现在|先|我们|您已经|你已经).*(确认|决定|进入|来看|需要).*[：:]?$/.test(value)
        || /^(给您|给你|我给).*(方向|方案|选择)\s*[：:]?$/.test(value);
}

function parseChoiceTitle(line) {
    const cleanLine = cleanupInline(line)
        .replace(/^#{1,4}\s*/, '')
        .replace(/^(?:[-*•·]\s*|[A-Ca-c]\.\s*|[一二三四五六七八九十\d]+[、.]\s*)/, '')
        .trim();
    const match = cleanLine.match(/^(?:写法)?(选项|方案|选择|方向|路线|路数|写法|主角方向|设定方向)\s*([一二三四五六七八九十\dA-C])\s*[：:、.-]?\s*(.*)$/i);

    if (!match) return null;

    const detail = cleanupInline(match[3] || '')
        .replace(/[（(]\s*推荐\s*[）)]/g, '')
        .replace(/^推荐[：:]?/, '')
        .trim();

    return {
        kind: normalizeChoiceKind(match[1]),
        option: match[2],
        recommended: /推荐/.test(cleanLine),
        detail,
    };
}

function normalizeChoiceKind(kind) {
    if (/方向/.test(kind)) return '方向';
    if (/路线|路数/.test(kind)) return '路线';
    if (/方案/.test(kind)) return '方案';
    if (/写法/.test(kind)) return '写法';
    if (/选择/.test(kind)) return '选择';

    return '选项';
}

function parseChoiceField(line) {
    const direction = line.match(/^(?:方向|写法|方案|路线|思路|内容|开局)\s*[：:]\s*(.+)$/);
    if (direction) {
        return { type: 'direction', text: cleanupInline(direction[1]) };
    }

    const detail = line.match(/^(主角设定|人物设定|核心设定|世界设定|冲突设定|卖点)\s*[：:]\s*(.+)$/);
    if (detail) {
        return { type: 'details', label: cleanupInline(detail[1]), text: cleanupInline(detail[2]) };
    }

    const rationale = line.match(/^(?:为什么(?:划算|推荐|这样写)|推荐理由|选择理由|优势|取舍|适合原因)\s*[：:]\s*(.+)$/);
    if (rationale) {
        return { type: 'rationale', text: cleanupInline(rationale[1]) };
    }

    return null;
}

function parseListItem(line) {
    const match = line.match(/^(?:[-*•·]\s*|[A-Ca-c]\.\s*|[一二三四五六七八九十\d]+[、.]\s*)(.+)$/);
    if (!match) return null;

    return { type: 'list', text: cleanupInline(match[1]) };
}

function cleanupInline(text) {
    let value = String(text)
        .replace(/\*\*([^*]+)\*\*/g, '$1')
        .replace(/`([^`]+)`/g, '$1')
        .replace(/\s*[-—]{2,}\s*/g, '：')
        .replace(/\s*\/\s*/g, '、')
        .replace(/\s+/g, ' ')
        .trim();

    value = value.replace(/\b(setting|bible|style|world|worldview|character|person|role|foreshadow|clue|timeline|event|note)\b/gi, (label) => {
        return labelMap[label.toLowerCase()] || label;
    });

    return value;
}
