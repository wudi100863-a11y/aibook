<template>
    <section class="admin-console min-h-[calc(100vh-7rem)]">
        <aside class="admin-sidebar">
            <div class="admin-brand">
                <div class="admin-brand-mark">
                    <LayoutDashboard class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-black text-[var(--studio-text)]">墨境 Admin</p>
                    <p class="truncate text-xs text-[var(--studio-muted)]">v{{ data?.version || '1.0.8' }}</p>
                </div>
            </div>

            <nav class="admin-nav">
                <button
                    v-for="section in sections"
                    :key="section.key"
                    type="button"
                    class="admin-nav-button"
                    :class="{ 'admin-nav-button-active': activeSection === section.key }"
                    @click="activeSection = section.key"
                >
                    <component :is="section.icon" class="size-4 shrink-0" />
                    <span class="min-w-0 truncate">{{ section.label }}</span>
                    <span v-if="section.badge" class="admin-nav-badge">{{ section.badge }}</span>
                </button>
            </nav>

            <div class="admin-sidebar-note">
                <p class="font-bold text-[var(--studio-text)]">拆分页后台</p>
                <p class="mt-1 text-xs leading-5 text-[var(--studio-muted)]">总览只看健康度，具体操作进入独立模块。</p>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-main-header">
                <div class="min-w-0">
                    <p class="section-title">{{ activeMeta.kicker }}</p>
                    <h2 class="mt-2 truncate text-2xl font-black md:text-3xl">{{ activeMeta.title }}</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-[var(--studio-muted)]">{{ activeMeta.description }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                    <button class="secondary-button" :disabled="loading" @click="load">
                        <RefreshCw class="size-4" :class="{ 'animate-spin': loading }" />
                        {{ loading ? '刷新中' : '刷新' }}
                    </button>
                    <button v-if="activeSection === 'governance'" class="primary-button" @click="focusAnnouncement">
                        <Megaphone class="size-4" />
                        新建公告
                    </button>
                    <button v-else-if="activeSection === 'settings'" class="primary-button" @click="activeSection = 'settings'">
                        <KeyRound class="size-4" />
                        生成邀请码
                    </button>
                    <button v-else class="primary-button" @click="goPrimaryAction">
                        <ChevronRight class="size-4" />
                        {{ activeMeta.action }}
                    </button>
                </div>
            </header>

            <p v-if="error" class="admin-error">{{ error }}</p>

            <div v-if="loading && !data" class="admin-loading-grid">
                <div v-for="item in 8" :key="item" class="admin-card min-h-32 animate-pulse"></div>
            </div>

            <template v-else-if="data">
                <section v-if="activeSection === 'dashboard'" class="admin-page-grid">
                    <div
                        v-for="metric in dashboardMetrics"
                        :key="metric.label"
                        class="admin-metric-card"
                        :class="metric.tone"
                    >
                        <span>{{ metric.label }}</span>
                        <strong>{{ metric.value }}</strong>
                        <p>{{ metric.hint }}</p>
                    </div>

                    <article class="admin-card xl:col-span-8">
                        <div class="admin-card-heading">
                            <div>
                                <h3>今日待处理</h3>
                                <p>按运营优先级聚合需要介入的事项。</p>
                            </div>
                            <span class="context-pill">{{ pendingTotal }} 项</span>
                        </div>
                        <div class="mt-5 grid gap-3 md:grid-cols-3">
                            <button class="admin-action-card amber" type="button" @click="activeSection = 'skills'">
                                <span>Skill 待审核</span>
                                <strong>{{ data.stats?.pending_skills || 0 }}</strong>
                                <p>审核、定价、官方推荐</p>
                            </button>
                            <button class="admin-action-card red" type="button" @click="activeSection = 'ai'">
                                <span>卡住 AI 任务</span>
                                <strong>{{ data.stale_ai_jobs_count || 0 }}</strong>
                                <p>查看队列并重试</p>
                            </button>
                            <button class="admin-action-card blue" type="button" @click="activeSection = 'commerce'">
                                <span>待处理提现</span>
                                <strong>{{ data.stats?.pending_payouts || 0 }}</strong>
                                <p>处理、打款、驳回</p>
                            </button>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-4">
                        <div class="admin-card-heading">
                            <div>
                                <h3>AI 任务健康</h3>
                                <p>队列、失败与过期任务。</p>
                            </div>
                        </div>
                        <div class="admin-health-ring">
                            <div>
                                <strong>{{ data.stats?.ai_success_rate || 0 }}%</strong>
                                <span>成功率</span>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs text-[var(--studio-muted)]">
                            <div class="rounded-2xl bg-[var(--studio-subtle)] p-3">
                                <strong class="block text-lg text-[var(--studio-text)]">{{ data.queue_health?.pending_jobs || 0 }}</strong>
                                待处理
                            </div>
                            <div class="rounded-2xl bg-[var(--studio-subtle)] p-3">
                                <strong class="block text-lg text-[var(--studio-text)]">{{ data.stats?.ai_jobs_failed || 0 }}</strong>
                                失败
                            </div>
                            <div class="rounded-2xl bg-[var(--studio-subtle)] p-3">
                                <strong class="block text-lg text-[var(--studio-text)]">{{ data.stats?.stale_ai_jobs || 0 }}</strong>
                                过期
                            </div>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-5">
                        <div class="admin-card-heading">
                            <div>
                                <h3>十章压力观测</h3>
                                <p>推进、候选稿采纳率与卡住步骤。</p>
                            </div>
                            <span class="context-pill">{{ formatNumber(data.ten_chapter_stats?.candidate_acceptance_rate) }}%</span>
                        </div>
                        <div class="mt-4 space-y-3">
                            <button
                                v-for="project in tenChapterProjects.slice(0, 3)"
                                :key="project.id"
                                type="button"
                                class="admin-list-row"
                                @click="openProject(project)"
                            >
                                <span class="min-w-0">
                                    <strong>{{ project.title }}</strong>
                                    <small>{{ project.user?.email || '未知用户' }}</small>
                                </span>
                                <span class="context-pill bg-[var(--studio-subtle)]">第 {{ project.current_chapter_index || 0 }} 章</span>
                            </button>
                            <p v-if="tenChapterProjects.length === 0" class="empty-note">暂无项目压力数据。</p>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-7">
                        <div class="admin-card-heading">
                            <div>
                                <h3>运营事件 Timeline</h3>
                                <p>从最新数据中抽取后台需要关注的事件。</p>
                            </div>
                        </div>
                        <div class="admin-timeline mt-5">
                            <div v-for="event in timelineEvents" :key="event.title" class="admin-timeline-item">
                                <span :class="['admin-timeline-dot', event.tone]"></span>
                                <div>
                                    <strong>{{ event.title }}</strong>
                                    <p>{{ event.detail }}</p>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>

                <section v-else-if="activeSection === 'users'" class="admin-page-grid">
                    <article class="admin-card xl:col-span-8">
                        <div class="admin-card-heading">
                            <div>
                                <h3>用户列表</h3>
                                <p>点击行查看用户项目、额度与补偿入口。</p>
                            </div>
                            <input v-model="userSearch" class="admin-input max-w-xs" placeholder="搜索用户名、邮箱、项目名">
                        </div>
                        <div class="admin-table mt-5">
                            <div class="admin-table-head grid-cols-[minmax(0,1.4fr)_0.6fr_0.8fr_auto]">
                                <span>用户</span>
                                <span>角色</span>
                                <span>额度余额</span>
                                <span>操作</span>
                            </div>
                            <button
                                v-for="userItem in filteredUsers"
                                :key="userItem.id"
                                type="button"
                                class="admin-table-row grid-cols-[minmax(0,1.4fr)_0.6fr_0.8fr_auto]"
                                @click="openUser(userItem)"
                            >
                                <span class="min-w-0">
                                    <strong>{{ userItem.name }}</strong>
                                    <small>{{ userItem.email }}</small>
                                </span>
                                <span class="status-pill">{{ userItem.role }}</span>
                                <span>{{ formatNumber(walletForUser(userItem.id)?.total || 0) }} 字</span>
                                <span class="secondary-button min-h-8 px-3 py-1 text-xs">详情</span>
                            </button>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-4">
                        <div class="admin-card-heading">
                            <div>
                                <h3>项目活动</h3>
                                <p>最近创建或更新的小说项目。</p>
                            </div>
                        </div>
                        <div class="mt-4 space-y-3">
                            <button
                                v-for="project in filteredProjects.slice(0, 8)"
                                :key="project.id"
                                type="button"
                                class="admin-project-row"
                                @click="openProject(project)"
                            >
                                <strong>{{ project.title }}</strong>
                                <span>{{ project.user?.email || '未知用户' }} · {{ formatNumber(project.current_words || project.word_count || 0) }} 字</span>
                            </button>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-12">
                        <div class="admin-card-heading">
                            <div>
                                <h3>额度钱包</h3>
                                <p>低额度用户可从详情抽屉发起人工补偿。</p>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            <button
                                v-for="wallet in quotaWallets.slice(0, 6)"
                                :key="wallet.id"
                                type="button"
                                class="admin-wallet-card"
                                @click="openWallet(wallet)"
                            >
                                <strong>{{ wallet.user?.email }}</strong>
                                <span>余额 {{ formatNumber(walletTotal(wallet)) }} 字</span>
                                <small>透支 {{ formatNumber(wallet.overdraft_used_words) }} · 已生成 {{ formatNumber(wallet.total_generated_words) }}</small>
                            </button>
                        </div>
                    </article>
                </section>

                <section v-else-if="activeSection === 'ai'" class="admin-page-grid">
                    <article class="admin-card xl:col-span-5">
                        <div class="admin-card-heading">
                            <div>
                                <h3>模型配置</h3>
                                <p>新增模型后 API Key 只保存在服务端。</p>
                            </div>
                        </div>
                        <form class="mt-4 grid gap-3" @submit.prevent="saveModel">
                            <select v-model="modelForm.options.provider" class="admin-input" @change="applyModelTemplate">
                                <option value="custom">自定义供应商</option>
                                <option v-for="template in data.model_provider_templates || []" :key="template.provider" :value="template.provider">
                                    {{ template.name }}
                                </option>
                            </select>
                            <div class="grid gap-3 md:grid-cols-2">
                                <input v-model="modelForm.name" class="admin-input" placeholder="模型显示名称">
                                <input v-model="modelForm.model" class="admin-input" placeholder="模型 ID">
                                <input v-model="modelForm.base_url" class="admin-input md:col-span-2" placeholder="Base URL">
                                <input v-model.number="modelForm.options.timeout_seconds" class="admin-input" type="number" min="10" max="600" placeholder="超时秒数">
                                <input v-model.number="modelForm.options.sort_order" class="admin-input" type="number" min="0" max="999" placeholder="排序">
                                <input v-model.number="modelForm.options.temperature" class="admin-input" type="number" min="0" max="2" step="0.1" placeholder="温度">
                                <input v-model="modelForm.api_key" class="admin-input md:col-span-2" placeholder="API Key 只保存到服务端">
                            </div>
                            <label class="admin-check w-fit">
                                <input v-model="modelForm.options.allow_user_select" type="checkbox">
                                允许工作台选择
                            </label>
                            <button class="primary-button w-fit" :disabled="loading">新增模型配置</button>
                        </form>

                        <div class="mt-6 border-t border-[var(--studio-border)] pt-5">
                            <div class="admin-card-heading">
                                <div>
                                    <h3>已添加模型</h3>
                                    <p>启用且允许工作台选择后，才会出现在用户输入框右下角。</p>
                                </div>
                                <span class="context-pill">{{ data.model_configs?.length || 0 }} 个</span>
                            </div>
                            <div class="mt-4 space-y-3">
                                <article v-for="model in data.model_configs || []" :key="model.id" class="admin-model-row">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <strong class="truncate">{{ model.name }}</strong>
                                            <span class="status-pill" :class="model.is_active ? '' : 'bg-red-50 text-red-700'">
                                                {{ model.is_active ? '已启用' : '已停用' }}
                                            </span>
                                            <span class="status-pill" :class="model.options?.allow_user_select ? '' : 'bg-[var(--studio-subtle)] text-[var(--studio-muted)]'">
                                                {{ model.options?.allow_user_select ? '工作台可选' : '后台专用' }}
                                            </span>
                                        </div>
                                        <p class="mt-2 truncate text-xs text-[var(--studio-muted)]">
                                            {{ providerLabel(model) }} · {{ model.model }} · 超时 {{ model.options?.timeout_seconds || 180 }}s
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 flex-wrap justify-end gap-2">
                                        <button
                                            type="button"
                                            class="secondary-button min-h-8 px-3 py-1 text-xs"
                                            @click="toggleModelSelectable(model)"
                                        >
                                            {{ model.options?.allow_user_select ? '隐藏' : '工作台可选' }}
                                        </button>
                                        <button
                                            type="button"
                                            class="secondary-button min-h-8 px-3 py-1 text-xs"
                                            :class="model.is_active ? 'border-red-200 bg-red-50 text-red-700' : ''"
                                            @click="toggleModelActive(model)"
                                        >
                                            {{ model.is_active ? '停用' : '启用' }}
                                        </button>
                                        <button
                                            type="button"
                                            class="danger-button min-h-8 px-3 py-1 text-xs"
                                            @click="confirmDeleteModel(model)"
                                        >
                                            删除
                                        </button>
                                    </div>
                                </article>
                                <p v-if="(data.model_configs || []).length === 0" class="empty-note rounded-2xl border border-dashed border-[var(--studio-border)] p-4">
                                    还没有模型配置。先选择供应商模板，填写模型 ID 和 API Key 后新增。
                                </p>
                            </div>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-7">
                        <div class="admin-card-heading">
                            <div>
                                <h3>队列健康</h3>
                                <p>失败任务、过期任务、慢任务与模型耗时。</p>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-3 md:grid-cols-4">
                            <div class="admin-mini-stat">
                                <span>待处理</span>
                                <strong>{{ data.queue_health?.pending_jobs || 0 }}</strong>
                            </div>
                            <div class="admin-mini-stat">
                                <span>最长等待</span>
                                <strong>{{ formatNumber(data.queue_health?.oldest_wait_seconds || 0) }}s</strong>
                            </div>
                            <div class="admin-mini-stat danger">
                                <span>过期任务</span>
                                <strong>{{ data.queue_health?.stale_jobs || 0 }}</strong>
                            </div>
                            <div class="admin-mini-stat">
                                <span>Worker</span>
                                <strong class="truncate text-sm">{{ data.queue_health?.worker_log_updated_at || '暂无' }}</strong>
                            </div>
                        </div>
                        <div class="mt-5 grid gap-3 lg:grid-cols-2">
                            <div class="rounded-[1.125rem] border border-[var(--studio-border)] p-4">
                                <p class="text-sm font-bold">模型健康</p>
                                <p v-for="model in data.model_health || []" :key="model.model" class="mt-3 flex justify-between gap-3 text-xs text-[var(--studio-muted)]">
                                    <span class="truncate">{{ model.model }}</span>
                                    <span>{{ model.success_rate }}% · {{ formatNumber(model.average_duration_ms) }}ms</span>
                                </p>
                                <p v-if="(data.model_health || []).length === 0" class="empty-note">暂无模型调用数据。</p>
                            </div>
                            <div class="rounded-[1.125rem] border border-[var(--studio-border)] p-4">
                                <p class="text-sm font-bold">卡住任务</p>
                                <p v-for="job in (data.stale_ai_jobs || []).slice(0, 5)" :key="job.id" class="mt-3 text-xs leading-5 text-[var(--studio-muted)]">
                                    <strong class="text-[var(--studio-text)]">{{ job.job_no }}</strong> · {{ job.phase_message || job.status }}
                                </p>
                                <p v-if="(data.stale_ai_jobs || []).length === 0" class="empty-note">暂无卡住任务。</p>
                            </div>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-12">
                        <div class="admin-card-heading">
                            <div>
                                <h3>AI 调用日志</h3>
                                <p>失败日志轻量标红，不打断整体阅读。</p>
                            </div>
                        </div>
                        <div class="admin-table mt-5">
                            <div class="admin-table-head grid-cols-[0.6fr_1fr_0.5fr_0.6fr_minmax(0,1.5fr)]">
                                <span>任务</span>
                                <span>模型</span>
                                <span>状态</span>
                                <span>Tokens</span>
                                <span>错误信息</span>
                            </div>
                            <div
                                v-for="log in data.recent_calls"
                                :key="log.id"
                                class="admin-table-row grid-cols-[0.6fr_1fr_0.5fr_0.6fr_minmax(0,1.5fr)]"
                                :class="{ 'admin-table-row-danger': !log.succeeded }"
                            >
                                <span>{{ log.task_type }}</span>
                                <span class="truncate">{{ log.model || '未配置' }}</span>
                                <span class="status-pill">{{ log.succeeded ? '成功' : '失败' }}</span>
                                <span>{{ log.total_tokens || 0 }}</span>
                                <span class="truncate">{{ log.error_message || 'ok' }}</span>
                            </div>
                        </div>
                    </article>
                </section>

                <section v-else-if="activeSection === 'skills'" class="admin-page-grid">
                    <article class="admin-card xl:col-span-8">
                        <div class="admin-card-heading">
                            <div>
                                <h3>审核队列</h3>
                                <p>审核状态、发布状态、价格与分成独立处理。</p>
                            </div>
                            <select v-model="skillFilter" class="admin-input max-w-44">
                                <option value="all">全部 Skill</option>
                                <option value="pending_review">待审核</option>
                                <option value="approved">已通过</option>
                                <option value="rejected">已驳回</option>
                            </select>
                        </div>
                        <div class="mt-5 space-y-3">
                            <article v-for="skill in filteredSkills" :key="skill.id" class="admin-skill-row">
                                <button type="button" class="min-w-0 text-left" @click="openSkill(skill)">
                                    <strong>{{ skill.name }}</strong>
                                    <span>{{ skill.creator?.email || '官方' }} · {{ skill.review_status }} · {{ skill.publish_status }}</span>
                                </button>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <input v-model.number="skill.price_cents" class="admin-input w-24" type="number" min="0" placeholder="价格分">
                                    <input v-model.number="skill.commission_rate" class="admin-input w-24" type="number" min="0" max="100" placeholder="提成%">
                                    <button class="secondary-button min-h-8 px-3 py-1 text-xs" @click="confirmSkill(skill, { review_status: 'approved' }, `通过 Skill「${skill.name}」？`)">通过</button>
                                    <button class="danger-button min-h-8 px-3 py-1 text-xs" @click="confirmSkill(skill, { review_status: 'rejected', publish_status: 'hidden' }, `驳回 Skill「${skill.name}」？`)">驳回</button>
                                </div>
                            </article>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-4">
                        <div class="admin-card-heading">
                            <div>
                                <h3>审核详情</h3>
                                <p>点击左侧 Skill 查看 Prompt 摘要与定价。</p>
                            </div>
                        </div>
                        <div v-if="selectedSkill" class="mt-4 space-y-4">
                            <div class="rounded-[1.125rem] border border-[var(--studio-border-strong)] bg-[var(--studio-accent-soft)] p-4">
                                <h4 class="font-black">{{ selectedSkill.name }}</h4>
                                <p class="mt-2 text-xs leading-5 text-[var(--studio-muted)]">{{ selectedSkill.summary || '暂无一句话能力说明。' }}</p>
                            </div>
                            <div class="rounded-[1.125rem] border border-[var(--studio-border)] p-4">
                                <p class="text-xs font-bold uppercase tracking-[0.12em] text-[var(--studio-muted)]">Prompt 摘要</p>
                                <p class="mt-3 max-h-44 overflow-auto whitespace-pre-wrap text-sm leading-7 text-[var(--studio-soft)] scrollbar-thin">{{ selectedSkill.description || selectedSkill.prompt || '暂无详情。' }}</p>
                            </div>
                            <button class="primary-button w-full" @click="confirmSkill(selectedSkill, { review_status: 'approved', publish_status: 'published' }, `通过并发布 Skill「${selectedSkill.name}」？`)">通过并发布</button>
                        </div>
                        <p v-else class="empty-note mt-4">请选择一个 Skill。</p>
                    </article>
                </section>

                <section v-else-if="activeSection === 'commerce'" class="admin-page-grid">
                    <article class="admin-card xl:col-span-5">
                        <div class="admin-card-heading">
                            <div>
                                <h3>额度设置</h3>
                                <p>会员与免费额度策略。</p>
                            </div>
                        </div>
                        <form class="mt-4 grid gap-3" @submit.prevent="saveBillingSettings">
                            <div class="grid gap-3 md:grid-cols-2">
                                <input v-model.number="billingSettingsForm.free_words_per_month" class="admin-input" type="number" min="0" placeholder="免费额度/月">
                                <input v-model.number="billingSettingsForm.overdraft_limit_words" class="admin-input" type="number" min="0" placeholder="透支上限">
                            </div>
                            <div class="flex flex-wrap gap-3 text-xs text-[var(--studio-muted)]">
                                <label class="admin-check"><input v-model="billingSettingsForm.free_quota_enabled" type="checkbox">启用免费额度</label>
                                <label class="admin-check"><input v-model="billingSettingsForm.overdraft_enabled" type="checkbox">启用透支</label>
                            </div>
                            <button class="primary-button w-fit">保存额度设置</button>
                        </form>
                    </article>

                    <article class="admin-card xl:col-span-7">
                        <div class="admin-card-heading">
                            <div>
                                <h3>套餐卡片</h3>
                                <p>会员和额度包直接在卡片内快速维护。</p>
                            </div>
                        </div>
                        <form class="mt-4 grid gap-2 md:grid-cols-6" @submit.prevent="createPlan">
                            <select v-model="planForm.type" class="admin-input">
                                <option value="membership">会员</option>
                                <option value="quota_pack">额度包</option>
                            </select>
                            <input v-model="planForm.name" class="admin-input md:col-span-2" placeholder="套餐名称">
                            <input v-model.number="planForm.price_yuan" class="admin-input" type="number" min="0" placeholder="价格元">
                            <input v-model.number="planForm.included_words" class="admin-input" type="number" min="0" placeholder="包含字数">
                            <button class="primary-button">新增</button>
                        </form>
                        <div class="mt-4 grid gap-3 md:grid-cols-3">
                            <article v-for="plan in data.billing_plans" :key="plan.id" class="admin-plan-card">
                                <span>{{ plan.type }}</span>
                                <strong>{{ plan.name }}</strong>
                                <p>{{ formatMoney(plan.price_cents) }} · {{ formatNumber(plan.included_words) }} 字</p>
                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <input v-model.number="plan.price_cents" class="admin-input" type="number" min="0">
                                    <button class="secondary-button min-h-8 px-3 py-1 text-xs" @click="saveBillingPlan(plan)">保存</button>
                                    <button class="danger-button col-span-2 min-h-8 px-3 py-1 text-xs" @click="confirmDeleteBillingPlan(plan)">删除套餐</button>
                                </div>
                            </article>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-12">
                        <div class="admin-card-heading">
                            <div>
                                <h3>支付接口</h3>
                                <p>配置易支付、码支付和官方支付。密钥保存后不回显，订单创建与回调会按通道识别。</p>
                            </div>
                            <span class="context-pill">{{ (data.payment_gateways || []).filter((gateway) => gateway.enabled).length }} 已启用</span>
                        </div>
                        <div class="mt-4 grid gap-3 xl:grid-cols-3">
                            <form
                                v-for="gateway in data.payment_gateways || []"
                                :key="gateway.channel"
                                class="admin-payment-card"
                                @submit.prevent="savePaymentGateway(gateway)"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="context-pill">{{ gateway.channel }}</span>
                                        <h4 class="mt-3 truncate text-lg font-black">{{ gateway.display_name }}</h4>
                                        <p class="mt-2 text-xs leading-5 text-[var(--studio-muted)]">{{ gateway.description }}</p>
                                    </div>
                                    <label class="admin-switch">
                                        <input v-model="paymentGatewayForms[gateway.channel].enabled" type="checkbox">
                                        <span></span>
                                    </label>
                                </div>
                                <div class="mt-4 grid gap-3">
                                    <input v-model="paymentGatewayForms[gateway.channel].display_name" class="admin-input" placeholder="显示名称">
                                    <input v-model="paymentGatewayForms[gateway.channel].endpoint_url" class="admin-input" placeholder="网关地址，例如 https://pay.example.com/submit.php">
                                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                                        <input v-model="paymentGatewayForms[gateway.channel].merchant_id" class="admin-input" placeholder="商户号 / PID">
                                        <input v-model="paymentGatewayForms[gateway.channel].app_id" class="admin-input" placeholder="App ID / 应用 ID">
                                    </div>
                                    <input
                                        v-model="paymentGatewayForms[gateway.channel].secret_key"
                                        class="admin-input"
                                        type="password"
                                        :placeholder="gateway.secret_configured ? '密钥已配置，留空不修改' : '接口密钥 / Key'"
                                    >
                                    <input v-model="paymentGatewayForms[gateway.channel].notify_url" class="admin-input" placeholder="异步回调地址">
                                    <input v-model="paymentGatewayForms[gateway.channel].return_url" class="admin-input" placeholder="同步返回地址">
                                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                                        <select v-model="paymentGatewayForms[gateway.channel].payment_type" class="admin-input">
                                            <option value="all">全部支付</option>
                                            <option value="wechat">微信</option>
                                            <option value="alipay">支付宝</option>
                                        </select>
                                        <input v-model.number="paymentGatewayForms[gateway.channel].sort_order" class="admin-input" type="number" min="0" max="999" placeholder="排序">
                                    </div>
                                </div>
                                <div class="mt-4 flex items-center justify-between gap-3">
                                    <span class="text-xs font-bold" :class="gateway.secret_configured ? 'text-[var(--studio-success)]' : 'text-[var(--studio-muted)]'">
                                        {{ gateway.secret_configured ? '密钥已保存' : '未配置密钥' }}
                                    </span>
                                    <button class="primary-button min-h-9 px-4 py-2 text-xs">保存接口</button>
                                </div>
                            </form>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-6">
                        <div class="admin-card-heading">
                            <div>
                                <h3>支付订单</h3>
                                <p>人工标记成功属于高影响操作。</p>
                            </div>
                        </div>
                        <div class="mt-4 space-y-2">
                            <p v-for="order in data.payment_orders" :key="order.id" class="admin-order-row">
                                <span class="min-w-0 truncate">{{ order.order_no }} · {{ order.user?.email }}</span>
                                <span>{{ order.channel }}</span>
                                <span class="status-pill">{{ order.status }}</span>
                                <button v-if="order.status !== 'paid'" class="secondary-button min-h-8 px-3 py-1 text-xs" @click="confirmMarkPaid(order)">标记成功</button>
                            </p>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-6">
                        <div class="admin-card-heading">
                            <div>
                                <h3>提现申请</h3>
                                <p>处理、打款、驳回都保留状态记录。</p>
                            </div>
                        </div>
                        <div class="mt-4 space-y-3">
                            <article v-for="payout in data.payout_requests" :key="payout.id" class="admin-payout-row">
                                <div>
                                    <strong>{{ payout.user?.email }}</strong>
                                    <p>{{ formatMoney(payout.amount_cents) }} · {{ payout.account_type }} · {{ payout.status }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button class="secondary-button min-h-8 px-3 py-1 text-xs" @click="confirmPayout(payout, 'processing')">处理中</button>
                                    <button class="primary-button min-h-8 px-3 py-1 text-xs" @click="confirmPayout(payout, 'paid')">已打款</button>
                                    <button class="danger-button min-h-8 px-3 py-1 text-xs" @click="confirmPayout(payout, 'rejected')">驳回</button>
                                </div>
                            </article>
                        </div>
                    </article>
                </section>

                <section v-else-if="activeSection === 'governance'" class="admin-page-grid">
                    <article class="admin-card xl:col-span-5">
                        <div class="admin-card-heading">
                            <div>
                                <h3>公告编辑</h3>
                                <p>面向用户中心展示系统维护、版本更新和活动通知。</p>
                            </div>
                        </div>
                        <form ref="announcementFormRef" class="mt-4 grid gap-3" @submit.prevent="createNotice">
                            <input v-model="announcementForm.title" class="admin-input" placeholder="公告标题">
                            <textarea v-model="announcementForm.body" class="admin-input min-h-36 resize-y" placeholder="公告内容"></textarea>
                            <label class="admin-check"><input v-model="announcementForm.is_published" type="checkbox">立即发布</label>
                            <button class="primary-button w-fit">发布公告</button>
                        </form>
                        <div class="mt-6 space-y-3">
                            <article v-for="item in data.announcements" :key="item.id" class="admin-notice-row">
                                <strong>{{ item.title }}</strong>
                                <span>{{ item.is_published ? '已发布' : '草稿' }}</span>
                            </article>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-7">
                        <div class="admin-card-heading">
                            <div>
                                <h3>审计记录</h3>
                                <p>项目审计、Skill 驳回和高影响操作留痕。</p>
                            </div>
                        </div>
                        <div class="admin-table mt-5">
                            <div class="admin-table-head grid-cols-[1fr_0.7fr_1fr]">
                                <span>对象</span>
                                <span>动作</span>
                                <span>原因</span>
                            </div>
                            <div v-for="audit in data.audits" :key="audit.id" class="admin-table-row grid-cols-[1fr_0.7fr_1fr]">
                                <span>{{ audit.auditable_type || 'Audit' }} #{{ audit.auditable_id }}</span>
                                <span class="status-pill">{{ audit.action }}</span>
                                <span class="truncate">{{ audit.reason || '无备注' }}</span>
                            </div>
                        </div>
                        <div class="mt-6 rounded-[1.125rem] border border-[var(--studio-border)] bg-[var(--studio-subtle)] p-4">
                            <h4 class="font-black">项目审计抽屉</h4>
                            <p class="mt-2 text-sm leading-6 text-[var(--studio-muted)]">从用户与项目页选中项目后，可记录 require_revision、feature_review、manual_pass 等动作。</p>
                            <button class="secondary-button mt-4" @click="activeSection = 'users'">去选择项目</button>
                        </div>
                    </article>
                </section>

                <section v-else-if="activeSection === 'settings'" class="admin-page-grid">
                    <article class="admin-card xl:col-span-5">
                        <div class="admin-card-heading">
                            <div>
                                <h3>邀请码管理</h3>
                                <p>邀请制内测入口，支持标签和状态查看。</p>
                            </div>
                        </div>
                        <form class="mt-4 flex gap-2" @submit.prevent="createInvite">
                            <input v-model="inviteForm.label" class="admin-input" placeholder="标签，例如：五月作者内测">
                            <button class="primary-button shrink-0" :disabled="loading">生成</button>
                        </form>
                        <div class="mt-5 space-y-3">
                            <p v-for="item in data.invitation_codes" :key="item.id" class="admin-invite-row">
                                <span class="font-mono font-bold text-[var(--studio-text)]">{{ item.code }}</span>
                                <span>{{ item.label || '内测邀请' }}</span>
                                <span class="status-pill">{{ item.used_at ? '已用' : '可用' }}</span>
                            </p>
                        </div>
                    </article>

                    <article class="admin-card xl:col-span-7">
                        <div class="admin-card-heading">
                            <div>
                                <h3>系统配置检查</h3>
                                <p>发布前需要明确的后台安全项。</p>
                            </div>
                        </div>
                        <div class="mt-5 grid gap-3 md:grid-cols-2">
                            <div class="admin-check-card good">
                                <strong>API Key 服务端保存</strong>
                                <p>模型配置成功后清空本地输入框。</p>
                            </div>
                            <div class="admin-check-card warn">
                                <strong>默认管理员提示</strong>
                                <p>生产环境必须移除或折叠到开发模式。</p>
                            </div>
                            <div class="admin-check-card">
                                <strong>后台权限</strong>
                                <p>仅 role=admin 可访问，非管理员看到 403 轻提示。</p>
                            </div>
                            <div class="admin-check-card">
                                <strong>高影响确认</strong>
                                <p>提现、补偿、标记支付和驳回操作应有二次确认。</p>
                            </div>
                        </div>
                    </article>
                </section>
            </template>
        </main>

        <aside v-if="drawer" class="admin-detail-drawer">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="section-title">{{ drawer.type }}</p>
                    <h3 class="mt-2 text-xl font-black">{{ drawer.title }}</h3>
                </div>
                <button class="icon-button" @click="drawer = null">
                    <X class="size-4" />
                </button>
            </div>

            <div v-if="drawer.type === '用户详情'" class="mt-5 space-y-4">
                <p class="admin-drawer-line"><span>邮箱</span><strong>{{ drawer.item.email }}</strong></p>
                <p class="admin-drawer-line"><span>角色</span><strong>{{ drawer.item.role }}</strong></p>
                <div v-if="walletForUser(drawer.item.id)" class="rounded-[1.125rem] border border-[var(--studio-border)] p-4">
                    <p class="text-sm font-bold">额度补偿</p>
                    <p class="mt-2 text-xs text-[var(--studio-muted)]">当前余额 {{ formatNumber(walletForUser(drawer.item.id).total) }} 字</p>
                    <div class="mt-3 flex gap-2">
                        <input v-model.number="quotaAdjustments[drawer.item.id]" class="admin-input" type="number" min="1" placeholder="补偿字数">
                        <button class="primary-button shrink-0" @click="confirmCompensate(walletForUser(drawer.item.id).raw)">补偿</button>
                    </div>
                </div>
            </div>

            <div v-else-if="drawer.type === '项目详情'" class="mt-5 space-y-4">
                <p class="admin-drawer-line"><span>作者</span><strong>{{ drawer.item.user?.email || '未知用户' }}</strong></p>
                <p class="admin-drawer-line"><span>字数</span><strong>{{ formatNumber(drawer.item.current_words || drawer.item.word_count || 0) }}</strong></p>
                <div class="rounded-[1.125rem] border border-[var(--studio-border)] p-4">
                    <p class="text-sm font-bold">记录审计动作</p>
                    <input v-model="auditForm.action" class="admin-input mt-3" placeholder="动作，例如 require_revision">
                    <textarea v-model="auditForm.reason" class="admin-input mt-3 min-h-24 resize-y" placeholder="原因"></textarea>
                    <button class="primary-button mt-3" @click="confirmAudit(drawer.item)">提交审计</button>
                </div>
            </div>

            <div v-else class="mt-5">
                <pre class="max-h-[70vh] overflow-auto rounded-2xl bg-[var(--studio-subtle)] p-4 text-xs leading-6 text-[var(--studio-soft)] scrollbar-thin">{{ drawer.item }}</pre>
            </div>
        </aside>

        <div v-if="confirmState" class="admin-confirm-backdrop">
            <section class="admin-confirm-panel">
                <p class="section-title">确认高影响操作</p>
                <h3 class="mt-3 text-xl font-black">{{ confirmState.title }}</h3>
                <p class="mt-3 text-sm leading-6 text-[var(--studio-muted)]">{{ confirmState.body }}</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button class="secondary-button" @click="confirmState = null">取消</button>
                    <button class="danger-button" :disabled="loading" @click="runConfirmedAction">确认执行</button>
                </div>
            </section>
        </div>
    </section>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import {
    Banknote,
    Bot,
    ChevronRight,
    ClipboardCheck,
    KeyRound,
    LayoutDashboard,
    Megaphone,
    RefreshCw,
    Settings,
    ShieldCheck,
    Users,
    X,
} from 'lucide-vue-next';
import {
    adjustUserQuota,
    auditProject,
    createAnnouncement,
    createBillingPlan,
    createInvitation,
    createModelConfig,
    dashboard,
    deleteBillingPlan,
    deleteModelConfig,
    markPaymentOrderPaid,
    updateBillingPlan,
    updateBillingSettings,
    updateModelConfig,
    updatePaymentGateway,
    updatePayoutRequest,
    updateSkill,
} from '../services/adminApi';

defineProps({
    fullPage: { type: Boolean, default: false },
});

const activeSection = ref('dashboard');
const data = ref(null);
const loading = ref(false);
const error = ref('');
const drawer = ref(null);
const confirmState = ref(null);
const announcementFormRef = ref(null);
const userSearch = ref('');
const skillFilter = ref('all');
const selectedSkill = ref(null);
const inviteForm = reactive({ label: '' });
const auditForm = reactive({ action: 'require_revision', reason: '' });
const announcementForm = reactive({ title: '', body: '', is_published: true });
const modelForm = reactive({
    name: '五猫 OpenAI 兼容接口',
    base_url: 'https://api.wucat.cc/v1',
    api_key: '',
    model: '',
    is_active: true,
    options: {
        provider: 'wucat',
        allow_user_select: true,
        timeout_seconds: 180,
        sort_order: 100,
        temperature: 0.7,
    },
});
const billingSettingsForm = reactive({
    free_words_per_month: 10000,
    overdraft_limit_words: 3000,
    free_quota_enabled: true,
    overdraft_enabled: true,
});
const paymentGatewayForms = reactive({});
const planForm = reactive({
    type: 'membership',
    name: '',
    price_yuan: 0,
    included_words: 200000,
    period_days: 30,
});
const quotaAdjustments = reactive({});

const sections = computed(() => [
    { key: 'dashboard', label: '总览', icon: LayoutDashboard, badge: '' },
    { key: 'users', label: '用户与项目', icon: Users, badge: '' },
    { key: 'ai', label: 'AI 运维', icon: Bot, badge: data.value?.stale_ai_jobs_count || '' },
    { key: 'skills', label: 'Skill 审核', icon: ClipboardCheck, badge: data.value?.stats?.pending_skills || '' },
    { key: 'commerce', label: '商业化', icon: Banknote, badge: data.value?.stats?.pending_payouts || '' },
    { key: 'governance', label: '内容治理', icon: ShieldCheck, badge: '' },
    { key: 'settings', label: '系统设置', icon: Settings, badge: '' },
]);

const sectionMeta = {
    dashboard: {
        kicker: 'Admin / 01 Dashboard',
        title: '运营总览',
        description: '查看今日健康度、待处理事项、AI 队列和关键增长指标。',
        action: '处理待办',
    },
    users: {
        kicker: 'Admin / 02 Users & Projects',
        title: '用户与项目',
        description: '管理用户、项目活跃度、额度补偿和项目审计入口。',
        action: '查看低额度用户',
    },
    ai: {
        kicker: 'Admin / 03 AI Ops',
        title: 'AI 运维',
        description: '维护模型配置、调用日志、失败任务和队列健康。',
        action: '新增模型',
    },
    skills: {
        kicker: 'Admin / 04 Skill Review',
        title: 'Skill 审核与定价',
        description: '审核 Skill、调整价格分成、发布官方推荐能力。',
        action: '筛选待审核',
    },
    commerce: {
        kicker: 'Admin / 05 Commerce & Quota',
        title: '商业化与额度',
        description: '管理会员套餐、额度包、支付订单、提现申请和人工补偿。',
        action: '新增套餐',
    },
    governance: {
        kicker: 'Admin / 06 Governance',
        title: '内容治理与公告',
        description: '发布公告、查看审计记录，并对项目处理动作留痕。',
        action: '发布公告',
    },
    settings: {
        kicker: 'Admin / 07 Settings & Invitations',
        title: '系统设置与邀请制',
        description: '管理邀请码、后台权限提示和发布前安全检查。',
        action: '生成邀请码',
    },
};

const activeMeta = computed(() => sectionMeta[activeSection.value]);
const quotaWallets = computed(() => data.value?.quota_wallets || []);
const tenChapterProjects = computed(() => data.value?.ten_chapter_stats?.projects || []);
const pendingTotal = computed(() => Number(data.value?.stats?.pending_skills || 0) + Number(data.value?.stats?.pending_payouts || 0) + Number(data.value?.stale_ai_jobs_count || 0));
const dashboardMetrics = computed(() => [
    { label: '用户', value: formatNumber(data.value?.stats?.users), hint: '邀请制注册账号', tone: '' },
    { label: '项目', value: formatNumber(data.value?.stats?.projects), hint: '小说项目总数', tone: '' },
    { label: 'Skill', value: formatNumber(data.value?.stats?.skills), hint: `${formatNumber(data.value?.stats?.pending_skills)} 个待审核`, tone: 'amber' },
    { label: '生成字数', value: formatCompact(data.value?.stats?.generated_words), hint: '累计消耗额度', tone: 'blue' },
]);
const timelineEvents = computed(() => {
    const skill = (data.value?.skills || []).find((item) => item.review_status === 'pending_review') || (data.value?.skills || [])[0];
    const order = (data.value?.payment_orders || [])[0];
    const job = (data.value?.stale_ai_jobs || [])[0] || (data.value?.slow_ai_jobs || [])[0];

    return [
        {
            title: skill ? `Skill「${skill.name}」等待处理` : '暂无待审核 Skill',
            detail: skill ? `${skill.creator?.email || '官方'} · ${skill.review_status}` : 'Skill 队列为空',
            tone: 'amber',
        },
        {
            title: order ? `订单 ${order.order_no} 更新` : '暂无支付订单',
            detail: order ? `${order.user?.email || '未知用户'} · ${order.status}` : '订单队列为空',
            tone: 'green',
        },
        {
            title: job ? `AI 任务 ${job.job_no} 需要关注` : 'AI 队列健康',
            detail: job ? (job.phase_message || job.status || job.task_type) : '没有卡住任务',
            tone: job ? 'red' : 'green',
        },
    ];
});
const filteredUsers = computed(() => {
    const keyword = userSearch.value.trim().toLowerCase();
    const users = data.value?.users || [];
    if (!keyword) return users;

    return users.filter((user) => `${user.name} ${user.email} ${user.role}`.toLowerCase().includes(keyword));
});
const filteredProjects = computed(() => {
    const keyword = userSearch.value.trim().toLowerCase();
    const projects = data.value?.projects || [];
    if (!keyword) return projects;

    return projects.filter((project) => `${project.title} ${project.user?.email || ''}`.toLowerCase().includes(keyword));
});
const filteredSkills = computed(() => {
    const skills = data.value?.skills || [];
    if (skillFilter.value === 'all') return skills;

    return skills.filter((skill) => skill.review_status === skillFilter.value);
});

async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = await dashboard();
        Object.assign(billingSettingsForm, data.value.billing_settings || {});
        syncPaymentGatewayForms(data.value.payment_gateways || []);
        if (!selectedSkill.value && data.value.skills?.length) {
            selectedSkill.value = data.value.skills[0];
        }
    } catch (exception) {
        error.value = exception.message || '后台数据加载失败';
    } finally {
        loading.value = false;
    }
}

