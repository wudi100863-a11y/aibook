<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'job_no',
    'user_id',
    'novel_project_id',
    'ai_conversation_id',
    'chapter_id',
    'story_node_id',
    'task_type',
    'instruction',
    'context_snapshot',
    'history_snapshot',
    'skill_snapshot',
    'context_chars',
    'history_chars',
    'total_input_chars',
    'status',
    'phase',
    'phase_message',
    'model_mode',
    'requested_model_config_id',
    'reserved_words',
    'reserved_subscription_words',
    'reserved_free_words',
    'reserved_pack_words',
    'reserved_overdraft_words',
    'output_words',
    'consumed_words',
    'model_config_id',
    'model',
    'prompt_tokens',
    'completion_tokens',
    'total_tokens',
    'estimated_cost_cents',
    'actual_cost_cents',
    'assistant_message_id',
    'draft_candidate_id',
    'error_message',
    'queued_at',
    'started_at',
    'model_started_at',
    'model_finished_at',
    'model_elapsed_ms',
    'finished_at',
])]
class AiGenerationJob extends Model
{
    protected function casts(): array
    {
        return [
            'context_snapshot' => 'array',
            'history_snapshot' => 'array',
            'skill_snapshot' => 'array',
            'context_chars' => 'integer',
            'history_chars' => 'integer',
            'total_input_chars' => 'integer',
            'reserved_words' => 'integer',
            'reserved_subscription_words' => 'integer',
            'reserved_free_words' => 'integer',
            'reserved_pack_words' => 'integer',
            'reserved_overdraft_words' => 'integer',
            'output_words' => 'integer',
            'consumed_words' => 'integer',
            'model_config_id' => 'integer',
            'requested_model_config_id' => 'integer',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'estimated_cost_cents' => 'integer',
            'actual_cost_cents' => 'integer',
            'queued_at' => 'datetime',
            'started_at' => 'datetime',
            'model_started_at' => 'datetime',
            'model_finished_at' => 'datetime',
            'model_elapsed_ms' => 'integer',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(NovelProject::class, 'novel_project_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function storyNode(): BelongsTo
    {
        return $this->belongsTo(StoryNode::class);
    }
}
