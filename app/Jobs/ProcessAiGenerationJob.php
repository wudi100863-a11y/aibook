<?php

namespace App\Jobs;

use App\Models\AiGenerationJob;
use App\Models\AiMessage;
use App\Models\DraftCandidate;
use App\Models\ModelConfig;
use App\Models\NovelProject;
use App\Services\AiJobFailureService;
use App\Services\AiModelService;
use App\Services\AiPromptFactory;
use App\Services\AiSkillService;
use App\Services\AiWorkspaceActionExecutor;
use App\Services\BillingService;
use App\Services\DraftCandidateService;
use App\Services\NovelContextBuilder;
use App\Services\OpenAiCompatibleClient;
use App\Support\WordCounter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessAiGenerationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $aiGenerationJobId)
    {
    }

    public function handle(
        AiJobFailureService $failures,
        BillingService $billing,
        NovelContextBuilder $contextBuilder,
        AiPromptFactory $promptFactory,
        AiModelService $models,
        AiSkillService $skills,
        OpenAiCompatibleClient $client,
        AiWorkspaceActionExecutor $actionExecutor,
        DraftCandidateService $candidates,
    ): void {
        $job = AiGenerationJob::query()->with(['user', 'project', 'conversation', 'chapter', 'storyNode'])->findOrFail($this->aiGenerationJobId);
        if (in_array($job->status, ['succeeded', 'failed'], true)) {
            return;
        }

        $job->update([
            'status' => 'running',
            'phase' => 'building_context',
            'phase_message' => '正在整理资料',
            'started_at' => now(),
        ]);

        try {
            $project = NovelProject::findOrFail($job->novel_project_id);
            $chapter = $job->chapter;
            $storyNode = $job->storyNode;
            $context = $job->context_snapshot
                ?: $contextBuilder->buildForTask($job->task_type, $project, $chapter, $storyNode);
            $history = $job->history_snapshot ?? [];
            $skillSnapshot = collect($job->skill_snapshot ?? [])->map(function (array $skill): object {
                return (object) $skill;
            })->all();
            $messages = $promptFactory->messages($job->task_type, $job->instruction, $context, $history, $skillSnapshot);
            $selectedModel = null;
            if ($job->requested_model_config_id) {
                $selectedModel = ModelConfig::query()->find($job->requested_model_config_id);

                if (! $selectedModel || ! $models->canUseForTask($selectedModel, $job->task_type)) {
                    throw new \RuntimeException(AiModelService::UNAVAILABLE_MESSAGE);
                }
            }

            $job->update([
                'phase' => 'calling_model',
                'phase_message' => '正在请求模型',
                'context_chars' => mb_strlen(json_encode($context, JSON_UNESCAPED_UNICODE)),
                'history_chars' => mb_strlen(json_encode($history, JSON_UNESCAPED_UNICODE)),
                'total_input_chars' => mb_strlen(json_encode($messages, JSON_UNESCAPED_UNICODE)),
                'model_started_at' => now(),
            ]);

            $result = $client->chat($job->user, $project, $job->task_type, $messages, $selectedModel);

            $job->update([
                'phase' => 'processing_result',
                'phase_message' => '正在写入结果',
                'model_finished_at' => now(),
                'model_elapsed_ms' => $job->model_started_at ? $job->model_started_at->diffInMilliseconds(now()) : 0,
            ]);

            $parsed = $actionExecutor->extractAssistantText($result['content']);
            $executedActions = $actionExecutor->execute($job->user, $project, $parsed['actions'], $chapter);
            $assistantContent = trim($parsed['content']);
            $actionCandidates = collect($executedActions)
                ->pluck('candidate')
                ->filter()
                ->values()
                ->all();
            $candidate = null;

            if ($this->shouldWrapChatDraftAsCandidate($job, $chapter, $assistantContent, $executedActions)) {
                $candidate = DraftCandidate::create([
                    'novel_project_id' => $project->id,
                    'chapter_id' => $chapter?->id,
                    'story_node_id' => $storyNode?->id,
                    'user_id' => $job->user_id,
                    'task_type' => 'draft',
                    'title' => $this->chatCandidateTitle($chapter),
                    'content' => $assistantContent,
                    'status' => 'pending',
                    'context_snapshot' => [
                        ...$context,
                        'source' => 'chat_plain_text_fallback',
                    ],
                ]);

                $candidatePayload = $this->candidatePayload($candidate);
                $actionCandidates[] = $candidatePayload;
                $executedActions[] = [
                    'type' => 'create_candidate',
                    'id' => $candidate->id,
                    'label' => $candidate->title,
                    'candidate' => $candidatePayload,
                    'meta' => ['source' => 'chat_plain_text_fallback'],
                ];
            }

            if ($assistantContent === '' && empty($executedActions)) {
                throw new \RuntimeException('模型返回空内容。');
            }

            if ($assistantContent === '') {
                $assistantContent = $this->fallbackMessage($executedActions, $actionCandidates);
            }

            $assistantMessage = AiMessage::create([
                'ai_conversation_id' => $job->ai_conversation_id,
                'role' => 'assistant',
                'content' => $assistantContent,
                'metadata' => [
                    'model' => $result['model'],
                    'usage' => $result['usage'],
                    'workspace_actions' => $executedActions,
                    'candidates' => $actionCandidates,
                    'skills' => collect($skillSnapshot)->map(fn ($skill) => ['id' => $skill->id ?? null, 'name' => $skill->name ?? null])->values()->all(),
                    'status' => 'ok',
                    'job_no' => $job->job_no,
                ],
            ]);

            if ($job->task_type !== 'chat' && ! collect($executedActions)->contains('type', 'create_candidate')) {
                $candidate = DraftCandidate::create([
                    'novel_project_id' => $project->id,
                    'chapter_id' => $chapter?->id,
                    'story_node_id' => $storyNode?->id,
                    'user_id' => $job->user_id,
                    'task_type' => $job->task_type,
                    'title' => $this->candidateTitle($job->task_type, $chapter, $storyNode),
                    'content' => $parsed['content'],
                    'status' => 'pending',
                    'context_snapshot' => $context,
                ]);
                $assistantMessage->update([
                    'metadata' => [
                        ...($assistantMessage->metadata ?? []),
                        'candidates' => [$this->candidatePayload($candidate)],
                    ],
                ]);
            }

            $billableWords = WordCounter::count($assistantContent)
                + collect($assistantMessage->metadata['candidates'] ?? [])->sum(fn (array $candidate): int => WordCounter::count((string) ($candidate['content'] ?? '')));

            $job->update([
                'status' => 'succeeded',
                'phase' => 'succeeded',
                'phase_message' => '已完成',
                'output_words' => $billableWords,
                'model_config_id' => $result['model_config_id'] ?? ModelConfig::query()->where('model', $result['model'])->value('id'),
                'model' => $result['model'],
                'prompt_tokens' => (int) ($result['usage']['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($result['usage']['completion_tokens'] ?? 0),
                'total_tokens' => (int) ($result['usage']['total_tokens'] ?? 0),
                'assistant_message_id' => $assistantMessage->id,
                'draft_candidate_id' => $candidate?->id,
                'actual_cost_cents' => $this->estimateCost($result['usage'] ?? [], $job->model_config_id),
                'finished_at' => now(),
            ]);

            $billing->finalizeConsumption($job, $billableWords);
        } catch (Throwable $exception) {
            $message = $job->requested_model_config_id
                ? AiModelService::SELECTED_MODEL_FAILED_MESSAGE
                : null;
            $failures->fail($job, $exception, $message);
        }
    }

    private function candidateTitle(string $taskType, ?\App\Models\Chapter $chapter, ?\App\Models\StoryNode $node): string
    {
        return match ($taskType) {
            'plan' => '策划候选',
            'draft' => '正文候选',
            'polish' => '润色候选',
            'check' => '检查报告',
            'summarize' => '摘要候选',
            default => 'AI 候选',
        }.' - '.($chapter?->title ?? $node?->title ?? now()->format('m-d H:i'));
    }

    private function chatCandidateTitle(?\App\Models\Chapter $chapter): string
    {
        return ($chapter?->title ?? 'AI Draft').' Candidate';
    }

    private function shouldWrapChatDraftAsCandidate(AiGenerationJob $job, ?\App\Models\Chapter $chapter, string $assistantContent, array $executedActions): bool
    {
        if ($job->task_type !== 'chat' || ! $chapter || trim($assistantContent) === '') {
            return false;
        }

        if (collect($executedActions)->contains('type', 'create_candidate')) {
            return false;
        }

        return $this->isChapterWritingInstruction((string) $job->instruction);
    }

    private function isChapterWritingInstruction(string $instruction): bool
    {
        $normalized = mb_strtolower($instruction);

        return preg_match('/写\s*第?\s*[0-9一二三四五六七八九十百两]+\s*章/u', $normalized) === 1
            || preg_match('/第\s*[0-9一二三四五六七八九十百两]+\s*章/u', $normalized) === 1
            || preg_match('/chapter\s*[0-9]+/i', $normalized) === 1
            || str_contains($normalized, '继续上一章')
            || str_contains($normalized, '继续写')
            || str_contains($normalized, '续写');
    }

    private function fallbackMessage(array $actions, array $candidates = []): string
    {
        if ($candidates !== []) {
            return '已生成候选稿，请先在下方阅读正文内容。确认满意后，再选择追加到正文或替换正文。';
        }

        $labels = collect($actions)
            ->map(fn (array $action) => (string) ($action['label'] ?? '未命名'))
            ->filter()
            ->values()
            ->all();

        return trim("我已经更新了工作台，但模型这次没有给出可见说明。\n".implode("\n", $labels));
    }

    private function candidatePayload(DraftCandidate $candidate): array
    {
        $candidate->loadMissing('chapter:id,title');
        $content = (string) $candidate->content;

        return [
            'id' => $candidate->id,
            'title' => $candidate->title,
            'chapter_id' => $candidate->chapter_id,
            'chapter_title' => $candidate->chapter?->title,
            'word_count' => WordCounter::count($content),
            'content' => $content,
            'preview' => mb_substr($content, 0, 260),
            'status' => $candidate->status,
            'task_type' => $candidate->task_type,
        ];
    }

    private function estimateCost(array $usage, ?int $modelConfigId): int
    {
        return 0;
    }
}