async function createInvite() {
    await createInvitation(inviteForm);
    inviteForm.label = '';
    await load();
}

async function saveModel() {
    await createModelConfig(modelForm);
    modelForm.api_key = '';
    modelForm.model = '';
    await load();
}

async function toggleModelActive(model) {
    await updateModelConfig(model.id, {
        is_active: !model.is_active,
        options: normalizedModelOptions(model),
    });
    await load();
}

async function toggleModelSelectable(model) {
    await updateModelConfig(model.id, {
        options: {
            ...normalizedModelOptions(model),
            allow_user_select: !Boolean(model.options?.allow_user_select),
        },
    });
    await load();
}

async function deleteModel(model) {
    await deleteModelConfig(model.id);
    await load();
}

function confirmDeleteModel(model) {
    confirmAction(
        `删除模型「${model.name}」？`,
        '删除后该模型不会再出现在后台列表和工作台模型选择中。历史调用日志会保留，但模型配置不可恢复。',
        () => deleteModel(model),
    );
}

function normalizedModelOptions(model) {
    return {
        provider: model.options?.provider || 'custom',
        allow_user_select: Boolean(model.options?.allow_user_select),
        timeout_seconds: Number(model.options?.timeout_seconds || 180),
        sort_order: Number(model.options?.sort_order || 100),
        temperature: Number(model.options?.temperature ?? 0.7),
    };
}

