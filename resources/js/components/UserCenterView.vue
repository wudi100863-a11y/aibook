<template>
    <section class="studio-shell min-h-screen text-[var(--studio-text)]">
        <div class="mx-auto flex min-h-screen w-full max-w-[1480px] flex-col px-4 py-4 md:px-8 md:py-6">
            <header class="studio-topbar user-center-topbar flex flex-wrap items-center justify-between gap-3 rounded-[1.5rem] px-4 py-3 md:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="grid size-11 shrink-0 place-items-center rounded-2xl bg-[var(--studio-text)] text-white">{{ userInitial }}</div>
                    <div class="min-w-0">
                        <h1 class="truncate text-lg font-bold">无敌，今天继续写吗？</h1>
                        <p class="truncate text-xs text-[var(--studio-muted)]">会员、额度、作品与 Skill · v{{ center?.version || '1.0.8' }}</p>
                    </div>
                </div>
                <nav class="flex flex-wrap items-center gap-2">
                    <a class="user-nav-link" href="/workspace">工作台</a>
                    <button class="user-nav-link" :class="tab === 'store' ? 'user-nav-link-active' : ''" @click="tab = 'store'">会员额度</button>
                    <button class="user-nav-link" :class="tab === 'skills' ? 'user-nav-link-active' : ''" @click="tab = 'skills'">Skill</button>
                    <button class="user-nav-link" :class="tab === 'announcements' ? 'user-nav-link-active' : ''" @click="tab = 'announcements'">公告</button>
                    <button class="user-nav-link" :class="tab === 'hot' ? 'user-nav-link-active' : ''" @click="tab = 'hot'">热门</button>
                    <button class="icon-button" title="退出登录" @click="$emit('logout')">
                        <LogOut class="size-4" />
                    </button>
                </nav>
            </header>

            <p v-if="error" class="mt-4 rounded-2xl border border-[#ffd6d6] bg-[var(--studio-danger-soft)] px-4 py-3 text-sm text-[#a43f3f]">{{ error }}</p>

            <main class="min-h-0 flex-1 py-4">
                <section v-if="tab === 'home'" class="grid gap-4 xl:grid-cols-[1fr_390px]">
                    <div class="user-hero-panel">
                        <div class="grid gap-5 md:grid-cols-[120px_1fr] md:items-center">
                            <div class="grid size-24 place-items-center rounded-[1.75rem] bg-[var(--studio-accent)] text-4xl font-black text-white">
                                {{ userInitial }}
                            </div>
                            <div class="min-w-0">
                                <p class="section-title">当前用户</p>
                                <h2 class="mt-2 break-words text-3xl font-black md:text-4xl">{{ user.name }}</h2>
                                <p class="mt-3 text-sm leading-6 text-[var(--studio-muted)]">专注长篇小说创作，最近项目 {{ center?.recent_projects?.[0]?.title || '等待开启' }}</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <span class="status-pill">创作中 {{ center?.stats?.projects || 0 }} 部</span>
                                    <span class="status-pill">剩余 {{ formatNumber(center?.stats?.available_words || 0) }} 字</span>
                                    <span class="status-pill">AI 调用 {{ center?.stats?.ai_calls || 0 }} 次</span>
                                    <span class="status-pill">已购 Skill {{ center?.stats?.owned_skills || 0 }} 个</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="user-balance-panel">
                        <p class="section-title">生成字数额度</p>
                        <strong class="mt-3 block text-4xl">{{ formatNumber(center?.stats?.available_words || 0) }}</strong>
                        <p class="mt-2 text-sm text-[var(--studio-muted)]">会员、免费额度、额度包和小额透支统一折算为可生成字数。</p>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button class="primary-button" @click="tab = 'store'">购买额度</button>
                            <button class="secondary-button" @click="tab = 'store'">用量记录</button>
                        </div>
                    </div>

                    <div class="xl:col-span-2 grid gap-3 md:grid-cols-4">
                        <div class="user-metric-card"><span>会员额度</span><strong>{{ formatNumber(center?.stats?.subscription_words_remaining || 0) }}</strong></div>
                        <div class="user-metric-card"><span>免费额度</span><strong>{{ formatNumber(center?.stats?.free_words_remaining || 0) }}</strong></div>
                        <div class="user-metric-card"><span>额度包余额</span><strong>{{ formatNumber(center?.stats?.pack_words_remaining || 0) }}</strong></div>
                        <div class="user-metric-card"><span>透支使用</span><strong>{{ formatNumber(center?.stats?.overdraft_used_words || 0) }} / {{ formatNumber(center?.stats?.overdraft_limit_words || 0) }}</strong></div>
                    </div>

                    <div class="xl:col-span-2">
                        <div class="mb-3 flex items-end justify-between">
                            <div>
                                <h2 class="text-2xl font-black">服务入口</h2>
                                <p class="mt-1 text-sm text-[var(--studio-muted)]">点击卡片进入对应页面。</p>
                            </div>
                        </div>
                        <div class="grid gap-3 md:grid-cols-2">
                            <button v-for="entry in entries" :key="entry.value" class="user-entry-card" @click="tab = entry.value">
                                <span class="user-entry-icon">{{ entry.icon }}</span>
                                <span class="min-w-0 text-left">
                                    <strong class="block text-lg">{{ entry.title }}</strong>
                                    <span class="mt-1 block text-sm text-[var(--studio-muted)]">{{ entry.summary }}</span>
                                </span>
                                <span class="ml-auto text-xl text-[var(--studio-muted)]">›</span>
                            </button>
                        </div>
                    </div>
                </section>

                <section v-else-if="tab === 'skills'" class="grid gap-4 lg:grid-cols-[260px_1fr]">
                    <aside class="user-side-panel">
                        <p class="section-title">分类</p>
                        <button v-for="category in skillCategories" :key="category.value" class="user-category-button" :class="skillCategory === category.value ? 'user-category-active' : ''" @click="skillCategory = category.value">
                            {{ category.label }}
                        </button>
                        <div class="mt-8 rounded-2xl bg-[var(--studio-accent-soft)] p-4">
                            <h3 class="font-bold">我的 Skill</h3>
                            <p class="mt-2 text-3xl font-black">{{ center?.stats?.owned_skills || 0 }}</p>
                            <p class="mt-1 text-xs text-[var(--studio-muted)]">已拥有，聊天里输入 @ 可临时启用。</p>
                        </div>
                    </aside>

                    <div class="user-content-panel">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-3xl font-black">Skill</h2>
                                <p class="mt-1 text-sm text-[var(--studio-muted)]">以技能库方式呈现 AI 写作能力：浏览、收藏、提交，聊天里 @ 即可临时启用。</p>
                            </div>
                            <button class="primary-button" @click="showSubmitSkill = true">提交 Skill</button>
                        </div>
                        <label class="mb-4 flex items-center gap-2 rounded-2xl border border-[var(--studio-border)] bg-white px-4 py-3">
                            <Search class="size-4 text-[var(--studio-muted)]" />
                            <input v-model="skillSearch" class="min-w-0 flex-1 bg-transparent text-sm outline-none" placeholder="搜索 Skill 名称、能力或场景">
                        </label>
                        <div class="grid gap-3 xl:grid-cols-2">
                            <article v-for="skill in filteredSkills" :key="skill.id" class="skill-card">
                                <div class="flex items-start gap-3">
                                    <div class="grid size-12 shrink-0 place-items-center rounded-2xl bg-[var(--studio-accent)] font-black text-white">{{ skill.name.slice(0, 1) }}</div>
                                    <div class="min-w-0">
                                        <h3 class="truncate text-lg font-black">{{ skill.name }}</h3>
                                        <p class="mt-1 text-sm text-[var(--studio-muted)]">{{ skill.summary }}</p>
                                    </div>
                                </div>
                                <p class="mt-4 line-clamp-3 text-sm leading-6 text-[var(--studio-soft)]">{{ skill.description || skill.prompt }}</p>
                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <span class="status-pill">{{ categoryLabel(skill.category) }}</span>
                                    <span class="status-pill">{{ skill.owned ? '可用' : '审核后开放' }}</span>
                                    <span v-if="skill.is_official" class="status-pill">官方</span>
                                </div>
                                <div class="mt-4 flex gap-2">
                                    <button class="primary-button" @click="handleSkillPrimary(skill)">详情</button>
                                    <button class="secondary-button" @click="favoriteSkill(skill)">{{ skill.favorited ? '已收藏' : '收藏' }}</button>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>

                <section v-else-if="tab === 'store'" class="user-content-panel">
                    <h2 class="text-3xl font-black">会员与额度</h2>
                    <p class="mt-2 text-sm text-[var(--studio-muted)]">会员送月度额度，额度包永久有效。生成成功后按输出字数扣，失败自动退回预留额度。</p>

                    <h3 class="mt-6 text-xl font-black">会员套餐</h3>
                    <div class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <article v-for="plan in center?.plans?.subscriptions || []" :key="plan.id" class="skill-card">
                            <h4 class="text-lg font-black">{{ plan.name }}</h4>
                            <p class="mt-2 text-sm text-[var(--studio-muted)]">{{ plan.summary }}</p>
                            <strong class="mt-4 block text-3xl">{{ formatMoney(plan.price_cents) }}</strong>
                            <p class="mt-1 text-sm text-[var(--studio-soft)]">{{ formatNumber(plan.included_words) }} 字 / {{ plan.period_days || 30 }} 天</p>
                            <button class="primary-button mt-4" @click="buyMembership(plan)">微信购买</button>
                        </article>
                    </div>

                    <h3 class="mt-8 text-xl font-black">额度包</h3>
                    <div class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <article v-for="plan in center?.plans?.quota_packs || []" :key="plan.id" class="skill-card">
                            <h4 class="text-lg font-black">{{ plan.name }}</h4>
                            <p class="mt-2 text-sm text-[var(--studio-muted)]">{{ plan.summary }}</p>
                            <strong class="mt-4 block text-3xl">{{ formatMoney(plan.price_cents) }}</strong>
                            <p class="mt-1 text-sm text-[var(--studio-soft)]">永久增加 {{ formatNumber(plan.included_words) }} 字</p>
                            <button class="primary-button mt-4" @click="buyQuotaPack(plan)">微信购买</button>
                        </article>
                    </div>

                    <div class="mt-8 grid gap-3 md:grid-cols-2">
                        <div class="rounded-2xl border border-[var(--studio-border)] bg-white p-4">
                            <h3 class="font-bold">最近额度流水</h3>
                            <div class="mt-3 grid gap-2 text-sm text-[var(--studio-muted)]">
                                <p v-for="item in center?.recent_ledgers || []" :key="item.id" class="flex justify-between gap-3 rounded-xl bg-[var(--studio-subtle)] px-3 py-2">
                                    <span>{{ item.reason || item.source }}</span>
                                    <strong :class="item.words_delta >= 0 ? 'text-[var(--studio-success)]' : 'text-[var(--studio-soft)]'">{{ item.words_delta >= 0 ? '+' : '' }}{{ formatNumber(item.words_delta) }}</strong>
                                </p>
                                <p v-if="!center?.recent_ledgers?.length" class="empty-note">暂无额度流水。</p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-[var(--studio-border)] bg-white p-4">
                            <h3 class="font-bold">最近订单</h3>
                            <div class="mt-3 grid gap-2 text-sm text-[var(--studio-muted)]">
                                <p v-for="order in center?.recent_orders || []" :key="order.id" class="flex justify-between gap-3 rounded-xl bg-[var(--studio-subtle)] px-3 py-2">
                                    <span>{{ order.order_no }}</span>
                                    <strong>{{ order.status }}</strong>
                                </p>
                                <p v-if="!center?.recent_orders?.length" class="empty-note">暂无订单。</p>
                            </div>
                        </div>
                    </div>

                    <h3 class="mt-8 text-xl font-black">创作者收益</h3>
                    <div class="mt-4 grid gap-3 md:grid-cols-3">
                        <div class="user-metric-card"><span>可提现收益</span><strong>{{ formatMoney(center?.stats?.available_earnings_cents || 0) }}</strong></div>
                        <div class="user-metric-card"><span>提现处理中</span><strong>{{ formatMoney(center?.stats?.pending_payouts_cents || 0) }}</strong></div>
                        <div class="user-metric-card"><span>已购 Skill</span><strong>{{ center?.stats?.owned_skills || 0 }}</strong></div>
                    </div>
                    <form class="mt-5 grid gap-3 rounded-2xl border border-[var(--studio-border)] bg-white p-4" @submit.prevent="createPayout">
                        <h3 class="font-bold">提现申请</h3>
                        <input v-model.number="payoutForm.amount_yuan" class="field-control" type="number" min="1" placeholder="提现金额（元）">
                        <input v-model="payoutForm.account_name" class="field-control" placeholder="收款人姓名">
                        <input v-model="payoutForm.account_type" class="field-control" placeholder="收款方式：微信 / 支付宝 / 银行卡">
                        <input v-model="payoutForm.account_identifier" class="field-control" placeholder="收款账号">
                        <button class="primary-button">提交提现申请</button>
                    </form>
                </section>

                <section v-else-if="tab === 'announcements'" class="user-content-panel">
                    <h2 class="text-3xl font-black">公告内容</h2>
                    <div class="mt-4 grid gap-3">
                        <article v-for="item in center?.announcements || []" :key="item.id" class="rounded-2xl border border-[var(--studio-border)] bg-white p-4">
                            <h3 class="text-lg font-bold">{{ item.title }}</h3>
                            <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-[var(--studio-muted)]">{{ item.body }}</p>
                        </article>
                        <p v-if="!center?.announcements?.length" class="empty-note">暂无公告。</p>
                    </div>
                </section>

                <section v-else class="user-content-panel">
                    <h2 class="text-3xl font-black">热门小说</h2>
                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <article v-for="novel in hotNovels" :key="novel.title" class="hot-novel-card">
                            <div class="grid size-24 place-items-center rounded-2xl bg-[var(--studio-accent)] font-black text-white">封面</div>
                            <div class="min-w-0">
                                <h3 class="line-clamp-2 text-lg font-black">{{ novel.title }}</h3>
                                <p class="mt-1 text-sm text-[var(--studio-muted)]">作者：{{ novel.author }}</p>
                                <p class="mt-3 text-sm leading-6 text-[var(--studio-soft)]">{{ novel.summary }}</p>
                            </div>
                        </article>
                    </div>
                </section>
            </main>

            <footer class="py-3 text-center text-xs text-[var(--studio-muted)]">AI 小说工具 v{{ center?.version || '1.0.8' }}</footer>
        </div>

        <div v-if="selectedSkill" class="drawer-backdrop fixed inset-0 z-50" @click.self="selectedSkill = null">
            <aside class="drawer-panel ml-auto flex h-full w-full max-w-lg flex-col overflow-auto p-6">
                <button class="icon-button self-end" @click="selectedSkill = null"><X class="size-4" /></button>
                <h2 class="mt-3 text-3xl font-black">{{ selectedSkill.name }}</h2>
                <p class="mt-2 text-[var(--studio-muted)]">{{ selectedSkill.summary }}</p>
                <div class="mt-5 rounded-2xl bg-[var(--studio-subtle)] p-4 text-sm leading-7 text-[var(--studio-soft)]">
                    <p class="font-bold text-[var(--studio-text)]">适用场景</p>
                    <p class="mt-2 whitespace-pre-wrap">{{ selectedSkill.description || selectedSkill.summary }}</p>
                </div>
                <div class="mt-4 rounded-2xl border border-[var(--studio-border)] bg-white p-4">
                    <p class="font-bold text-[var(--studio-text)]">AI 读取的 Skill 文档</p>
                    <pre class="mt-3 max-h-[420px] overflow-auto whitespace-pre-wrap text-xs leading-6 text-[var(--studio-soft)] scrollbar-thin">{{ selectedSkill.prompt_document || selectedSkill.prompt }}</pre>
                </div>
                <p class="mt-4 text-sm text-[var(--studio-muted)]">聊天中输入：@{{ selectedSkill.name }}，即可在本次 AI 回复里临时启用。</p>
                <p v-if="!selectedSkill.owned" class="mt-5 rounded-2xl bg-[var(--studio-accent-soft)] px-4 py-3 text-sm text-[var(--studio-soft)]">1.0.8 内测阶段 Skill 以免费和审核开放为主，付费交易暂缓。</p>
            </aside>
        </div>

        <div v-if="showSubmitSkill" class="drawer-backdrop fixed inset-0 z-50" @click.self="showSubmitSkill = false">
            <form class="drawer-panel ml-auto flex h-full w-full max-w-xl flex-col gap-3 overflow-auto p-6" @submit.prevent="createSkill">
                <button type="button" class="icon-button self-end" @click="showSubmitSkill = false"><X class="size-4" /></button>
                <h2 class="text-3xl font-black">提交 Skill</h2>
                <input v-model="skillForm.name" class="field-control" placeholder="Skill 名称">
                <select v-model="skillForm.category" class="field-control">
                    <option v-for="category in skillCategories.filter((item) => item.value)" :key="category.value" :value="category.value">{{ category.label }}</option>
                </select>
                <input v-model="skillForm.summary" class="field-control" placeholder="一句话能力说明">
                <textarea v-model="skillForm.description" class="field-control min-h-24" placeholder="适用场景，例如：适合卡文时设计三个互斥推进方向"></textarea>
                <div class="rounded-2xl border border-[var(--studio-border)] bg-[var(--studio-subtle)] p-3 text-xs leading-6 text-[var(--studio-muted)]">
                    Skill 会按类似 SKILL.md 的文档注入给 AI。可以直接写工作流程，也可以点下面按钮填入完整模板。
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="secondary-button" @click="fillSkillTemplate">填入 Skill 文档模板</button>
                    <button type="button" class="secondary-button" @click="skillForm.prompt = ''">清空文档</button>
                </div>
                <textarea v-model="skillForm.prompt" class="field-control min-h-72 font-mono text-xs leading-6" placeholder="写这个 Skill 的触发时机、能力边界、工作流程、输出格式和示例"></textarea>
                <input v-model.number="skillForm.price_yuan" class="field-control" type="number" min="0" placeholder="一次性价格（元）">
                <button class="primary-button">提交审核</button>
            </form>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
    createMembershipOrder,
    createQuotaPackOrder,
    createSkillPurchaseOrder,
    fetchUserCenter,
    listSkills,
    submitPayoutRequest,
    submitSkill,
    toggleSkillFavorite,
} from '../services/userCenterApi';

