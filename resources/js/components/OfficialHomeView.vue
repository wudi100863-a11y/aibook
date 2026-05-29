<template>
    <section class="official-home min-h-screen overflow-hidden text-[#111827]">
        <header class="official-nav">
            <button class="official-brand" type="button" @click="go('/')">
                <span class="official-brand-mark">
                    <BookOpen class="size-5" />
                </span>
                <span>
                    <strong>墨境 AI</strong>
                    <small>长篇小说操作系统</small>
                </span>
            </button>
            <nav class="official-nav-links" aria-label="官网导航">
                <a href="#product">产品</a>
                <a href="#flow">流程</a>
                <a href="#skills">Skill</a>
                <a href="#pricing">会员</a>
            </nav>
            <div class="official-nav-actions">
                <button class="official-ghost-button" type="button" @click="go(user ? '/workspace' : '/login')">
                    {{ user ? '进入工作台' : '登录' }}
                </button>
                <button class="official-primary-button" type="button" @click="go(user ? '/workspace' : '/login')">
                    {{ user ? '继续创作' : '申请内测' }}
                </button>
            </div>
        </header>

        <main>
            <section class="official-hero">
                <div class="official-hero-copy">
                    <h1>长篇小说，不该靠复制粘贴管理上下文</h1>
                    <p>
                        墨境 AI 把创意、资料、章节、候选稿、Skill 和生成字数额度连接成一个持续运行的写作工作台。
                        作者确认每一次正文写入，系统沉淀每一次世界变化。
                    </p>
                    <div class="official-hero-actions">
                        <button class="official-primary-button official-large-button" type="button" @click="go(user ? '/workspace' : '/login')">
                            {{ user ? '进入创作工作台' : '申请邀请码' }}
                            <ChevronRight class="size-4" />
                        </button>
                        <a class="official-ghost-button official-large-button" href="#product">
                            观看工作台演示
                        </a>
                    </div>
                </div>

                <div id="product" class="official-stage-shell reveal-card">
                    <div class="official-stage">
                        <div class="official-window-bar">
                            <span class="official-window-dot bg-[#ff6b6b]"></span>
                            <span class="official-window-dot bg-[#ffc04d]"></span>
                            <span class="official-window-dot bg-[#30a46c]"></span>
                            <strong>《云城未眠》 / 第十二章 · 雨夜起兵</strong>
                            <span class="official-status-pill">
                                <span></span>
                                生成中 {{ activeProgress }}%
                            </span>
                        </div>

                        <div class="official-workbench-preview">
                            <aside class="official-preview-panel official-preview-library">
                                <p class="official-mini-title">资料库</p>
                                <label class="official-search-fake">
                                    <Search class="size-3.5" />
                                    人物 / 伏笔 / 地点
                                </label>
                                <button v-for="item in libraryItems" :key="item.label" class="official-library-row" type="button" :class="{ active: item.active }">
                                    <span>{{ item.label }}</span>
                                    <strong>命中 {{ item.count }}</strong>
                                </button>
                                <div class="official-archive-card">
                                    <Check class="size-4" />
                                    <span>自动归档 +3</span>
                                </div>
                            </aside>

                            <section class="official-preview-panel official-preview-chat">
                                <p class="official-mini-title">AI Chat</p>
                                <div class="official-message user">基于当前章，写三种雨夜起兵方案。</div>
                                <div class="official-message ai">
                                    <strong>方案 B 更适合压迫感</strong>
                                    <span>已引用 12 条设定与 2 条伏笔</span>
                                </div>
                                <div class="official-generating-card">
                                    <span>正在扩写候选稿...</span>
                                    <div><i :style="{ width: `${activeProgress}%` }"></i></div>
                                </div>
                                <div class="official-command-line">/正文生成 引用：人物、城市、军械库</div>
                            </section>

                            <section class="official-preview-panel official-preview-editor">
                                <p class="official-mini-title">Chapter Editor</p>
                                <h2>第十二章 · 雨夜起兵</h2>
                                <div class="official-text-lines">
                                    <span v-for="line in 7" :key="line" :style="{ width: `${92 - line * 5}%` }"></span>
                                </div>
                                <small>正文 4,820 字 · 已保存</small>
                            </section>

                            <aside class="official-preview-panel official-preview-candidate">
                                <p class="official-mini-title">Candidate</p>
                                <article>
                                    <strong>候选稿 02</strong>
                                    <span>雨声压住马蹄声，城门火把忽明忽暗...</span>
                                </article>
                                <button class="official-primary-button" type="button">采纳正文</button>
                                <div class="official-candidate-actions">
                                    <button type="button">替换</button>
                                    <button type="button">丢弃</button>
                                </div>
                                <p class="official-green-note">采纳后更新资料库</p>
                            </aside>
                        </div>

                        <div class="official-progress-track">
                            <span v-for="(step, index) in flowSteps" :key="step" :class="{ done: index <= activeStep }">
                                <i></i>{{ step }}
                            </span>
                        </div>
                    </div>

                    <div class="official-floating-card official-float-left">
                        <strong>资料自动归档</strong>
                        <span>新增：军械库 / 城门守卫 / 暗号</span>
                    </div>
                    <div class="official-floating-card official-float-right">
                        <strong>本章流程</strong>
                        <span>候选稿已生成，等待作者确认</span>
                    </div>
                </div>
            </section>

            <section id="flow" class="official-section">
                <div class="official-section-heading reveal-card">
                    <h2>从一句灵感，推进到可连载章节</h2>
                    <p>官网不是展示静态功能，而是展示长篇创作真正会发生的工作流。</p>
                </div>
                <div class="official-flow-grid">
                    <article v-for="(step, index) in flowCards" :key="step.title" class="official-flow-card reveal-card" :style="{ '--delay': `${index * 90}ms` }">
                        <span>{{ index + 1 }}</span>
                        <h3>{{ step.title }}</h3>
                        <p>{{ step.summary }}</p>
                    </article>
                </div>
            </section>

            <section id="skills" class="official-section official-split-section">
                <div class="official-product-story reveal-card">
                    <h2>Skill 只增强本次请求，不污染项目设定</h2>
                    <p>
                        用户在聊天中输入 @Skill，AI 会临时加载对应 Skill 文档。它可以改变本次分析方式和输出结构，
                        但不能绕过候选稿确认，也不能替作者把未确认内容写成长期设定。
                    </p>
                    <div class="official-skill-terminal">
                        <span>@三方案 Skill</span>
                        <p>给出三个互斥推进方向，并标注推荐方案。</p>
                    </div>
                </div>
                <div class="official-skill-stack reveal-card">
                    <article v-for="skill in skills" :key="skill.name">
                        <strong>{{ skill.name }}</strong>
                        <span>{{ skill.summary }}</span>
                    </article>
                </div>
            </section>

            <section class="official-section">
                <div class="official-section-heading reveal-card">
                    <h2>为百万字长篇保留连续性</h2>
                    <p>每章写作都围绕资料、流程、候选稿和用量状态，减少“聊着聊着就串项目”的风险。</p>
                </div>
                <div class="official-capability-grid">
                    <article v-for="capability in capabilities" :key="capability.title" class="official-capability-card reveal-card">
                        <component :is="capability.icon" class="size-5" />
                        <h3>{{ capability.title }}</h3>
                        <p>{{ capability.summary }}</p>
                    </article>
                </div>
            </section>

            <section id="pricing" class="official-cta-section reveal-card">
                <div>
                    <h2>1.0.8 内测：会员订阅 + 生成字数额度包</h2>
                    <p>失败不扣字数，成功按可见输出扣除。先邀请制控制成本，再逐步开放正式商业化。</p>
                </div>
                <div class="official-cta-actions">
                    <button class="official-primary-button official-large-button" type="button" @click="go(user ? '/workspace' : '/login')">
                        {{ user ? '进入工作台' : '申请内测' }}
                    </button>
                    <button class="official-ghost-button official-large-button" type="button" @click="go('/user')">
                        查看用户中心
                    </button>
                </div>
            </section>
        </main>

        <footer class="official-footer">
            <span>墨境 AI · v1.0.8</span>
            <nav>
                <a href="/login">登录</a>
                <a href="/user">用户中心</a>
                <a href="/admin">后台</a>
                <a href="#">隐私协议</a>
                <a href="#">服务条款</a>
            </nav>
        </footer>
    </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { BookOpen, Bot, Check, ChevronRight, Layers3, ListChecks, Search, ShieldCheck, Sparkles } from 'lucide-vue-next';