function providerLabel(model) {
    const provider = model.options?.provider || 'custom';
    const template = (data.value?.model_provider_templates || []).find((item) => item.provider === provider);

    return template?.name || provider;
}

function applyModelTemplate() {
    const template = (data.value?.model_provider_templates || []).find((item) => item.provider === modelForm.options.provider);
    if (!template) return;

    modelForm.name = template.name;
    modelForm.base_url = template.base_url;
    modelForm.model = template.model || modelForm.model;
}

async function saveBillingSettings() {
    await updateBillingSettings(billingSettingsForm);
    await load();
}

function syncPaymentGatewayForms(gateways) {
    gateways.forEach((gateway) => {
        paymentGatewayForms[gateway.channel] = {
            enabled: Boolean(gateway.enabled),
            display_name: gateway.display_name || '',
            endpoint_url: gateway.endpoint_url || '',
            merchant_id: gateway.merchant_id || '',
            app_id: gateway.app_id || '',
            secret_key: '',
            notify_url: gateway.notify_url || '',
            return_url: gateway.return_url || '',
            payment_type: gateway.payment_type || 'all',
            sort_order: Number(gateway.sort_order || 100),
        };
    });
}

async function savePaymentGateway(gateway) {
    const form = paymentGatewayForms[gateway.channel];
    if (!form) return;

    await updatePaymentGateway(gateway.channel, {
        ...form,
        secret_key: form.secret_key || undefined,
    });
    form.secret_key = '';
    await load();
}

