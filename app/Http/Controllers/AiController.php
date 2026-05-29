<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAiGenerationJob;
use App\Models\AiConversation;
use App\Models\AiGenerationJob;
use App\Models\Chapter;
use App\Models\DraftCandidate;
use App\Models\NovelProject;
use App\Models\StoryNode;
use App\Services\AiJobFailureService;
use App\Services\AiJobService;
use App\Services\AiModelService;
use App\Services\AiSkillService;
use App\Services\ChapterIntentResolver;
use App\Services\ChapterWritingFlowService;
use App\Services\DraftCandidateService;
use App\Services\NovelContextBuilder;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(
        private readonly NovelContextBuilder $contextBuilder,
        private readonly AiSkillService $skills,
        private readonly AiModelService $models,
        private readonly AiJobService $jobs,
        private readonly DraftCandidateService $candidates,
        private readonly ChapterIntentResolver $chapterIntent,
        private readonly ChapterWritingFlowService $writingFlow,
    ) {
    }

    public function run(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'task_type' => ['required', 'in:chat,plan,draft,polish,check,summarize,guide'],
            'instruction' => ['required', 'string'],
            'chapter_id' => ['nullable', 'exists:chapters,id'],
            'story_node_id' => ['nullable', 'exists:story_nodes,id'],
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => ['integer', 'exists:ai_skills,id'],
            'model_config_id' => ['nullable', 'integer', 'exists:model_configs,id'],
        ]);

        $selectedModel = $this->models->resolveSelectableForTask(
            $validated['model_config_id'] ?? null,
            $validated['task_type']
        );

        $chapter = isset($validated['chapter_id']) ? Chapter::find($validated['chapter_id']) : null;
        $node = isset($validated['story_node_id']) ? StoryNode::find($validated['story_node_id']) : null;

        if ($chapter) {
            abort_unless($chapter->novel_project_id === $project->id, 404);
        }

        if ($node) {
            abort_unless($node->novel_project_id === $project->id, 404);
        }

        $requestedChapterIndex = $this->chapterIntent->requestedChapterIndex($validated['instruction']);
        $chapter = $this->chapterIntent->resolve($project, $validated['instruction'], $chapter);
        if (! $chapter && $requestedChapterIndex !== null) {
            $chapter = $this->writingFlow->resolveOrCreateRequestedChapter($project, $requestedChapterIndex);
        }

        $conversation = AiConversation::firstOrCreate([
            'novel_project_id' => $project->id,
            'user_id' => $request->user()->id,
        ], [
            'title' => '创作会话',
        ]);

        $history = $conversation->messages()
            ->latest()
            ->take(12)
            ->get()
            ->reverse()
            ->map(fn ($message) => $this->historyMessagePayload($message))
            ->values()
            ->all();

        $activeSkills = $this->skills->resolveMentionedSkills(
            $request->user(),
            $validated['instruction'],
            $validated['skill_ids'] ?? []
        );

        $contextSnapshot = $this->contextBuilder->buildForTask($validated['task_type'], $project, $chapter, $node, $requestedChapterIndex);
        $historyChars = mb_strlen(json_encode($history, JSON_UNESCAPED_UNICODE));
        $contextChars = mb_strlen(json_encode($contextSnapshot, JSON_UNESCAPED_UNICODE));

        $job = $this->jobs->createJob($request->user(), $project, [
            ...$validated,
            'chapter_id' => $chapter?->id,
            'model_config_id' => $selectedModel->id,
            'context_snapshot' => $contextSnapshot,
            'history_snapshot' => $history,
            'context_chars' => $contextChars,
            'history_chars' => $historyChars,
            'total_input_chars' => $contextChars + $historyChars + mb_strlen($validated['instruction']),
            'skill_snapshot' => collect($activeSkills)->map(fn ($skill) => [
                'id' => $skill->id,
                'name' => $skill->name,
                'category' => $skill->category,
                'summary' => $skill->summary,
                'description' => $skill->description,
                'prompt' => $skill->prompt,
                'example' => $skill->example,
            ])->values()->all(),
        ]);

        $this->jobs->appendUserMessage($job);
        ProcessAiGenerationJob::dispatch($job->id);

        return [
            'ok' => true,
            'job_id' => $job->id,
            'job' => $job->fresh(),
            'status' => 'queued',
            'message' => 'AI 任务已进入生成队列。',
        ];
    }

    public function job(Request $request, AiGenerationJob $job): array
    {
        abort_unless($job->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $freshJob = $job->fresh(['project', 'chapter']);

        return [
            'job' => $this->visibleJobPayload($freshJob),
            'messages' => $this->conversationMessages($freshJob),
        ];
    }

    public function messages(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $conversation = AiConversation::query()
            ->where('novel_project_id', $project->id)
            ->where('user_id', $request->user()->id)
            ->first();

        return [
            'messages' => $conversation
                ? $conversation->messages()->orderByDesc('id')->take(30)->get()->sortBy('id')->values()
                : [],
        ];
    }

    public function accept(Request $request, NovelProject $project, DraftCandidate $candidate): array
    {
        $this->authorizeProject($request, $project);
        abort_unless($candidate->novel_project_id === $project->id, 404);

        $mode = $request->string('mode', 'append')->toString();
        $result = $this->candidates->accept($project, $candidate, $mode);

        return [
            'chapter' => $result['chapter'],
            'candidate' => $result['candidate'],
            'knowledge' => $result['knowledge'] ?? [],
        ];
    }

    public function discard(Request $request, NovelProject $project, DraftCandidate $candidate): array
    {
        $this->authorizeProject($request, $project);
        abort_unless($candidate->novel_project_id === $project->id, 404);

        return ['candidate' => $this->candidates->discard($project, $candidate)];
    }

    private function conversationMessages(AiGenerationJob $job)
    {
        $conversation = $job->conversation;

        return $conversation
            ? $conversation->messages()
                ->orderByDesc('id')
                ->take(30)
                ->get()
                ->sortBy('id')
                ->map(fn ($message) => $this->visibleMessagePayload($message))
                ->values()
            : [];
    }

    private function visibleJobPayload(AiGenerationJob $job): AiGenerationJob
    {
        $job->queue_wait_seconds = $this->queueWaitSeconds($job);
        $job->run_seconds = $this->runSeconds($job);
        $job->model_elapsed_ms = (int) ($job->model_elapsed_ms ?? 0);

        if ($job->status !== 'failed' || ! $this->containsInternalError((string) $job->error_message)) {
            return $job;
        }

        $job->error_message = AiJobFailureService::USER_MESSAGE;

        return $job;
    }

    private function queueWaitSeconds(AiGenerationJob $job): int
    {
        if (! $job->queued_at) {
            return 0;
        }

        $end = $job->started_at ?? $job->finished_at ?? now();

        return (int) floor(max(0, $job->queued_at->diffInSeconds($end)));
    }

    private function runSeconds(AiGenerationJob $job): int
    {
        if (! $job->started_at) {
            return 0;
        }

        $end = $job->finished_at ?? now();

        return (int) floor(max(0, $job->started_at->diffInSeconds($end)));
    }

    private function visibleMessagePayload($message)
    {
        if (($message->metadata['status'] ?? null) === 'failed' && $this->containsInternalError((string) $message->content)) {
            $message->content = AiJobFailureService::USER_MESSAGE;
        }

        return $message;
    }

    private function historyMessagePayload($message): array
    {
        $content = (string) $message->content;
        $candidates = $message->metadata['candidates'] ?? [];

        if ($message->role === 'assistant' && is_array($candidates) && count($candidates) > 0) {
            $candidateText = collect($candidates)
                ->map(function (array $candidate): string {
                    $title = (string) ($candidate['title'] ?? '候选稿');
                    $body = mb_substr((string) ($candidate['content'] ?? $candidate['preview'] ?? ''), 0, 1800);

                    return trim("候选稿：{$title}\n{$body}");
                })
                ->filter()
                ->implode("\n\n");

            if ($candidateText !== '') {
                $content = trim($content."\n\n".$candidateText);
            }
        }

        return [
            'role' => in_array($message->role, ['user', 'assistant'], true) ? $message->role : 'user',
            'content' => $content,
        ];
    }

    private function containsInternalError(string $message): bool
    {
        return str_contains($message, 'SQLSTATE')
            || str_contains($message, 'database.sqlite')
            || str_contains($message, 'Connection:')
            || str_contains($message, 'Stack trace')
            || str_contains($message, base_path());
    }

    private function authorizeProject(Request $request, NovelProject $project): void
    {
        abort_unless($project->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
    }
}
