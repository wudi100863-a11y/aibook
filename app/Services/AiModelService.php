<?php

namespace App\Services;

use App\Models\AiCallLog;
use App\Models\ModelConfig;
use Illuminate\Validation\ValidationException;

class AiModelService
{
    public const UNAVAILABLE_MESSAGE = '该模型当前不可用于本次生成，请切换其他模型。';
    public const SELECTED_MODEL_FAILED_MESSAGE = '当前模型生成失败，额度已退回。请切换其他模型后重试。';

    public function selectableModels()
    {
        return ModelConfig::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (ModelConfig $model) => $this->allowsUserSelection($model))
            ->sortBy(fn (ModelConfig $model) => sprintf('%04d-%010d', (int) ($model->options['sort_order'] ?? 100), $model->id))
            ->values()
            ->map(fn (ModelConfig $model) => $this->visiblePayload($model));
    }

    public function resolveSelectableForTask(?int $modelConfigId, string $taskType): ModelConfig
    {
        if (! $modelConfigId) {
            $modelConfigId = (int) ($this->selectableModels()->first()['id'] ?? 0);
        }

        $model = ModelConfig::query()->find($modelConfigId);
        if (! $model || ! $this->canUseForTask($model, $taskType)) {
            throw ValidationException::withMessages([
                'model_config_id' => self::UNAVAILABLE_MESSAGE,
            ]);
        }

        return $model;
    }

    public function canUseForTask(ModelConfig $model, string $taskType): bool
    {
        return $model->is_active
            && $this->allowsUserSelection($model);
    }

    public function allowsUserSelection(ModelConfig $model): bool
    {
        return (bool) ($model->options['allow_user_select'] ?? false);
    }

    public function providerTemplates(): array
    {
        return [
            ['provider' => 'wucat', 'name' => '五猫中转', 'base_url' => 'https://api.wucat.cc/v1', 'model' => ''],
            ['provider' => 'deepseek', 'name' => 'DeepSeek', 'base_url' => 'https://api.deepseek.com/v1', 'model' => 'deepseek-chat'],
            ['provider' => 'minimax', 'name' => 'MiniMax', 'base_url' => 'https://api.minimax.chat/v1', 'model' => 'minimax-text-01'],
            ['provider' => 'qwen', 'name' => '通义千问', 'base_url' => 'https://dashscope.aliyuncs.com/compatible-mode/v1', 'model' => 'qwen-max'],
            ['provider' => 'kimi', 'name' => 'Kimi', 'base_url' => 'https://api.moonshot.cn/v1', 'model' => 'kimi-k2'],
            ['provider' => 'openai', 'name' => 'OpenAI', 'base_url' => 'https://api.openai.com/v1', 'model' => 'gpt-4.1-mini'],
        ];
    }

    private function visiblePayload(ModelConfig $model): array
    {
        $stats = AiCallLog::query()
            ->where('model_config_id', $model->id)
            ->selectRaw('count(*) as total_calls')
            ->selectRaw('sum(case when succeeded = 1 then 1 else 0 end) as successful_calls')
            ->selectRaw('avg(duration_ms) as average_duration_ms')
            ->first();

        $total = (int) ($stats->total_calls ?? 0);
        $successful = (int) ($stats->successful_calls ?? 0);

        return [
            'id' => $model->id,
            'name' => $model->name,
            'model' => $model->model,
            'provider' => $model->options['provider'] ?? 'custom',
            'average_duration_ms' => (int) round((float) ($stats->average_duration_ms ?? 0)),
            'success_rate' => $total > 0 ? round(($successful / $total) * 100, 1) : null,
        ];
    }
}