defineProps({
    user: { type: Object, default: null },
});

const emit = defineEmits(['navigate']);
const tick = ref(0);
let timer = null;
let observer = null;

const flowSteps = ['创意输入', '三方案', '候选稿', '采纳正文', '更新资料库'];
const libraryItems = [
    { label: '人物关系', count: 8, active: true },
    { label: '世界观', count: 5, active: false },
    { label: '伏笔线索', count: 3, active: false },
];
const flowCards = [
    { title: '创意输入', summary: '作者用自然语言描述灵感，不需要先整理成完整大纲。' },
    { title: '三方案选择', summary: 'AI 先给三个划算写法，推荐一个，但不替作者定案。' },
    { title: '候选稿生成', summary: '生成内容先进入候选稿，确认后才进入正式正文。' },
    { title: '资料沉淀', summary: '人物、世界、伏笔、时间线按分组更新，减少长篇遗忘。' },
];
const skills = [
    { name: '创作 Skill', summary: '把普通聊天转成可执行的小说推进。' },
    { name: '正文生成', summary: '按章节目标和节拍生成候选正文。' },
    { name: '伏笔检查', summary: '检查埋设、回收和遗忘风险。' },
    { name: '时间线', summary: '追踪事件顺序、跨度和冲突。' },
];
const capabilities = [
    { icon: BookOpen, title: '结构化记忆', summary: '章节正文不全量塞给模型，而是组合设定、摘要、人物状态和伏笔。' },
    { icon: ListChecks, title: '章级流程', summary: '资料审阅、三方案、候选稿、采纳正文和一致性检查可追踪。' },
    { icon: Bot, title: '对话驱动工作台', summary: '正常聊天也能推进资料、章节、候选稿和流程状态。' },
    { icon: Layers3, title: '候选稿机制', summary: 'AI 生成不直接覆盖正文，作者确认后才写入。' },
    { icon: Sparkles, title: 'Skill 临时增强', summary: '@Skill 只影响本次请求，不污染长期设定。' },
    { icon: ShieldCheck, title: '额度与稳定性', summary: '队列生成、失败提示、成功后按输出字数扣额度。' },
];
const activeStep = computed(() => tick.value % flowSteps.length);
const activeProgress = computed(() => 48 + ((tick.value * 8) % 45));

