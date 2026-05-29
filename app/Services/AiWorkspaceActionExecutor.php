<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\NovelProject;
use App\Models\StoryNode;
use App\Models\User;
use Illuminate\Support\Arr;

class AiWorkspaceActionExecutor
{
    public function __construct(
        private readonly WorldItemService $worldItems,
        private readonly ChapterWorkflowService $workflow,
        private readonly ChapterWritingFlowService $writingFlow,
    ) {
    }

    public function extractAssistantText(string $content): array
    {
        $actions = $this->extractActions($content);
        $clean = preg_replace('/```(?:json)?\s*\{\s*"workspace_actions"[\s\S]*?```\s*/u', '', $content);
        $clean = $clean ?? $content;
        $clean = preg_replace('/\{\s*"workspace_actions"\s*:\s*\[[\s\S]*?\]\s*\}/u', '', $clean);
        $clean = $clean ?? $content;

        return [
            'content' => trim($clean),
            'actions' => $actions,
        ];
    }

    public function execute(User $user, NovelProject $project, array $actions, ?Chapter $currentChapter = null): array
    {
        $executed = [];
        $worldItemCounts = ['created' => 0, 'merged' => 0, 'ignored' => 0];

        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }

            $type = (string) Arr::get($action, 'type');
            $payload = Arr::get($action, 'payload', []);

            if (! is_array($payload)) {
                continue;
            }

            $result = match ($type) {
                'create_world_item' => $this->createWorldItem($project, $payload),
                'create_story_node' => $this->createStoryNode($project, $payload),
                'create_chapter', 'update_chapter' => $this->createChapterCandidate($user, $project, $payload),
                'create_candidate' => $this->writingFlow->createCandidate($user, $project, $payload, $currentChapter),
                'update_workflow_step' => $this->updateWorkflowStep($project, $payload),
                default => null,
            };

            if ($result) {
                $executed[] = $result;

                if (in_array($result['type'], ['create_world_item', 'update_world_item', 'ignore_world_item'], true)) {
                    $worldItemCounts[$result['meta']['count_key'] ?? 'merged'] += 1;
                }
            }
        }

        if (array_sum($worldItemCounts) > 0) {
            $executed[] = [
                'type' => 'world_item_summary',
                'label' => "资料更新：新增 {$worldItemCounts['created']}，合并 {$worldItemCounts['merged']}，忽略 {$worldItemCounts['ignored']}",
                'counts' => $worldItemCounts,
            ];
        }

        return $executed;
    }

    private function extractActions(string $content): array
    {
        if (preg_match('/```json\s*(\{\s*"workspace_actions"[\s\S]*?\})\s*```/u', $content, $match)) {
            return $this->decodeActions($match[1]);
        }

        if (preg_match('/(\{\s*"workspace_actions"\s*:\s*\[[\s\S]*?\]\s*\})/u', $content, $match)) {
            return $this->decodeActions($match[1]);
        }

        return [];
    }

    private function decodeActions(string $json): array
    {
        $decoded = json_decode($json, true);

        return is_array($decoded['workspace_actions'] ?? null) ? $decoded['workspace_actions'] : [];
    }

    private function createWorldItem(NovelProject $project, array $payload): array
    {
        $type = $this->normalizeWorldItemType($payload);
        $name = mb_substr(trim((string) ($payload['name'] ?? '未命名资料')), 0, 120);

        $result = $this->worldItems->upsert($project, [
            'type' => $type,
            'name' => $name !== '' ? $name : '未命名资料',
            'summary' => (string) ($payload['summary'] ?? ''),
        ]);

        if ($result['ignored'] ?? false) {
            return [
                'type' => 'ignore_world_item',
                'id' => null,
                'label' => $name !== '' ? $name : '无效资料',
                'meta' => ['count_key' => 'ignored'],
            ];
        }

        return [
            'type' => $result['created'] ? 'create_world_item' : 'update_world_item',
            'id' => $result['item']->id,
            'label' => $result['item']->name,
            'meta' => ['count_key' => $result['created'] ? 'created' : 'merged'],
        ];
    }

    private function createStoryNode(NovelProject $project, array $payload): array
    {
        $type = in_array($payload['type'] ?? '', ['volume', 'part', 'chapter', 'beat'], true)
            ? $payload['type']
            : 'beat';

        $parentId = $payload['parent_id'] ?? null;
        if ($parentId && ! StoryNode::whereKey($parentId)->where('novel_project_id', $project->id)->exists()) {
            $parentId = null;
        }

        $node = $project->storyNodes()->create([
            'parent_id' => $parentId,
            'type' => $type,
            'title' => mb_substr((string) ($payload['title'] ?? '未命名结构'), 0, 160),
            'summary' => (string) ($payload['summary'] ?? ''),
            'goal' => (string) ($payload['goal'] ?? ''),
            'position' => ((int) $project->storyNodes()->max('position')) + 1,
        ]);

        return ['type' => 'create_story_node', 'id' => $node->id, 'label' => $node->title];
    }

    private function createChapterCandidate(User $user, NovelProject $project, array $payload): array
    {
        return $this->writingFlow->createCandidateFromChapterAction($user, $project, $payload);
    }

    private function updateWorkflowStep(NovelProject $project, array $payload): ?array
    {
        $chapter = Chapter::whereKey($payload['chapter_id'] ?? null)
            ->where('novel_project_id', $project->id)
            ->first();

        if (! $chapter) {
            return null;
        }

        $step = $this->workflow->suggest(
            $chapter,
            (string) ($payload['step_key'] ?? ''),
            (string) ($payload['result_summary'] ?? '')
        );

        if (! $step) {
            return null;
        }

        return ['type' => 'update_workflow_step', 'id' => $step->id, 'label' => $step->title];
    }

    private function normalizeWorldItemType(array $payload): string
    {
        $rawType = mb_strtolower(trim((string) ($payload['type'] ?? '')));
        $name = mb_strtolower((string) ($payload['name'] ?? ''));
        $summary = mb_strtolower((string) ($payload['summary'] ?? ''));
        $source = $rawType.' '.$name.' '.$summary;

        $aliases = [
            'setting' => ['setting', 'bible', 'style', 'rule', '写作圣经', '圣经', '风格', '文风', '叙事', '禁忌', '题材', '卖点', '基调', '鍐欎綔鍦ｇ粡'],
            'character' => ['character', 'person', 'role', '人物', '角色', '主角', '配角', '反派', '人设', '人物卡', '浜虹墿', '瑙掕壊', '涓昏'],
            'world' => ['world', 'worldview', 'location', 'place', 'system', '世界', '世界观', '地点', '势力', '组织', '体系', '规则', '代笔系统', '涓栫晫瑙?', '浠ｇ瑪绯荤粺'],
            'foreshadow' => ['foreshadow', 'clue', '伏笔', '线索', '悬念', '谜团', '暗线', '回收', '浼忕瑪'],
            'timeline' => ['timeline', 'event', 'time', '时间线', '时间', '事件', '阶段', '年表', '鏃堕棿绾?'],
            'note' => ['note', 'memo', '自由笔记', '笔记', '备忘', '杂项'],
        ];

        foreach ($aliases as $type => $words) {
            if (in_array($rawType, $words, true)) {
                return $type;
            }
        }

        foreach ($aliases as $type => $words) {
            foreach ($words as $word) {
                if ($word !== '' && str_contains($source, $word)) {
                    return $type;
                }
            }
        }

        return 'note';
    }
}