async function createPlan() {
    await createBillingPlan({
        type: planForm.type,
        slug: `${planForm.type}-${Date.now()}`,
        name: planForm.name,
        summary: `${formatNumber(planForm.included_words)} 字额度`,
        price_cents: Math.round(Number(planForm.price_yuan || 0) * 100),
        included_words: planForm.included_words,
        period_days: planForm.type === 'membership' ? planForm.period_days : null,
        is_active: true,
    });
    Object.assign(planForm, { type: 'membership', name: '', price_yuan: 0, included_words: 200000, period_days: 30 });
    await load();
}

async function saveBillingPlan(plan) {
    await updateBillingPlan(plan.id, {
        price_cents: plan.price_cents,
        included_words: plan.included_words,
        is_active: plan.is_active,
    });
    await load();
}

async function deletePlan(plan) {
    await deleteBillingPlan(plan.id);
    await load();
}

function confirmDeleteBillingPlan(plan) {
    confirmAction(
        `删除套餐「${plan.name}」？`,
        '删除后该套餐不会再出现在商城和后台套餐列表中。已产生的历史订单会保留，但套餐本身不可恢复。',
        () => deletePlan(plan),
    );
}

async function markPaid(order) {
    await markPaymentOrderPaid(order.id);
    await load();
}

async function compensate(wallet) {
    const words = Number(quotaAdjustments[wallet.user_id] || 0);
    if (!words) return;
    await adjustUserQuota(wallet.user_id, { words, reason: '后台人工补偿' });
    quotaAdjustments[wallet.user_id] = '';
    await load();
}