function go(path) {
    emit('navigate', path);
}

function revealVisibleCards() {
    if (!('IntersectionObserver' in window)) {
        document.querySelectorAll('.reveal-card').forEach((node) => node.classList.add('is-visible'));
        return;
    }

    observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
            }
        });
    }, { threshold: 0.16 });

    document.querySelectorAll('.reveal-card').forEach((node) => observer.observe(node));
}

onMounted(() => {
    timer = window.setInterval(() => {
        tick.value += 1;
    }, 1700);
    revealVisibleCards();
});

onBeforeUnmount(() => {
    if (timer) {
        window.clearInterval(timer);
    }

    if (observer) {
        observer.disconnect();
    }
});
</script>

<style scoped>
.official-home {
    background:
        radial-gradient(circle at 18% 18%, rgba(10, 132, 255, 0.09), transparent 30%),
        radial-gradient(circle at 82% 12%, rgba(48, 164, 108, 0.08), transparent 28%),
        linear-gradient(180deg, #f8fafc 0%, #f3f7fb 38%, #f7f9fb 72%, #eef3f7 100%);
}

.official-nav {
    position: sticky;
    top: 1rem;
    z-index: 30;
    display: flex;
    width: min(1180px, calc(100% - 2rem));
    min-height: 4.5rem;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin: 1rem auto 0;
    border: 1px solid rgba(223, 232, 241, 0.92);
    border-radius: 1.5rem;
    background: rgba(255, 255, 255, 0.78);
    padding: 0.8rem 1rem;
    box-shadow: 0 18px 38px rgba(23, 32, 51, 0.1);
    backdrop-filter: blur(22px);
}

.official-brand {
    display: inline-flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
    text-align: left;
}

.official-brand-mark {
    display: grid;
    width: 2.55rem;
    height: 2.55rem;
    place-items: center;
    border-radius: 0.9rem;
    background: #111827;
    color: #fff;
}

.official-brand strong,
.official-brand small {
    display: block;
}

.official-brand strong {
    font-size: 1rem;
    font-weight: 900;
}

.official-brand small {
    margin-top: 0.12rem;
    color: #667386;
    font-size: 0.73rem;
}

.official-nav-links {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    border-radius: 1rem;
    background: rgba(238, 245, 253, 0.62);
    padding: 0.25rem;
}

.official-nav-links a {
    border-radius: 0.8rem;
    padding: 0.62rem 0.85rem;
    color: #536171;
    font-size: 0.88rem;
    font-weight: 750;
    transition: background-color 160ms ease, color 160ms ease, transform 160ms ease;
}

.official-nav-links a:hover {
    background: #fff;
    color: #0a84ff;
    transform: translateY(-1px);
}

.official-nav-actions,
.official-hero-actions,
.official-cta-actions {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.official-primary-button,
.official-ghost-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    min-height: 2.55rem;
    border-radius: 0.95rem;
    padding: 0.72rem 1rem;
    font-size: 0.88rem;
    font-weight: 850;
    line-height: 1;
    transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease, border-color 180ms ease;
}

.official-primary-button {
    border: 1px solid #0a84ff;
    background: linear-gradient(135deg, #0a84ff, #4aa3ff);
    color: #fff;
    box-shadow: 0 16px 28px rgba(10, 132, 255, 0.22);
}

.official-ghost-button {
    border: 1px solid #d7e1eb;
    background: rgba(255, 255, 255, 0.86);
    color: #263243;
}

.official-primary-button:hover,
.official-ghost-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 34px rgba(23, 32, 51, 0.12);
}

.official-large-button {
    min-height: 3rem;
    border-radius: 1.05rem;
    padding-inline: 1.18rem;
}

.official-hero {
    display: grid;
    width: min(1280px, calc(100% - 2rem));
    gap: 3rem;
    margin: 0 auto;
    padding: 4.5rem 0 5rem;
}

.official-hero-copy {
    display: grid;
    justify-items: center;
    text-align: center;
}

.official-hero-copy h1 {
    max-width: 920px;
    font-size: clamp(2.55rem, 6vw, 5.2rem);
    font-weight: 950;
    line-height: 1.05;
    letter-spacing: 0;
}

.official-hero-copy p {
    max-width: 760px;
    margin-top: 1.35rem;
    color: #536171;
    font-size: clamp(1rem, 1.8vw, 1.25rem);
    line-height: 1.9;
}

.official-hero-actions {
    margin-top: 2rem;
    flex-wrap: wrap;
    justify-content: center;
}

.official-stage-shell {
    position: relative;
    padding: 1rem;
}

.official-stage {
    position: relative;
    overflow: hidden;
    border: 1px solid #d8e4ee;
    border-radius: 2.15rem;
    background: linear-gradient(135deg, #fbfdff, #eef5fc 58%, #f9fbfd);
    padding: 1.5rem;
    box-shadow: 0 34px 70px rgba(23, 32, 51, 0.18);
    transform: rotate(-0.7deg);
}

.official-stage::before {
    content: '';
    position: absolute;
    inset: -20% 45% 38% -15%;
    background: linear-gradient(110deg, transparent, rgba(255, 255, 255, 0.8), transparent);
    animation: official-shine 5s ease-in-out infinite;
}

.official-window-bar {
    position: relative;
    z-index: 1;
    display: flex;
    min-height: 3.6rem;
    align-items: center;
    gap: 0.72rem;
    border: 1px solid #dfe7ef;
    border-radius: 1.15rem;
    background: rgba(255, 255, 255, 0.88);
    padding: 0.75rem 1rem;
}

.official-window-bar strong {
    min-width: 0;
    flex: 1;
    overflow: hidden;
    color: #263243;
    font-size: 0.9rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.official-window-dot {
    width: 0.56rem;
    height: 0.56rem;
    flex: 0 0 auto;
    border-radius: 999px;
}

.official-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    border: 1px solid #cde9d9;
    border-radius: 999px;
    background: #eff8f4;
    padding: 0.38rem 0.68rem;
    color: #263243;
    font-size: 0.75rem;
    font-weight: 800;
}

.official-status-pill span {
    width: 0.42rem;
    height: 0.42rem;
    border-radius: 999px;
    background: #30a46c;
    box-shadow: 0 0 0 5px rgba(48, 164, 108, 0.12);
}

.official-workbench-preview {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 0.82fr 1.25fr 1.1fr 0.86fr;
    gap: 1rem;
    margin-top: 1rem;
}

.official-preview-panel,
.official-flow-card,
.official-capability-card,
.official-product-story,
.official-skill-stack,
.official-cta-section {
    border: 1px solid #dfe7ef;
    background: rgba(255, 255, 255, 0.84);
    box-shadow: 0 12px 28px rgba(28, 44, 68, 0.08);
}

.official-preview-panel {
    min-height: 21rem;
    border-radius: 1.35rem;
    padding: 1.15rem;
}

.official-mini-title {
    color: #5d7fa3;
    font-size: 0.68rem;
    font-weight: 900;
    letter-spacing: 0.13em;
    text-transform: uppercase;
}

.official-search-fake,
.official-command-line,
.official-preview-editor small,
.official-green-note {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    border-radius: 0.9rem;
    font-size: 0.75rem;
}

.official-search-fake {
    margin-top: 1rem;
    border: 1px solid #dfe7ef;
    background: #fff;
    padding: 0.68rem;
    color: #7a8696;
}

.official-library-row {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.7rem;
    border: 1px solid #e0e7ef;
    border-radius: 0.95rem;
    background: #fff;
    padding: 0.75rem;
    color: #263243;
    font-size: 0.78rem;
    font-weight: 800;
}

.official-library-row.active {
    border-color: #c8dfff;
    background: #eaf4ff;
}

.official-library-row strong {
    color: #7a8696;
    font-size: 0.7rem;
}

.official-archive-card,
.official-green-note {
    margin-top: 1rem;
    border: 1px solid #cde9d9;
    background: #eff8f4;
    color: #263243;
    font-weight: 850;
}

.official-archive-card {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    border-radius: 1rem;
    padding: 0.78rem;
}

.official-message {
    margin-top: 1rem;
    border-radius: 1.15rem;
    padding: 0.88rem 1rem;
    font-size: 0.86rem;
    line-height: 1.65;
}

.official-message.user {
    margin-right: 2.5rem;
    background: #f5f8fb;
    color: #526171;
}

.official-message.ai {
    margin-left: 3rem;
    border: 1px solid #c8dfff;
    background: #eaf4ff;
}

.official-message.ai strong,
.official-message.ai span {
    display: block;
}

.official-message.ai span {
    margin-top: 0.25rem;
    color: #667386;
    font-size: 0.76rem;
}

.official-generating-card {
    margin-top: 1.2rem;
    border: 1px solid #dfe7ef;
    border-radius: 1rem;
    background: #f7fbff;
    padding: 0.85rem;
    color: #526171;
    font-size: 0.84rem;
}

.official-generating-card div {
    overflow: hidden;
    height: 0.42rem;
    margin-top: 0.7rem;
    border-radius: 999px;
    background: #d9e8f7;
}

.official-generating-card i {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: #0a84ff;
    transition: width 500ms ease;
}

.official-command-line {
    margin-top: 1rem;
    border: 1px solid #e7edf4;
    background: #f9fbfd;
    padding: 0.7rem;
    color: #7a8696;
}

.official-preview-editor h2 {
    margin-top: 1rem;
    font-size: 1.05rem;
    font-weight: 900;
}

.official-text-lines {
    display: grid;
    gap: 0.75rem;
    margin-top: 1.2rem;
}

.official-text-lines span {
    display: block;
    height: 0.55rem;
    border-radius: 999px;
    background: #eef2f6;
}

.official-preview-editor small {
    width: fit-content;
    margin-top: 1.7rem;
    border: 1px solid #dfe7ef;
    background: #f5f8fb;
    padding: 0.5rem 0.75rem;
    color: #7a8696;
}

.official-preview-candidate article {
    display: grid;
    gap: 0.5rem;
    margin-top: 1rem;
    border: 1px solid #c8dfff;
    border-radius: 1.05rem;
    background: #fff;
    padding: 1rem;
}

.official-preview-candidate article span {
    color: #7a8696;
    font-size: 0.78rem;
    line-height: 1.7;
}

.official-preview-candidate .official-primary-button {
    width: 100%;
    margin-top: 1rem;
}

.official-candidate-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.65rem;
    margin-top: 0.75rem;
}

.official-candidate-actions button {
    min-height: 2.35rem;
    border: 1px solid #dfe7ef;
    border-radius: 0.85rem;
    background: #fff;
    color: #667386;
    font-size: 0.78rem;
    font-weight: 800;
}

.official-green-note {
    justify-content: center;
    padding: 0.7rem;
}

.official-progress-track {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.75rem;
    margin-top: 1rem;
    border: 1px solid #dfe7ef;
    border-radius: 1.15rem;
    background: rgba(255, 255, 255, 0.86);
    padding: 1rem;
}

.official-progress-track span {
    display: grid;
    gap: 0.5rem;
    color: #7a8696;
    font-size: 0.68rem;
    font-weight: 850;
}

.official-progress-track i {
    height: 0.42rem;
    border-radius: 999px;
    background: #d9e8f7;
}

.official-progress-track .done i {
    background: #0a84ff;
}

.official-floating-card {
    position: absolute;
    z-index: 2;
    display: grid;
    gap: 0.35rem;
    border: 1px solid #dfe7ef;
    border-radius: 1.35rem;
    background: rgba(255, 255, 255, 0.86);
    padding: 1rem 1.1rem;
    box-shadow: 0 18px 30px rgba(28, 44, 68, 0.12);
    backdrop-filter: blur(18px);
    animation: official-float 5s ease-in-out infinite;
}

.official-floating-card span {
    color: #667386;
    font-size: 0.78rem;
}

.official-float-left {
    left: -0.5rem;
    top: 4.25rem;
}

.official-float-right {
    right: -0.25rem;
    bottom: 5rem;
    animation-delay: 1.4s;
}

.official-section {
    width: min(1180px, calc(100% - 2rem));
    margin: 0 auto;
    padding: 5.5rem 0;
}

.official-section-heading {
    max-width: 720px;
    margin: 0 auto 2.25rem;
    text-align: center;
}

.official-section h2,
.official-cta-section h2 {
    font-size: clamp(2rem, 4vw, 3.25rem);
    font-weight: 950;
    line-height: 1.12;
}

.official-section-heading p,
.official-product-story p,
.official-cta-section p {
    margin-top: 1rem;
    color: #667386;
    font-size: 1rem;
    line-height: 1.85;
}

.official-flow-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
}

