<?php

namespace Tests\Unit;

use App\Services\AiPromptFactory;
use Tests\TestCase;

class AiPromptFactoryTest extends TestCase
{
    public function test_chat_messages_include_structured_context_and_history(): void
    {
        $messages = app(AiPromptFactory::class)->messages('chat', '继续聊主角动机', [
            'project' => ['title' => '三国'],
        ], [
            ['role' => 'assistant', 'content' => '先确定主角目标。'],
        ]);

        $this->assertSame('system', $messages[0]['role']);
        $this->assertStringContainsString('结构化上下文', $messages[1]['content']);
        $this->assertSame('assistant', $messages[2]['role']);
        $this->assertSame('继续聊主角动机', $messages[3]['content']);
    }

    public function test_chat_prompt_is_lightweight_and_does_not_force_opening_workflow(): void
    {
        $messages = app(AiPromptFactory::class)->messages('chat', '我想随便聊聊主角', [
            'project' => ['title' => '新书'],
        ]);

        $system = $messages[0]['content'];

        $this->assertStringContainsString('普通聊天模式', $system);
        $this->assertStringContainsString('最多只问 1 个关键问题', $system);
        $this->assertStringNotContainsString('真正开始写正文之前，先给用户 3 个写法选择', $system);
        $this->assertStringNotContainsString('每次写小说正文、章纲、节拍、润色或检查之前，必须先审阅', $system);
        $this->assertStringNotContainsString('按10章开书向导', $system);
    }

    public function test_draft_prompt_directly_generates_candidate_without_three_option_gate(): void
    {
        $messages = app(AiPromptFactory::class)->messages('draft', '直接写第二章', [
            'project' => ['title' => '三国'],
        ]);

        $system = $messages[0]['content'];

        $this->assertStringContainsString('直接生成候选稿', $system);
        $this->assertStringContainsString('不要先要求用户再选一次方案', $system);
        $this->assertStringNotContainsString('除非用户明确要求直接写，否则不要跳过选择', $system);
    }

    public function test_workspace_prompt_requires_chat_candidates_before_formal_chapter_writes(): void
    {
        $messages = app(AiPromptFactory::class)->messages('draft', '写第二章', [
            'project' => ['title' => 'Chat Flow'],
        ]);

        $system = $messages[0]['content'];

        $this->assertStringContainsString('AI 聊天是主创作入口', $system);
        $this->assertStringContainsString('写正文前先生成章节任务单', $system);
        $this->assertStringContainsString('正文内容只能创建候选稿', $system);
        $this->assertStringContainsString('优先使用 create_candidate', $system);
    }

    public function test_plan_prompt_can_use_three_options_when_user_is_planning(): void
    {
        $messages = app(AiPromptFactory::class)->messages('plan', '帮我设计开局', [
            'project' => ['title' => '新书'],
        ]);

        $system = $messages[0]['content'];

        $this->assertStringContainsString('规划模式', $system);
        $this->assertStringContainsString('可以给出三个互斥方案', $system);
        $this->assertStringContainsString('不能把建议当成既定设定', $system);
    }

    public function test_system_prompt_enforces_project_memory_isolation(): void
    {
        $messages = app(AiPromptFactory::class)->messages('chat', '新项目重新开始', [
            'project' => ['title' => '后汉三国'],
        ]);

        $system = $messages[0]['content'];
        $contextMessage = $messages[1]['content'];

        $this->assertStringContainsString('项目隔离规则', $system);
        $this->assertStringContainsString('不得把其他项目、其他作品、旧书资料、旧聊天记忆当成当前项目设定', $system);
        $this->assertStringContainsString('这是本次请求唯一有效的项目上下文', $contextMessage);

        foreach (['评书口吻', '定场诗', '人物赞赏', '黄巾', '白狼', '刘骨', '亭侯', '现代知识边界'] as $leakedProjectRule) {
            $this->assertStringNotContainsString($leakedProjectRule, $system);
        }
    }

    public function test_system_prompt_requires_author_confirmation_before_binding_project_rules(): void
    {
        $messages = app(AiPromptFactory::class)->messages('plan', '帮我设计开局', [
            'project' => ['title' => '新书'],
        ]);

        $system = $messages[0]['content'];

        $this->assertStringContainsString('作者确认规则', $system);
        $this->assertStringContainsString('项目内容强绑定只能由作者决定', $system);
        $this->assertStringContainsString('不能把建议当成既定设定', $system);
        $this->assertStringContainsString('才可以用 create_world_item 写入长期资料分组', $system);
    }

    public function test_skill_prompt_is_rendered_as_skill_document(): void
    {
        $messages = app(AiPromptFactory::class)->messages('chat', '@三方案 帮我选剧情方向', [
            'project' => ['title' => '新书'],
        ], [], [
            (object) [
                'name' => '三方案 Skill',
                'category' => 'writing',
                'summary' => '为剧情关键点给出三个方案',
                'description' => '适合卡文和重大剧情选择。',
                'prompt' => '给出三个互斥方案，每个方案说明代价、爽点和风险。',
                'example' => '@三方案 主角下一步该救人还是夺城？',
            ],
        ]);

        $system = $messages[0]['content'];

        $this->assertStringContainsString('类似 SKILL.md 的结构', $system);
        $this->assertStringContainsString('---', $system);
        $this->assertStringContainsString('name: 三方案 Skill', $system);
        $this->assertStringContainsString('# Skill: 三方案 Skill', $system);
        $this->assertStringContainsString('## 触发时机', $system);
        $this->assertStringContainsString('## 工作流程', $system);
        $this->assertStringContainsString('## 平台硬边界', $system);
        $this->assertStringContainsString('Skill 只在用户本次通过 @ 提到它的 AI 回复中生效', $system);
    }
}
