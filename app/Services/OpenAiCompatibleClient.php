<?php

namespace App\Services;

use App\Models\AiCallLog;
use App\Models\ModelConfig;
use App\Models\NovelProject;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiCompatibleClient
{
    public function chat(User $user, NovelProject $project, string $taskType, array $messages, ?ModelConfig $selectedModel = null): array
    {
        $modelConfig = $selectedModel ?: ModelConfig::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        $timeout = $this->timeoutSeconds($modelConfig);
        @set_time_limit($timeout + 30);

        $startedAt = microtime(true);
        $inputChars = mb_strlen(json_encode($messages, JSON_UNESCAPED_UNICODE));

        try {
            if (! $modelConfig || blank($modelConfig->api_key)) {
                throw new RuntimeException('后台尚未配置可用模型或 API Key。');
            }

            $options = $modelConfig->options ?? [];
            $response = Http::timeout($timeout)
                ->connectTimeout((int) config('ai.http.connect_timeout', 15))
                ->withOptions($this->httpOptions())
                ->withToken($modelConfig->api_key)
                ->acceptJson()
                ->post(rtrim($modelConfig->base_url, '/').'/chat/completions', [
                    'model' => $modelConfig->model,
                    'messages' => $messages,
                    'temperature' => $options['temperature'] ?? 0.7,
                ]);

            if ($response->failed()) {
                throw new RuntimeException($response->json('error.message') ?? $response->body());
            }

            $payload = $response->json();
            $content = $payload['choices'][0]['message']['content'] ?? '';
            $usage = $payload['usage'] ?? [];

            $this->logCall($user, $project, $modelConfig, $taskType, $inputChars, mb_strlen($content), $startedAt, true, null, $usage);

            return [
                'content' => $content,
                'model' => $modelConfig->model,
                'model_config_id' => $modelConfig->id,
                'usage' => $usage,
            ];
        } catch (\Throwable $exception) {
            $this->logCall($user, $project, $modelConfig, $taskType, $inputChars, 0, $startedAt, false, $exception->getMessage());

            throw $exception;
        }
    }

    private function timeoutSeconds(?ModelConfig $modelConfig): int
    {
        $options = $modelConfig?->options ?? [];
        $timeout = (int) ($options['timeout_seconds'] ?? config('ai.http.timeout', 180));

        return max(10, min(600, $timeout));
    }

    private function httpOptions(): array
    {
        $verifySsl = filter_var(config('ai.http.verify_ssl'), FILTER_VALIDATE_BOOL);
        $caBundle = config('ai.http.ca_bundle');

        if (! $verifySsl) {
            return ['verify' => false];
        }

        if ($caBundle && is_file($caBundle)) {
            return ['verify' => $caBundle];
        }

        return ['verify' => true];
    }

    private function logCall(
        User $user,
        NovelProject $project,
        ?ModelConfig $modelConfig,
        string $taskType,
        int $inputChars,
        int $outputChars,
        float $startedAt,
        bool $succeeded,
        ?string $errorMessage,
        array $usage = []
    ): void {
        AiCallLog::create([
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'model_config_id' => $modelConfig?->id,
            'task_type' => $taskType,
            'model' => $modelConfig?->model,
            'prompt_tokens' => (int) ($usage['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($usage['completion_tokens'] ?? 0),
            'total_tokens' => (int) ($usage['total_tokens'] ?? 0),
            'input_chars' => $inputChars,
            'output_chars' => $outputChars,
            'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000),
            'succeeded' => $succeeded,
            'error_message' => $errorMessage ? mb_substr($errorMessage, 0, 1000) : null,
            'metadata' => [
                'estimated_cost_cents' => $this->estimateCost($modelConfig, $usage),
            ],
        ]);
    }

    private function estimateCost(?ModelConfig $modelConfig, array $usage): int
    {
        if (! $modelConfig) {
            return 0;
        }

        $promptTokens = (int) ($usage['prompt_tokens'] ?? 0);
        $completionTokens = (int) ($usage['completion_tokens'] ?? 0);

        return (int) round(
            ($promptTokens * (int) $modelConfig->prompt_cost_per_1k_tokens_cents / 1000)
            + ($completionTokens * (int) $modelConfig->completion_cost_per_1k_tokens_cents / 1000)
        );
    }
}