async function saveSkill(skill, payload) {
    await updateSkill(skill.id, payload);
    await load();
}

async function savePayout(payout, status) {
    await updatePayoutRequest(payout.id, { status });
    await load();
}

function confirmAction(title, body, action) {
    confirmState.value = { title, body, action };
}

async function runConfirmedAction() {
    if (!confirmState.value?.action) return;

    const action = confirmState.value.action;
    confirmState.value = null;
    await action();
}

function confirmMarkPaid(order) {
    confirmAction(
        `标记订单 ${order.order_no} 为已支付？`,
        '该操作会人工确认订单付款，并可能发放会员或额度权益。',
        () => markPaid(order),
    );
}

function confirmPayout(payout, status) {
    const labels = { processing: '处理中', paid: '已打款', rejected: '驳回' };
    confirmAction(
        `将提现申请改为「${labels[status] || status}」？`,
        `${payout.user?.email || '未知用户'} · ${formatMoney(payout.amount_cents)}。该状态会写入提现处理记录。`,
        () => savePayout(payout, status),
    );
}

function confirmCompensate(wallet) {
    const words = Number(quotaAdjustments[wallet.user_id] || 0);
    if (!words) return;

    confirmAction(
        `为 ${wallet.user?.email || '该用户'} 补偿 ${formatNumber(words)} 字？`,
        '该操作会增加用户额度钱包，并写入 QuotaLedger 人工补偿记录。',
        () => compensate(wallet),
    );
}