const props = defineProps({
    user: { type: Object, required: true },
});
defineEmits(['logout']);

const tab = ref('home');
const center = ref(null);
const skills = ref([]);
const error = ref('');
const selectedSkill = ref(null);
const showSubmitSkill = ref(false);
const skillSearch = ref('');
const skillCategory = ref('');
const payoutForm = reactive({ amount_yuan: null, account_name: '', account_type: '', account_identifier: '' });
const skillForm = reactive({ name: '', category: 'writing', summary: '', description: '', prompt: '', price_yuan: 0 });
const skillCategories = [
    { value: '', label: '全部 Skill' },
    { value: 'writing', label: '写作生成' },
    { value: 'world', label: '设定记忆' },
    { value: 'polish', label: '润色改写' },
    { value: 'check', label: '检查摘要' },
    { value: 'summary', label: '章节摘要' },
    { value: 'other', label: '其他' },
];
const entries = [
    { value: 'store', icon: '额', title: '会员额度', summary: '购买会员、额度包，查看订单和生成字数流水。' },
    { value: 'skills', icon: 'S', title: 'Skill', summary: '像技能库一样浏览、收藏和提交 AI 写作能力。' },
    { value: 'announcements', icon: '告', title: '公告内容', summary: '系统维护、版本更新、活动通知与详情阅读。' },
    { value: 'hot', icon: '热', title: '热门小说', summary: '榜单、分类、作品卡片与阅读热度。' },
];
const hotNovels = [
    { title: '乱世风起黄天策', author: '无界写作者', summary: '黄天符现世，少年在乱世里寻找新的秩序与盟友。' },
    { title: '星门尽头', author: '南窗', summary: '舰队穿过最后一扇星门，发现文明残响。' },
    { title: '旧城档案', author: '澄明', summary: '旧城档案室里，每一页失踪记录都指向同一场雨夜。' },
    { title: '长标题作品名换行示例不挤压卡片布局', author: '青灯', summary: '长标题拆成两行，简介仍然保留可阅读空间。' },
];
const userInitial = computed(() => props.user.name?.slice(0, 1) || '无');
const filteredSkills = computed(() => {
    const keyword = skillSearch.value.trim();
    return skills.value.filter((skill) => {
        const matchesCategory = !skillCategory.value || skill.category === skillCategory.value;
        const matchesSearch = !keyword || `${skill.name}${skill.summary}${skill.description}`.includes(keyword);
        return matchesCategory && matchesSearch;
    });
});