.official-flow-card,
.official-capability-card,
.official-product-story,
.official-skill-stack article,
.official-cta-section {
    border-radius: 1.45rem;
    padding: 1.25rem;
}

.official-flow-card {
    min-height: 13rem;
    transition-delay: var(--delay, 0ms);
}

.official-flow-card span {
    display: grid;
    width: 2.4rem;
    height: 2.4rem;
    place-items: center;
    border-radius: 0.9rem;
    background: #eaf4ff;
    color: #0a84ff;
    font-weight: 950;
}

.official-flow-card h3,
.official-capability-card h3 {
    margin-top: 1rem;
    font-size: 1.15rem;
    font-weight: 900;
}

.official-flow-card p,
.official-capability-card p {
    margin-top: 0.72rem;
    color: #667386;
    font-size: 0.92rem;
    line-height: 1.75;
}

.official-split-section {
    display: grid;
    grid-template-columns: 1fr 0.9fr;
    gap: 1rem;
    align-items: stretch;
}

.official-product-story,
.official-skill-stack {
    background: rgba(255, 255, 255, 0.78);
}

.official-skill-terminal {
    margin-top: 2rem;
    border: 1px solid #c8dfff;
    border-radius: 1.25rem;
    background: #f7fbff;
    padding: 1rem;
}