function confirmSkill(skill, payload, title) {
    confirmAction(
        title,
        '该操作会更新 Skill 的审核或发布状态，可能影响商城展示与用户购买。',
        () => saveSkill(skill, payload),
    );
}

function confirmAudit(project) {
    confirmAction(
        `提交项目「${project.title}」的审计记录？`,
        `动作：${auditForm.action || '未填写'}。审计记录会进入后台内容治理日志。`,
        () => submitAudit(project),
    );
}

async function createNotice() {
    await createAnnouncement(announcementForm);
    Object.assign(announcementForm, { title: '', body: '', is_published: true });
    await load();
}

async function submitAudit(project) {
    await auditProject(project.id, auditForm);
    Object.assign(auditForm, { action: 'require_revision', reason: '' });
    await load();
}

function focusAnnouncement() {
    activeSection.value = 'governance';
    nextTick(() => announcementFormRef.value?.querySelector('input')?.focus());
}

function goPrimaryAction() {
    const nextSection = {
        dashboard: 'ai',
        users: 'users',
        ai: 'ai',
        skills: 'skills',
        commerce: 'commerce',
        governance: 'governance',
        settings: 'settings',
    }[activeSection.value];
    activeSection.value = nextSection || 'dashboard';
    if (activeSection.value === 'governance') focusAnnouncement();
}