watch(tab, async (value) => {
    if (value === 'skills' && skills.value.length === 0) {
        await loadSkills();
    }
});

async function load() {
    error.value = '';
    try {
        center.value = await fetchUserCenter();
    } catch (exception) {
        error.value = exception.message || '用户中心加载失败';
    }
}

async function loadSkills() {
    try {
        const data = await listSkills();
        skills.value = data.skills || [];
    } catch (exception) {
        error.value = exception.message || 'Skill 加载失败';
    }
}

async function favoriteSkill(skill) {
    const data = await toggleSkillFavorite(skill.id);
    skill.favorited = data.favorited;
}

function handleSkillPrimary(skill) {
    if (skill.owned) {
        selectedSkill.value = skill;
        return;
    }

    selectedSkill.value = skill;
}

async function purchaseSkill(skill, channel) {
    try {
        const data = await createSkillPurchaseOrder(skill.id, channel);
        if (data.purchase) {
            skill.owned = true;
            await load();
        } else {
            error.value = data.payment?.message || '订单已创建，请继续支付。';
        }
    } catch (exception) {
        error.value = exception.message || '购买失败';
    }
}

async function buyMembership(plan) {
    try {
        const data = await createMembershipOrder(plan.id, 'wechat');
        error.value = data.payment?.message || '会员订单已创建，请继续支付。';
        await load();
    } catch (exception) {
        error.value = exception.message || '会员订单创建失败';
    }
}

