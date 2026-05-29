<?php

namespace Tests;

use App\Models\ModelConfig;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (str_starts_with(static::class, 'Tests\\Feature\\') && ! str_ends_with(static::class, 'AiModelSelectionTest')) {
            $this->createSelectableModel();
        }
    }

    protected function createSelectableModel(array $attributes = []): ModelConfig
    {
        return ModelConfig::create(array_merge([
            'name' => '测试模型',
            'base_url' => 'https://api.example.com/v1',
            'api_key' => 'test-key',
            'model' => 'test-model',
            'purpose' => 'general',
            'is_active' => true,
            'options' => [
                'provider' => 'test',
                'allow_user_select' => true,
                'timeout_seconds' => 30,
                'sort_order' => 1,
                'temperature' => 0.7,
            ],
        ], $attributes));
    }
}