function openUser(user) {
    drawer.value = { type: '用户详情', title: user.name || user.email, item: user };
}

function openProject(project) {
    drawer.value = { type: '项目详情', title: project.title, item: project };
}

function openWallet(wallet) {
    const user = wallet.user || { id: wallet.user_id, email: '未知用户', role: 'user' };
    drawer.value = { type: '用户详情', title: user.name || user.email, item: user };
}

function openSkill(skill) {
    selectedSkill.value = skill;
}

function walletForUser(userId) {
    const raw = quotaWallets.value.find((wallet) => wallet.user_id === userId);
    if (!raw) return null;

    return { raw, total: walletTotal(raw) };
}

function walletTotal(wallet) {
    return Number(wallet.subscription_words_remaining || 0) + Number(wallet.free_words_remaining || 0) + Number(wallet.pack_words_remaining || 0);
}

function formatMoney(cents) {
    return `¥ ${(Number(cents || 0) / 100).toFixed(2)}`;
}

function formatNumber(value) {
    return new Intl.NumberFormat('zh-CN').format(Number(value || 0));
}

function formatCompact(value) {
    const number = Number(value || 0);
    if (number >= 10000) return `${(number / 10000).toFixed(number >= 100000 ? 1 : 0)}w`;
    return formatNumber(number);
}

onMounted(load);
</script>

<style scoped>
.admin-console {
    display: grid;
    grid-template-columns: minmax(13.5rem, 15rem) minmax(0, 1fr);
    gap: 1rem;
}

.admin-sidebar,
.admin-main,
.admin-detail-drawer {
    border: 1px solid var(--studio-border);
    background: rgba(255, 255, 255, 0.86);
    box-shadow: var(--studio-soft-shadow);
    backdrop-filter: blur(18px);
}

.admin-sidebar {
    position: sticky;
    top: 1rem;
    height: calc(100dvh - 8rem);
    min-height: 42rem;
    overflow: auto;
    border-radius: 1.5rem;
    padding: 1rem;
}

.admin-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.4rem;
}

.admin-brand-mark {
    display: grid;
    width: 2.5rem;
    height: 2.5rem;
    place-items: center;
    border-radius: 0.95rem;
    background: var(--studio-text);
    color: white;
}

.admin-nav {
    margin-top: 1.35rem;
    display: grid;
    gap: 0.45rem;
}

.admin-nav-button {
    display: flex;
    min-height: 2.75rem;
    align-items: center;
    gap: 0.65rem;
    border-radius: 0.95rem;
    padding: 0.75rem 0.85rem;
    color: var(--studio-soft);
    text-align: left;
    font-size: 0.875rem;
    font-weight: 800;
    transition: 160ms ease;
}

.admin-nav-button:hover,
.admin-nav-button-active {
    background: var(--studio-accent-soft);
    color: var(--studio-accent-strong);
}

.admin-nav-badge {
    margin-left: auto;
    border-radius: 999px;
    background: white;
    padding: 0.15rem 0.45rem;
    font-size: 0.7rem;
}

.admin-sidebar-note {
    margin-top: 1.5rem;
    border-radius: 1.125rem;
    background: var(--studio-subtle);
    padding: 1rem;
}

.admin-main {
    min-width: 0;
    border-radius: 1.5rem;
    padding: 1rem;
}

.admin-main-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    border-radius: 1.25rem;
    background: white;
    padding: 1.25rem;
    box-shadow: var(--studio-soft-shadow);
}

.admin-error {
    margin-top: 1rem;
    border-radius: 1rem;
    border: 1px solid #ffd6d6;
    background: var(--studio-danger-soft);
    padding: 0.85rem 1rem;
    color: #a43f3f;
    font-size: 0.875rem;
}

.admin-loading-grid,
.admin-page-grid {
    margin-top: 1rem;
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 1rem;
}

.admin-card,
.admin-metric-card {
    border-radius: 1.25rem;
    border: 1px solid var(--studio-border);
    background: white;
    padding: 1rem;
    box-shadow: 0 8px 22px rgba(29, 43, 58, 0.06);
}

.admin-metric-card {
    grid-column: span 3 / span 3;
}

.admin-metric-card span,
.admin-action-card span,
.admin-plan-card span {
    font-size: 0.75rem;
    color: var(--studio-muted);
}

.admin-metric-card strong,
.admin-action-card strong {
    display: block;
    margin-top: 0.5rem;
    color: var(--studio-text);
    font-size: 2rem;
    font-weight: 900;
}

.admin-metric-card p,
.admin-action-card p {
    margin-top: 0.35rem;
    font-size: 0.78rem;
    color: var(--studio-muted);
}

.admin-metric-card.blue,
.admin-action-card.blue {
    background: var(--studio-accent-soft);
    border-color: var(--studio-border-strong);
}

.admin-metric-card.amber,
.admin-action-card.amber {
    background: #fff8ea;
    border-color: #f2ddb2;
}

.admin-action-card.red,
.admin-mini-stat.danger {
    background: var(--studio-danger-soft);
    border-color: #ffd6d6;
}

.admin-card-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
}

.admin-card-heading h3 {
    font-size: 1rem;
    font-weight: 900;
}

.admin-card-heading p {
    margin-top: 0.35rem;
    color: var(--studio-muted);
    font-size: 0.78rem;
    line-height: 1.6;
}

.admin-action-card,
.admin-wallet-card,
.admin-project-row,
.admin-model-row {
    display: block;
    width: 100%;
    border-radius: 1.125rem;
    border: 1px solid var(--studio-border);
    background: white;
    padding: 1rem;
    text-align: left;
    transition: 160ms ease;
}

.admin-action-card:hover,
.admin-wallet-card:hover,
.admin-project-row:hover,
.admin-model-row:hover {
    border-color: var(--studio-border-strong);
    box-shadow: var(--studio-soft-shadow);
    transform: translateY(-1px);
}

.admin-model-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
}