async function buyQuotaPack(plan) {
    try {
        const data = await createQuotaPackOrder(plan.id, 'wechat');
        error.value = data.payment?.message || '额度包订单已创建，请继续支付。';
        await load();
    } catch (exception) {
        error.value = exception.message || '额度包订单创建失败';
    }
}

async function createPayout() {
    try {
        await submitPayoutRequest({
            amount_cents: Math.round(Number(payoutForm.amount_yuan || 0) * 100),
            account_name: payoutForm.account_name,
            account_type: payoutForm.account_type,
            account_identifier: payoutForm.account_identifier,
        });
        Object.assign(payoutForm, { amount_yuan: null, account_name: '', account_type: '', account_identifier: '' });
        await load();
    } catch (exception) {
        error.value = exception.message || '提现申请失败';
    }
}

async function createSkill() {
    try {
        await submitSkill({
            name: skillForm.name,
            category: skillForm.category,
            summary: skillForm.summary,
            description: skillForm.description,
            prompt: skillForm.prompt,
            price_cents: Math.round(Number(skillForm.price_yuan || 0) * 100),
        });
        Object.assign(skillForm, { name: '', category: 'writing', summary: '', description: '', prompt: '', price_yuan: 0 });
        showSubmitSkill.value = false;
        error.value = 'Skill 已提交审核，审核通过后可进入市场。';
        await loadSkills();
    } catch (exception) {
        error.value = exception.message || 'Skill 提交失败';
    }
}

