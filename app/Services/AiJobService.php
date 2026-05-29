<?php

namespace App\Services;

use App\Models\AiGenerationJob;
use App\Models\AiMessage;
use App\Models\AiConversation;
use App\Models\Chapter;
use App\Models\NovelProject;
use App\Models\StoryNode;
use App\Models\User;
use App\Support\WordCounter;

class AiJobService
{
    public function __construct(
        private readonly BillingService $billing,
    ) {
    }

    public function createJob(User $user, NovelProject $project, array $payload): AiGenerationJob
    {
        $conversation = AiConversation::firstOrCreate([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
        ], [
            'title' => '创作会话',
        ]);

        $chapter = isset($payload['chapter_id']) ? Chapter::find($payload['chapter_id']) : null;
        $node = isset($payload['story_node_id']) ? StoryNode::find($payload['story_node_id']) : null;

        $instruction = trim((string) ($payload['instruction'] ?? ''));
        $reservedWords = max(100, WordCounter::count($instruction) * 8);
        $this->billing->ensureCanSpend($user, $reservedWords);

        $job = AiGenerationJob::create([
            'job_no' => 'JOB'.now()->format('YmdHis').strtoupper(bin2hex(random_bytes(4))),
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'chapter_id' => $chapter?->id,
            'story_node_id' => $node?->id,
            'task_type' => (string) ($payload['task_type'] ?? 'chat'),
            'instruction' => $instruction,
            'context_snapshot' => $payload['context_snapshot'] ?? null,
            'history_snapshot' => $payload['history_snapshot'] ?? null,
            'skill_snapshot' => $payload['skill_snapshot'] ?? null,
            'requested_model_config_id' => $payload['model_config_id'] ?? null,
            'context_chars' => (int) ($payload['context_chars'] ?? 0),
            'history_chars' => (int) ($payload['history_chars'] ?? 0),
            'total_input_chars' => (int) ($payload['total_input_chars'] ?? 0),
            'status' => 'queued',
            'phase' => 'waiting_worker',
            'phase_message' => '等待队列处理',
            'reserved_words' => $reservedWords,
            'queued_at' => now(),
        ]);

        $this->billing->reserveForJob($user, $reservedWords, $job);

        return $job;
    }

    public function appendUserMessage(AiGenerationJob $job): AiMessage
    {
        return AiMessage::create([
            'ai_conversation_id' => $job->ai_conversation_id,
            'role' => 'user',
            'content' => $job->instruction,
            'metadata' => [
                'task_type' => $job->task_type,
                'job_no' => $job->job_no,
            ],
        ]);
    }
}
