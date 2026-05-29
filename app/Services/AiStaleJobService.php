<?php

namespace App\Services;

use App\Models\AiGenerationJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AiStaleJobService
{
    public function __construct(private readonly AiJobFailureService $failures)
    {
    }

    public function staleQuery(int $minutes): Builder
    {
        $cutoff = now()->subMinutes($minutes);

        return AiGenerationJob::query()
            ->whereIn('status', ['queued', 'running'])
            ->where(function ($query) use ($cutoff): void {
                $query->where('queued_at', '<=', $cutoff)
                    ->orWhere('started_at', '<=', $cutoff)
                    ->orWhere('created_at', '<=', $cutoff);
            });
    }

    public function queueHealth(int $minutes): array
    {
        $pendingJobs = AiGenerationJob::query()->where('status', 'queued')->count();
        $oldestQueued = AiGenerationJob::query()
            ->where('status', 'queued')
            ->whereNotNull('queued_at')
            ->orderBy('queued_at')
            ->first();

        return [
            'pending_jobs' => $pendingJobs,
            'oldest_wait_seconds' => $oldestQueued?->queued_at ? (int) floor(max(0, $oldestQueued->queued_at->diffInSeconds(now()))) : 0,
            'stale_jobs' => $this->count($minutes),
            'recent_stale_jobs' => $this->staleQuery($minutes)->latest()->take(10)->get(),
            'worker_log_updated_at' => $this->workerLogUpdatedAt(),
        ];
    }

    public function count(int $minutes): int
    {
        return $this->staleQuery($minutes)->count();
    }

    public function expire(int $minutes): int
    {
        $expired = 0;

        $this->staleQuery($minutes)
            ->orderBy('id')
            ->chunkById(50, function ($jobs) use (&$expired): void {
                foreach ($jobs as $job) {
                    $message = $job->status === 'running'
                        ? AiJobFailureService::STALE_RUNNING_MESSAGE
                        : AiJobFailureService::STALE_QUEUED_MESSAGE;
                    $debug = $job->status === 'running'
                        ? 'AI job expired while running.'
                        : 'AI job expired while waiting in queue.';

                    $this->failures->fail(
                        $job,
                        $debug,
                        $message
                    );
                    $expired += 1;
                }
            });

        return $expired;
    }

    private function workerLogUpdatedAt(): ?string
    {
        $path = storage_path('logs/local-queue-worker.log');
        if (! is_file($path)) {
            return null;
        }

        return Carbon::createFromTimestamp(filemtime($path))->toDateTimeString();
    }
}