function fillSkillTemplate() {
    const name = skillForm.name.trim() || '我的 Skill';
    const summary = skillForm.summary.trim() || '一句话说明这个 Skill 解决什么问题';
    const description = skillForm.description.trim() || '说明适合什么创作场景，以及不适合什么场景';

    skillForm.prompt = `# Skill: ${name}

## 触发时机
- 用户在聊天输入中使用 @${name} 时启用。
- 适合场景：${description}

## 能力边界
- 只影响本次 AI 回复，不写入项目长期强设定。
- 不替作者决定世界规则、人物命运、长期伏笔或文风禁忌。
- 不直接写入正式正文；需要生成内容时先进入候选稿或等待作者确认。

## 工作流程
1. 先读取当前项目资料、当前章节和最近对话，判断用户真正想推进什么。
2. 按“${summary}”这个目标给出可执行结果。
3. 如果涉及关键创作选择，先给三个方案，并标注一个“（推荐）”。
4. 如果产生可沉淀资料，只建议写入正确资料分组，不把未确认方案当成事实。

## 输出格式
- 使用自然简体中文。
- 少用英文术语和内部字段名。
- 需要选择时使用：选项一、选项二、选项三、推荐理由。
- 需要生成正文时，明确这是候选稿。

## 示例
用户：@${name} 请基于当前项目帮我推进这一段。
AI：先说明参考了哪些资料，再按这个 Skill 的流程给出结果。`;
}

function formatNumber(value) {
    return new Intl.NumberFormat('zh-CN').format(Number(value || 0));
}

function formatMoney(cents) {
    return `¥ ${(Number(cents || 0) / 100).toFixed(2)}`;
}

function categoryLabel(value) {
    return skillCategories.find((item) => item.value === value)?.label || 'Skill';
}

onMounted(async () => {
    await load();
});
</script>
