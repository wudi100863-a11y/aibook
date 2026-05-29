<?php

namespace App\Services;

use App\Models\AiGenerationJob;
use App\Models\AiMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiJobFailureService
{
    public const USER_MESSAGE = 'AI 生成失败，额度已退回。请稍后重试或联系管理员。';
    public const STALE_MESSAGE = 'AI 任务处理超时，额度已退回，请稍后重试。';
    public const STALE_QUEUED_MESSAGE = 'AI 队列等待超时，额度已退回。请稍后重试或联系管理员。';
    public const STALE_RUNNING_MESSAGE = 'AI 模型生成超时，额度已退回。请稍后重试或切换模型。';

    public function __construct(private readonly BillingService $billing)
    {
    }

    public function fail(AiGenerationJob $job, Throwable|string $reason, ?string $userMessage = null): AiGenerationJob
    {
        $debugError = $reason instanceof Throwable ? $reason->getMessage() : $reason;
        $visibleMessage = $userMessage ?: self::USER_MESSAGE;

        if ($job->status === 'failed') {
            return $job->fresh();
        }

        DB::transaction(function () use ($job, $visibleMessage, $debugError): void {
            /** @var AiGenerationJob $lockedJob */
            $lockedJob = AiGenerationJob::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            if ($lockedJob->status === 'failed') {
                return;
            }

            $this->billing->releaseReservation($lockedJob);

            $lockedJob->update([
                'status' => 'failed',
                'phase' => 'failed',
                'phase_message' => $visibleMessage,
                'error_message' => $visibleMessage,
                'finished_at' => now(),
            ]);

            $hasFailureMessage = AiMessage::query()
                ->where('ai_conversation_id', $lockedJob->ai_conversation_id)
                ->where('role', 'assistant')
                ->where('metadata->job_no', $lockedJob->job_no)
                ->exists();

            if (! $hasFailureMessage) {
                AiMessage::create([
                    'ai_conversation_id' => $lockedJob->ai_conversation_id,
                    'role' => 'assistant',
                    'content' => $visibleMessage,
                    'metadata' => [
                        'status' => 'failed',
                        'job_no' => $lockedJob->job_no,
                        'debug_error' => mb_substr($debugError, 0, 1000),
                    ],
                ]);
            }
        });

        Log::warning('AI job failed', [
            'job_id' => $job->id,
            'job_no' => $job->job_no,
            'status' => 'failed',
            'debug_error' => $debugError,
        ]);

        return $job->fresh();
    }
}
