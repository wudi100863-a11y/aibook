<?php

namespace Tests\Feature;

use App\Models\AiSkill;
use App\Models\Chapter;
use App\Models\CreatorEarningLog;
use App\Models\NovelProject;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\OpenAiCompatibleClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiSkillWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_submitted_skill_requires_admin_review_before_public_use(): void
    {
        $creator = User::create(['name' => '作者', 'email' => 'skill-creator@example.com', 'password' => 'password']);
        $other = User::create(['name' => '读者', 'email' => 'skill-buyer@example.com', 'password' => 'password']);

        $skillId = $this->actingAs($creator)->postJson('/api/skills', [
            'name' => '爆款开局 Skill',
            'category' => 'writing',
            'summary' => '生成强冲突开局',
            'prompt' => '先给三种开局，再推荐一种。',
            'price_cents' => 990,
        ])
            ->assertOk()
            ->assertJsonPath('skill.review_status', 'pending_review')
            ->assertJsonPath('skill.prompt', fn (string $prompt): bool => str_contains($prompt, '# Skill: 爆款开局 Skill')
                && str_contains($prompt, '## 平台硬边界'))
            ->json('skill.id');

        $this->actingAs($other)->getJson('/api/skills')->assertOk()->assertJsonCount(0, 'skills');

        $admin = User::create(['name' => '管理员', 'email' => 'skill-admin@example.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin)->patchJson("/api/admin/skills/{$skillId}", [
            'review_status' => 'approved',
            'price_cents' => 990,
            'commission_rate' => 70,
        ])->assertOk()->assertJsonPath('skill.publish_status', 'published');

        $this->actingAs($other)->getJson('/api/skills')->assertOk()->assertJsonCount(1, 'skills');
    }

    public function test_paid_skill_cannot_be_used_until_purchased_and_payment_callback_is_idempotent(): void
    {
        $creator = User::create(['name' => '作者', 'email' => 'paid-creator@example.com', 'password' => 'password']);
        $buyer = User::create(['name' => '买家', 'email' => 'paid-buyer@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $buyer->id, 'title' => 'Skill 调用测试']);

        $skill = AiSkill::create([
            'creator_user_id' => $creator->id,
            'name' => '付费 Skill',
            'slug' => 'paid-skill',
            'category' => 'writing',
            'summary' => '付费能力',
            'prompt' => '只在本次生效。',
            'price_cents' => 1000,
            'commission_rate' => 70,
            'review_status' => 'approved',
            'publish_status' => 'published',
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')->never();
        });

        $this->actingAs($buyer)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '@付费 Skill 写开局',
            'skill_ids' => [$skill->id],
        ])->assertUnprocessable();

        $order = PaymentOrder::create([
            'order_no' => 'SKTEST001',
            'user_id' => $buyer->id,
            'payable_type' => AiSkill::class,
            'payable_id' => $skill->id,
            'channel' => 'wechat',
            'amount_cents' => 1000,
            'status' => 'pending',
        ]);

        $this->postJson('/api/payments/wechat/notify', [
            'order_no' => $order->order_no,
            'status' => 'paid',
            'provider_trade_no' => 'wx-001',
        ])->assertOk();
        $this->postJson('/api/payments/wechat/notify', [
            'order_no' => $order->order_no,
            'status' => 'paid',
            'provider_trade_no' => 'wx-001',
        ])->assertOk();

        $this->assertDatabaseHas('ai_skill_purchases', ['user_id' => $buyer->id, 'ai_skill_id' => $skill->id]);
        $this->assertSame(1, CreatorEarningLog::where('payment_order_id', $order->id)->count());
    }

    public function test_official_skill_is_injected_into_prompt_for_single_ai_run(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'official-skill@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '官方 Skill 测试']);
        $skill = AiSkill::create([
            'name' => '创作 Skill',
            'slug' => 'core-create',
            'category' => 'writing',
            'summary' => '核心创作',
            'prompt' => '必须给出三方案。',
            'price_cents' => 0,
            'is_official' => true,
            'is_core' => true,
            'review_status' => 'approved',
            'publish_status' => 'published',
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock) use ($skill): void {
            $mock->shouldReceive('chat')
                ->once()
                ->withArgs(function ($user, $project, $taskType, $messages) use ($skill): bool {
                    return str_contains($messages[0]['content'], $skill->name)
                        && str_contains($messages[0]['content'], '# Skill: 创作 Skill')
                        && str_contains($messages[0]['content'], '## 平台硬边界')
                        && str_contains($messages[0]['content'], 'Skill 只在本次回复中生效');
                })
                ->andReturn(['content' => '已按 Skill 回复。', 'model' => 'test', 'usage' => []]);
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '@创作 Skill 帮我设计',
            'skill_ids' => [$skill->id],
        ])->assertOk()->assertJsonPath('ok', true);
    }

    public function test_ai_run_binds_to_requested_chapter_from_instruction(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'chapter-intent@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '章节识别测试']);
        Chapter::create(['novel_project_id' => $project->id, 'title' => '第一章', 'position' => 1]);
        $chapterTwo = Chapter::create(['novel_project_id' => $project->id, 'title' => '第二章', 'position' => 2]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andReturn(['content' => '已按第二章推进。', 'model' => 'test', 'usage' => []]);
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '请继续写第二章',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('ai_generation_jobs', [
            'chapter_id' => $chapterTwo->id,
        ]);

        $job = \App\Models\AiGenerationJob::firstOrFail();
        $this->assertSame(2, $job->context_snapshot['requested_chapter_index']);
        $this->assertSame('第二章', $job->context_snapshot['current_chapter']['title']);
    }

    public function test_ai_history_includes_candidate_body_from_previous_assistant_message(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'candidate-history@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '候选稿上下文测试']);
        $conversation = \App\Models\AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);
        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => '已生成候选稿，请确认是否写入正文。',
            'metadata' => [
                'candidates' => [[
                    'id' => 99,
                    'title' => '第一章候选',
                    'content' => '李毅在乱世醒来，先听见营外战鼓。',
                    'status' => 'pending',
                ]],
            ],
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->withArgs(function ($user, $project, $taskType, $messages): bool {
                    return collect($messages)->contains(function (array $message): bool {
                        return ($message['role'] ?? null) === 'assistant'
                            && str_contains($message['content'] ?? '', '第一章候选')
                            && str_contains($message['content'] ?? '', '李毅在乱世醒来');
                    });
                })
                ->andReturn(['content' => '我会接着这份候选稿继续。', 'model' => 'test', 'usage' => []]);
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '接着刚才那版继续改',
        ])->assertOk()->assertJsonPath('ok', true);
    }
}