.official-skill-terminal span {
    color: #0a84ff;
    font-weight: 950;
}

.official-skill-terminal p {
    margin-top: 0.45rem;
    font-size: 0.9rem;
}

.official-skill-stack {
    display: grid;
    gap: 0.8rem;
    border: 1px solid #dfe7ef;
    border-radius: 1.45rem;
    padding: 1rem;
}

.official-skill-stack article {
    display: grid;
    gap: 0.35rem;
    background: #fff;
}

.official-skill-stack span {
    color: #667386;
    font-size: 0.88rem;
}

.official-capability-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
}

.official-capability-card svg {
    color: #0a84ff;
}

.official-cta-section {
    display: grid;
    width: min(1180px, calc(100% - 2rem));
    grid-template-columns: 1fr auto;
    gap: 1.5rem;
    align-items: center;
    margin: 3rem auto 4rem;
    background:
        linear-gradient(135deg, rgba(17, 24, 39, 0.96), rgba(35, 54, 78, 0.94)),
        #172033;
    color: #fff;
    padding: 2rem;
}

.official-cta-section p {
    color: #dbe8f6;
}

.official-footer {
    display: flex;
    width: min(1180px, calc(100% - 2rem));
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin: 0 auto;
    border-top: 1px solid #dfe7ef;
    padding: 1.5rem 0 2rem;
    color: #667386;
    font-size: 0.85rem;
}

