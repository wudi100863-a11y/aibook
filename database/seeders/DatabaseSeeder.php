<?php

namespace Database\Seeders;

use App\Models\AiSkill;
use App\Models\BillingPlan;
use App\Models\BillingSetting;
use App\Models\InvitationCode;
use App\Models\ModelConfig;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::query()->firstOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name' => '无界管理员',
            'password' => 'password',
            'role' => 'admin',
        ]);

        InvitationCode::query()->firstOrCreate([
            'code' => 'WUDI-NEICE',
        ], [
            'label' => '默认内测邀请码',
            'created_by' => $admin->id,
            'is_active' => true,
        ]);

        ModelConfig::query()->firstOrCreate([
            'name' => '五猫 OpenAI 兼容接口',
        ], [
            'base_url' => 'https://api.wucat.cc/v1',
            'api_key' => null,
            'model' => '请在后台填写模型ID',
            'purpose' => 'general',
            'is_active' => false,
        ]);

        BillingSetting::query()->firstOrCreate([], [
            'free_words_per_month' => 10000,
            'overdraft_limit_words' => 3000,
            'free_quota_enabled' => true,
            'overdraft_enabled' => true,
        ]);

        foreach ($this->billingPlans() as $plan) {
            BillingPlan::query()->updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        AiSkill::query()
            ->where('slug', 'skill')
            ->where('is_official', true)
            ->delete();

        foreach ($this->officialSkills() as $skill) {
            AiSkill::query()->updateOrCreate([
                'slug' => $skill['slug'],
            ], [
                ...$skill,
                'creator_user_id' => $admin->id,
                'review_status' => 'approved',
                'publish_status' => 'published',
                'price_cents' => 0,
                'commission_rate' => 0,
                'is_official' => true,
                'is_recommended' => true,
            ]);
        }
    }

    private function officialSkills(): array
    {
        $items = [
            [
                'name' => '创作 Skill',
                'slug' => 'creative-core-skill',
                'category' => 'writing',
                'summary' => '把普通对话转成可执行的长篇小说创作推进。',
                'description' => '适合从创意、设定、章纲、正文和资料补充之间来回推进。',
                'prompt' => '你要像长篇网文主编一样先判断用户意图，再给出最划算的推进方案。必须保护作者确认权，正文进入候选稿，长期设定需要作者确认。',
                'example' => '@创作 Skill 帮我把这个想法整理成第一卷推进方案。',
                'is_core' => true,
            ],
            [
                'name' => '正文生成 Skill',
                'slug' => 'draft-writing-skill',
                'category' => 'writing',
                'summary' => '从章节目标和节拍生成候选正文。',
                'description' => '适合日更章节，不直接写入正文。',
                'prompt' => '先确认当前章节目标、冲突、爽点和结尾钩子，再生成候选正文。输出要有连载节奏，避免替作者确认未定设定。',
                'example' => '@正文生成 按当前节拍写一版候选稿。',
            ],
            [
                'name' => '世界观 Skill',
                'slug' => 'worldbuilding-skill',
                'category' => 'world',
                'summary' => '抽取地点、势力、规则和体系。',
                'description' => '适合把聊天里的世界信息整理成长期资料。',
                'prompt' => '识别世界观对象、势力关系、规则边界和禁忌。只把作者已确认内容作为长期资料建议，未确认内容列为待选。',
                'example' => '@世界观 帮我整理这个门派体系。',
            ],
            [
                'name' => '人物状态 Skill',
                'slug' => 'character-state-skill',
                'category' => 'world',
                'summary' => '跟踪人物目标、关系、伤势和知道的信息。',
                'description' => '适合长篇连续性管理。',
                'prompt' => '按人物分别整理当前目标、关系变化、身体状态、持有资源和已知秘密，提醒可能冲突。',
                'example' => '@人物状态 检查主角和女主当前知道的信息。',
            ],
            [
                'name' => '润色改写 Skill',
                'slug' => 'polish-rewrite-skill',
                'category' => 'polish',
                'summary' => '润色文风、节奏和对白。',
                'description' => '适合不改变事实的表达优化。',
                'prompt' => '只优化语言、节奏、画面和对白张力，不改变事实、设定、人物动机和剧情因果。',
                'example' => '@润色改写 把这段写得更有压迫感。',
            ],
            [
                'name' => '伏笔检查 Skill',
                'slug' => 'foreshadow-check-skill',
                'category' => 'check',
                'summary' => '检查伏笔埋设、回收和遗忘风险。',
                'description' => '适合章节结束后的连续性检查。',
                'prompt' => '列出本章新增伏笔、延续伏笔、可回收伏笔和遗忘风险。不要把未确认猜测写成事实。',
                'example' => '@伏笔检查 看看这一章有没有漏回收的线。',
            ],
            [
                'name' => '时间线 Skill',
                'slug' => 'timeline-check-skill',
                'category' => 'check',
                'summary' => '检查事件顺序、时间跨度和冲突。',
                'description' => '适合百万字长篇避免时间错乱。',
                'prompt' => '按时间顺序整理事件，标出前后矛盾、旅程耗时、年龄和季节冲突，并给出修正建议。',
                'example' => '@时间线 检查第一卷时间是否冲突。',
            ],
            [
                'name' => '章节摘要 Skill',
                'slug' => 'chapter-summary-skill',
                'category' => 'summary',
                'summary' => '压缩章节摘要和下一章接力点。',
                'description' => '适合每章结束后沉淀记忆。',
                'prompt' => '提炼章节摘要、人物变化、世界变化、伏笔变化和下一章接力点，优先服务后续上下文。',
                'example' => '@章节摘要 总结这一章。',
            ],
            [
                'name' => '三方案 Skill',
                'slug' => 'three-options-skill',
                'category' => 'writing',
                'summary' => '为关键剧情给出三个推进方案。',
                'description' => '适合卡文或重大选择前。',
                'prompt' => '给出三个互斥推进方案，每个方案包含方向、代价、爽点、风险，并标注一个推荐。不要替作者直接定案。',
                'example' => '@三方案 主角下一步该救人还是夺城？',
            ],
        ];

        return array_map(function (array $item): array {
            return [
                ...$item,
                'is_core' => $item['is_core'] ?? false,
            ];
        }, $items);
    }

    private function billingPlans(): array
    {
        return [
            [
                'type' => 'membership',
                'slug' => 'monthly-basic',
                'name' => '基础月卡',
                'summary' => '适合稳定日更和中短篇测试。',
                'description' => '手动续费会员，月度额度到期清零。',
                'price_cents' => 1990,
                'included_words' => 200000,
                'period_days' => 30,
                'sort_order' => 10,
                'is_active' => true,
                'is_recommended' => false,
            ],
            [
                'type' => 'membership',
                'slug' => 'monthly-pro',
                'name' => '专业月卡',
                'summary' => '适合长篇连载和高频创作。',
                'description' => '手动续费会员，月度额度到期清零。',
                'price_cents' => 4990,
                'included_words' => 800000,
                'period_days' => 30,
                'sort_order' => 20,
                'is_active' => true,
                'is_recommended' => true,
            ],
            [
                'type' => 'quota_pack',
                'slug' => 'quota-pack-small',
                'name' => '小额补充包',
                'summary' => '补充 10 万字永久额度。',
                'price_cents' => 990,
                'included_words' => 100000,
                'period_days' => null,
                'sort_order' => 30,
                'is_active' => true,
                'is_recommended' => false,
            ],
            [
                'type' => 'quota_pack',
                'slug' => 'quota-pack-large',
                'name' => '长篇冲刺包',
                'summary' => '补充 50 万字永久额度。',
                'price_cents' => 3990,
                'included_words' => 500000,
                'period_days' => null,
                'sort_order' => 40,
                'is_active' => true,
                'is_recommended' => true,
            ],
        ];
    }
}