.admin-health-ring {
    margin: 1.5rem auto 0;
    display: grid;
    width: 10.5rem;
    height: 10.5rem;
    place-items: center;
    border-radius: 999px;
    background:
        radial-gradient(circle at center, white 57%, transparent 58%),
        conic-gradient(var(--studio-accent) 0 91%, #dbe8f6 91% 100%);
}

.admin-health-ring strong {
    display: block;
    font-size: 1.7rem;
    font-weight: 900;
    text-align: center;
}

.admin-health-ring span {
    font-size: 0.75rem;
    color: var(--studio-muted);
}

.admin-list-row,
.admin-table-row,
.admin-order-row,
.admin-invite-row {
    display: grid;
    align-items: center;
    gap: 0.75rem;
    border-radius: 1rem;
    border: 1px solid var(--studio-border);
    background: white;
    padding: 0.85rem;
    text-align: left;
}

.admin-list-row {
    grid-template-columns: minmax(0, 1fr) auto;
    width: 100%;
}

.admin-list-row strong,
.admin-project-row strong,
.admin-wallet-card strong {
    display: block;
    overflow: hidden;
    color: var(--studio-text);
    font-size: 0.9rem;
    font-weight: 850;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-list-row small,
.admin-project-row span,
.admin-wallet-card span,
.admin-wallet-card small {
    display: block;
    margin-top: 0.25rem;
    overflow: hidden;
    color: var(--studio-muted);
    font-size: 0.75rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-timeline {
    position: relative;
    display: grid;
    gap: 1.25rem;
}

.admin-timeline::before {
    position: absolute;
    bottom: 0.5rem;
    left: 0.45rem;
    top: 0.5rem;
    width: 2px;
    background: var(--studio-border);
    content: '';
}

.admin-timeline-item {
    position: relative;
    display: grid;
    grid-template-columns: 1.15rem minmax(0, 1fr);
    gap: 0.75rem;
}

.admin-timeline-dot {
    position: relative;
    z-index: 1;
    margin-top: 0.25rem;
    width: 0.9rem;
    height: 0.9rem;
    border-radius: 999px;
    background: var(--studio-accent);
}

.admin-timeline-dot.green { background: var(--studio-success); }
.admin-timeline-dot.amber { background: #b7791f; }
.admin-timeline-dot.red { background: var(--studio-danger); }

.admin-timeline-item strong {
    color: var(--studio-text);
    font-size: 0.9rem;
}

.admin-timeline-item p {
    margin-top: 0.3rem;
    color: var(--studio-muted);
    font-size: 0.78rem;
}

.admin-input {
    width: 100%;
    border-radius: 0.875rem;
    border: 1px solid var(--studio-border);
    background: var(--studio-subtle);
    padding: 0.72rem 0.85rem;
    color: var(--studio-text);
    font-size: 0.875rem;
    outline: none;
}

.admin-input:focus {
    border-color: var(--studio-accent);
    box-shadow: 0 0 0 3px rgba(10, 132, 255, 0.12);
}

.admin-table {
    overflow-x: auto;
}

.admin-table-head,
.admin-table-row {
    display: grid;
    min-width: 42rem;
}

.admin-table-head {
    gap: 0.75rem;
    border-radius: 0.9rem;
    background: var(--studio-subtle);
    padding: 0.7rem 0.85rem;
    color: var(--studio-muted);
    font-size: 0.75rem;
    font-weight: 800;
}

.admin-table-row {
    margin-top: 0.5rem;
    color: var(--studio-soft);
    font-size: 0.84rem;
}

.admin-table-row strong {
    display: block;
    color: var(--studio-text);
}

.admin-table-row small {
    display: block;
    color: var(--studio-muted);
}

.admin-table-row-danger {
    border-color: #ffd6d6;
    background: var(--studio-danger-soft);
    color: #a43f3f;
}

.admin-project-row,
.admin-wallet-card {
    border-style: solid;
}

.admin-mini-stat {
    border-radius: 1.125rem;
    border: 1px solid var(--studio-border);
    background: var(--studio-subtle);
    padding: 1rem;
}

.admin-mini-stat span {
    display: block;
    color: var(--studio-muted);
    font-size: 0.75rem;
}

.admin-mini-stat strong {
    margin-top: 0.35rem;
    display: block;
    color: var(--studio-text);
    font-size: 1.45rem;
    font-weight: 900;
}

.admin-skill-row,
.admin-payout-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 1rem;
    border-radius: 1.125rem;
    border: 1px solid var(--studio-border);
    background: white;
    padding: 1rem;
}

.admin-skill-row strong,
.admin-payout-row strong {
    display: block;
    overflow: hidden;
    color: var(--studio-text);
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-skill-row span,
.admin-payout-row p {
    margin-top: 0.3rem;
    display: block;
    color: var(--studio-muted);
    font-size: 0.78rem;
}

.admin-check,
.admin-check-card {
    border-radius: 1rem;
    border: 1px solid var(--studio-border);
    background: var(--studio-subtle);
    padding: 0.85rem;
}

.admin-check {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.admin-plan-card,
.admin-notice-row,
.admin-payment-card {
    border-radius: 1.125rem;
    border: 1px solid var(--studio-border);
    background: white;
    padding: 1rem;
}

.admin-plan-card strong,
.admin-notice-row strong {
    display: block;
    margin-top: 0.35rem;
    color: var(--studio-text);
    font-weight: 900;
}

.admin-plan-card p,
.admin-notice-row span {
    margin-top: 0.35rem;
    color: var(--studio-muted);
    font-size: 0.78rem;
}

.admin-payment-card {
    background: linear-gradient(180deg, white 0%, rgba(247, 250, 253, 0.78) 100%);
}

.admin-switch {
    position: relative;
    display: inline-flex;
    cursor: pointer;
}

.admin-switch input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.admin-switch span {
    position: relative;
    width: 2.75rem;
    height: 1.55rem;
    border-radius: 999px;
    background: #dbe4ee;
    transition: 160ms ease;
}

.admin-switch span::after {
    position: absolute;
    top: 0.18rem;
    left: 0.2rem;
    width: 1.18rem;
    height: 1.18rem;
    border-radius: 999px;
    background: white;
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.18);
    content: '';
    transition: 160ms ease;
}

.admin-switch input:checked + span {
    background: var(--studio-accent);
}

.admin-switch input:checked + span::after {
    transform: translateX(1.15rem);
}

.admin-order-row {
    grid-template-columns: minmax(0, 1fr) auto auto auto;
}

.admin-invite-row {
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1fr) auto;
}

.admin-check-card.good {
    background: #edf8f2;
    border-color: #cde9d9;
}

.admin-check-card.warn {
    background: #fff8ea;
    border-color: #f2ddb2;
}

.admin-check-card strong {
    color: var(--studio-text);
}

.admin-check-card p {
    margin-top: 0.45rem;
    color: var(--studio-muted);
    font-size: 0.8rem;
    line-height: 1.6;
}

.admin-detail-drawer {
    position: fixed;
    bottom: 1rem;
    right: 1rem;
    top: 1rem;
    z-index: 30;
    width: min(26rem, calc(100vw - 2rem));
    overflow: auto;
    border-radius: 1.5rem;
    padding: 1rem;
}

.admin-confirm-backdrop {
    position: fixed;
    inset: 0;
    z-index: 40;
    display: grid;
    place-items: center;
    background: rgba(23, 26, 31, 0.24);
    padding: 1rem;
    backdrop-filter: blur(8px);
}

.admin-confirm-panel {
    width: min(28rem, 100%);
    border-radius: 1.4rem;
    border: 1px solid var(--studio-border);
    background: white;
    padding: 1.25rem;
    box-shadow: var(--studio-shadow);
}

.admin-drawer-line {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    border-radius: 1rem;
    background: var(--studio-subtle);
    padding: 0.85rem;
    color: var(--studio-muted);
    font-size: 0.85rem;
}

.admin-drawer-line strong {
    color: var(--studio-text);
}

@media (max-width: 1100px) {
    .admin-console {
        grid-template-columns: 1fr;
    }

    .admin-sidebar {
        position: static;
        height: auto;
        min-height: 0;
    }

    .admin-nav {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .admin-metric-card {
        grid-column: span 6 / span 6;
    }
}

@media (max-width: 760px) {
    .admin-main-header,
    .admin-card-heading,
    .admin-skill-row,
    .admin-payout-row {
        grid-template-columns: 1fr;
        flex-direction: column;
    }

    .admin-page-grid {
        grid-template-columns: 1fr;
    }

    .admin-page-grid > *,
    .admin-metric-card {
        grid-column: 1 / -1;
    }

    .admin-nav {
        grid-template-columns: 1fr;
    }
}

/* 2026 Web redesign overlay for the operations console. */
.admin-console {
    gap: 1.35rem;
}

.admin-sidebar,
.admin-main,
.admin-detail-drawer {
    border-color: rgba(255, 255, 255, 0.74);
    background: rgba(255, 255, 255, 0.62);
    box-shadow: 0 26px 70px rgba(25, 48, 76, 0.12);
    backdrop-filter: blur(22px);
}

.admin-sidebar {
    border-radius: 2.2rem;
}

.admin-main {
    border-radius: 2.2rem;
    padding: 1.2rem;
}

.admin-brand-mark,
.admin-nav-button-active,
.admin-nav-button:hover {
    background: #172235;
    color: white;
}

.admin-sidebar-note {
    border-radius: 1.5rem;
    background: #eaf4ff;
}

.admin-main-header,
.admin-card,
.admin-metric-card,
.admin-action-card,
.admin-wallet-card,
.admin-project-row,
.admin-model-row,
.admin-list-row,
.admin-table-row,
.admin-skill-row,
.admin-payout-row,
.admin-plan-card,
.admin-notice-row,
.admin-payment-card {
    border-color: rgba(255, 255, 255, 0.78);
    border-radius: 1.75rem;
    background: rgba(255, 255, 255, 0.72);
    box-shadow: 0 16px 36px rgba(18, 33, 55, 0.08);
    backdrop-filter: blur(18px);
}

.admin-main-header {
    border: 1px solid rgba(255, 255, 255, 0.78);
}

.admin-metric-card.blue,
.admin-action-card.blue {
    background: #eaf4ff;
}

.admin-metric-card.amber,
.admin-action-card.amber {
    background: #fff3e5;
}

.admin-action-card.red,
.admin-mini-stat.danger {
    background: #fff1f1;
}

.admin-input,
.admin-table-head,
.admin-mini-stat,
.admin-check,
.admin-check-card,
.admin-drawer-line {
    border-color: rgba(255, 255, 255, 0.74);
    border-radius: 1.25rem;
    background: rgba(242, 247, 255, 0.76);
}

.admin-health-ring {
    background:
        radial-gradient(circle at center, rgba(255, 255, 255, 0.92) 57%, transparent 58%),
        conic-gradient(#2f73ff 0 91%, #dbe8f6 91% 100%);
}
</style>