.official-footer nav {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
}

.official-footer a:hover {
    color: #0a84ff;
}

.reveal-card {
    opacity: 0;
    transform: translateY(22px);
    transition: opacity 620ms ease, transform 620ms ease;
}

.reveal-card.is-visible {
    opacity: 1;
    transform: translateY(0);
}

@keyframes official-shine {
    0%, 52%, 100% {
        transform: translateX(-20%);
        opacity: 0;
    }
    68% {
        transform: translateX(70%);
        opacity: 1;
    }
}

@keyframes official-float {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

@media (max-width: 1100px) {
    .official-nav-links {
        display: none;
    }

    .official-workbench-preview {
        grid-template-columns: 1fr 1fr;
    }

    .official-preview-panel {
        min-height: 18rem;
    }

    .official-floating-card {
        display: none;
    }

    .official-flow-grid,
    .official-capability-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .official-split-section,
    .official-cta-section {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 720px) {
    .official-nav {
        top: 0.5rem;
        width: calc(100% - 1rem);
        border-radius: 1.15rem;
        padding: 0.65rem;
    }

    .official-brand small,
    .official-nav-actions .official-ghost-button {
        display: none;
    }

    .official-primary-button,
    .official-ghost-button {
        min-height: 2.35rem;
        padding: 0.65rem 0.82rem;
        font-size: 0.8rem;
    }

    .official-hero {
        width: min(100% - 1rem, 1280px);
        padding-top: 3rem;
    }

    .official-hero-copy {
        justify-items: start;
        padding-inline: 0.5rem;
        text-align: left;
    }

    .official-hero-copy h1 {
        font-size: clamp(2.25rem, 13vw, 3.4rem);
    }

    .official-hero-actions {
        justify-content: flex-start;
    }

    .official-stage-shell {
        padding: 0;
    }

    .official-stage {
        border-radius: 1.4rem;
        padding: 0.75rem;
        transform: none;
    }

    .official-window-bar {
        min-height: auto;
        flex-wrap: wrap;
        border-radius: 1rem;
    }

    .official-window-bar strong {
        flex-basis: 100%;
        order: 3;
    }

    .official-workbench-preview {
        grid-template-columns: 1fr;
    }

    .official-preview-panel {
        min-height: auto;
    }

    .official-preview-editor,
    .official-preview-candidate {
        display: none;
    }

    .official-progress-track {
        grid-template-columns: 1fr;
    }

    .official-progress-track span {
        grid-template-columns: 5.5rem 1fr;
        align-items: center;
    }

    .official-flow-grid,
    .official-capability-grid {
        grid-template-columns: 1fr;
    }

    .official-section {
        width: calc(100% - 1rem);
        padding-block: 3.5rem;
    }

    .official-section-heading {
        text-align: left;
    }

    .official-cta-section {
        width: calc(100% - 1rem);
        margin-bottom: 2rem;
        padding: 1.25rem;
    }

    .official-cta-actions,
    .official-footer {
        align-items: stretch;
        flex-direction: column;
    }

    .official-footer {
        width: calc(100% - 1rem);
        align-items: flex-start;
    }
}

@media (prefers-reduced-motion: reduce) {
    .official-stage::before,
    .official-floating-card {
        animation: none;
    }

    .reveal-card {
        opacity: 1;
        transform: none;
        transition: none;
    }

    .official-generating-card i,
    .official-primary-button,
    .official-ghost-button,
    .official-nav-links a {
        transition: none;
    }
}

/* 2026 Web redesign overlay: matches docs/figma/web-redesign-2026. */
.official-home {
    background:
        radial-gradient(circle at 12% 8%, rgba(102, 200, 255, 0.36), transparent 30rem),
        radial-gradient(circle at 90% 14%, rgba(255, 226, 190, 0.48), transparent 30rem),
        linear-gradient(145deg, #fbfdff 0%, #eef7ff 54%, #fff8ef 100%);
    color: #142033;
}

.official-home::before {
    position: fixed;
    inset: 0;
    pointer-events: none;
    background-image:
        linear-gradient(rgba(221, 232, 244, 0.28) 1px, transparent 1px),
        linear-gradient(90deg, rgba(221, 232, 244, 0.28) 1px, transparent 1px);
    background-size: 18px 18px;
    content: '';
    mask-image: linear-gradient(to bottom, black, transparent 86%);
}

.official-nav {
    width: min(1280px, calc(100% - 2rem));
    border-color: rgba(255, 255, 255, 0.78);
    border-radius: 1.75rem;
    background: rgba(255, 255, 255, 0.68);
    box-shadow: 0 18px 44px rgba(25, 48, 76, 0.11);
}

.official-brand-mark,
.official-primary-button {
    background: #172235;
}

.official-primary-button {
    border-color: #172235;
    box-shadow: 0 18px 34px rgba(23, 34, 53, 0.18);
}

.official-ghost-button,
.official-nav-links {
    border-color: rgba(255, 255, 255, 0.76);
    background: rgba(255, 255, 255, 0.62);
    backdrop-filter: blur(18px);
}

.official-hero {
    grid-template-columns: minmax(0, 0.88fr) minmax(580px, 1fr);
    align-items: center;
    width: min(1280px, calc(100% - 2rem));
    min-height: calc(100vh - 110px);
    padding: 4rem 0 3rem;
}

.official-hero-copy {
    justify-items: start;
    text-align: left;
}

.official-hero-copy h1 {
    max-width: 660px;
    font-size: clamp(3.6rem, 6.3vw, 5.2rem);
}

.official-hero-copy p {
    max-width: 620px;
}

.official-hero-actions {
    justify-content: flex-start;
}

.official-stage {
    border-color: rgba(255, 255, 255, 0.78);
    border-radius: 2.65rem;
    background: rgba(255, 255, 255, 0.58);
    box-shadow: 0 34px 78px rgba(23, 32, 51, 0.16);
    transform: rotate(-0.4deg);
    backdrop-filter: blur(22px);
}

.official-preview-panel,
.official-flow-card,
.official-capability-card,
.official-product-story,
.official-skill-stack,
.official-cta-section {
    border-color: rgba(255, 255, 255, 0.76);
    background: rgba(255, 255, 255, 0.66);
    box-shadow: 0 16px 36px rgba(18, 33, 55, 0.10);
    backdrop-filter: blur(18px);
}

.official-message.user,
.official-preview-candidate article,
.official-library-row {
    background: rgba(255, 255, 255, 0.76);
}

.official-message.ai,
.official-library-row.active,
.official-flow-card span {
    background: #eaf4ff;
}

.official-cta-section {
    background: #172235;
}

@media (max-width: 1100px) {
    .official-hero {
        grid-template-columns: 1fr;
        min-height: auto;
    }
}
</style>
