<template>
    <section class="studio-shell flex min-h-screen items-center justify-center px-5 py-10">
        <div class="w-full max-w-6xl">
            <button class="secondary-button mb-4" type="button" @click="$emit('navigate', '/')">
                返回官网
            </button>
            <div class="grid overflow-hidden rounded-[1.5rem] border border-[var(--studio-border)] bg-white shadow-2xl shadow-slate-900/10 lg:grid-cols-[0.95fr_1.05fr]">
            <div class="relative min-h-[560px] overflow-hidden border-b border-[var(--studio-border)] bg-[var(--studio-sidebar)] p-8 lg:border-b-0 lg:border-r">
                <div class="relative flex h-full flex-col justify-between">
                    <div>
                        <div class="mb-10 inline-flex items-center gap-2 rounded-full bg-[var(--studio-accent-soft)] px-4 py-2 text-sm font-bold text-[var(--studio-soft)]">
                            <Sparkles class="size-4 text-[var(--studio-accent)]" />
                            邀请制内测
                        </div>
                        <div class="mb-8 grid size-20 place-items-center rounded-[1.5rem] bg-white text-[var(--studio-accent)] shadow-lg shadow-slate-900/10">
                            <BookOpen class="size-9" />
                        </div>
                        <h1 class="max-w-xl text-4xl font-bold leading-tight tracking-normal text-[var(--studio-text)] md:text-5xl">
                            邀请制创作工作台
                        </h1>
                        <p class="mt-6 max-w-xl text-lg leading-8 text-[var(--studio-muted)]">
                            从一句创意开始，和 AI 一起搭建长篇小说资料库、章节工程和正文候选稿。
                        </p>
                    </div>
                    <div class="grid gap-3 text-sm text-[var(--studio-soft)] sm:grid-cols-3">
                        <div class="rounded-2xl border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                            <BookOpen class="mb-3 size-5 text-[var(--studio-accent)]" />
                            结构化记忆
                        </div>
                        <div class="rounded-2xl border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                            <Layers3 class="mb-3 size-5 text-[var(--studio-accent)]" />
                            卷篇章节
                        </div>
                        <div class="rounded-2xl border border-[var(--studio-border)] bg-white p-4 shadow-sm">
                            <Bot class="mb-3 size-5 text-[var(--studio-accent)]" />
                            对话式创作
                        </div>
                    </div>
                </div>
            </div>

            <form class="p-8 md:p-10" @submit.prevent="submit">
                <div class="mb-8 flex items-center justify-between gap-4">
                    <div>
                        <p class="section-title">账户</p>
                        <h2 class="mt-2 text-3xl font-bold">{{ mode === 'login' ? '登录工作台' : '创建内测账户' }}</h2>
                    </div>
                    <button class="secondary-button" type="button" @click="toggleMode">
                        {{ mode === 'login' ? '邀请码注册' : '已有账号' }}
                    </button>
                </div>

                <label v-if="mode === 'register'" class="field-label mb-4">
                    昵称
                    <input v-model="form.name" class="field-control" required>
                </label>

                <label class="field-label mb-4">
                    邮箱
                    <input v-model="form.email" type="email" class="field-control" required>
                </label>

                <label class="field-label mb-4">
                    密码
                    <input v-model="form.password" type="password" class="field-control" required>
                </label>

                <label v-if="mode === 'register'" class="field-label mb-6">
                    邀请码
                    <input v-model="form.invitation_code" class="field-control" placeholder="WUDI-NEICE" required>
                </label>

                <p v-if="error" class="mb-4 rounded-2xl border border-[#ffd6d6] bg-[var(--studio-danger-soft)] px-4 py-3 text-sm text-[#a43f3f]">{{ error }}</p>

                <button class="primary-button w-full py-3" :disabled="loading">
                    <KeyRound class="size-4" />
                    {{ loading ? '处理中...' : mode === 'login' ? '进入工作台' : '创建账户' }}
                </button>

                <p class="mt-6 rounded-2xl border border-[var(--studio-border)] bg-[var(--studio-subtle)] px-4 py-3 text-sm leading-6 text-[var(--studio-muted)]">
                    开发环境默认管理员：admin@example.com / password。正式部署前请立即修改。
                </p>
            </form>
            </div>
        </div>
    </section>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { login, register } from '../services/authApi';

const emit = defineEmits(['authenticated', 'navigate']);
const mode = ref('login');
const loading = ref(false);
const error = ref('');
const form = reactive({
    name: '',
    email: 'admin@example.com',
    password: 'password',
    invitation_code: '',
});

function toggleMode() {
    mode.value = mode.value === 'login' ? 'register' : 'login';
    error.value = '';
}

async function submit() {
    loading.value = true;
    error.value = '';

    const payload = mode.value === 'login'
        ? { email: form.email, password: form.password }
        : { name: form.name, email: form.email, password: form.password, invitation_code: form.invitation_code };

    try {
        const data = mode.value === 'login' ? await login(payload) : await register(payload);
        emit('authenticated', data.user);
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}
</script>
