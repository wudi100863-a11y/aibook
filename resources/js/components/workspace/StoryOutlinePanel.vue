<template>
    <div class="space-y-1">
        <button
            v-for="node in nodes"
            :key="node.id"
            class="outline-row"
            :class="selectedNodeId === node.id ? 'outline-row-active' : ''"
            :style="{ paddingLeft: `${10 + nodeDepth(node, nodes) * 16}px` }"
            @click="$emit('select-node', node.id)"
        >
            <span class="node-pill">{{ nodeLabel(node.type) }}</span>
            <span class="min-w-0 flex-1 truncate">{{ node.title }}</span>
        </button>

        <button
            v-for="chapter in unlinkedChapters"
            :key="`chapter-${chapter.id}`"
            class="outline-row"
            :class="selectedChapterId === chapter.id ? 'outline-row-active' : ''"
            @click="$emit('select-chapter', chapter.id)"
        >
            <span class="node-pill">正文</span>
            <span class="min-w-0 flex-1 truncate">{{ chapter.title }}</span>
            <span class="text-xs text-[var(--studio-muted)]">{{ chapter.word_count }} 字</span>
        </button>

        <p v-if="nodes.length === 0 && unlinkedChapters.length === 0" class="empty-note">
            还没有目录结构。可以手动新建，也可以在 AI 对话里说“帮我拆第一卷目录”。
        </p>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { nodeDepth, nodeLabel } from '../../utils/workspace';

const props = defineProps({
    nodes: { type: Array, default: () => [] },
    chapters: { type: Array, default: () => [] },
    selectedNodeId: { type: [Number, null], default: null },
    selectedChapterId: { type: [Number, null], default: null },
});

defineEmits(['select-node', 'select-chapter']);

const nodeChapterIds = computed(() => new Set(props.nodes.map((node) => node.id)));
const unlinkedChapters = computed(() => props.chapters.filter((chapter) => !chapter.story_node_id || !nodeChapterIds.value.has(chapter.story_node_id)));
</script>
