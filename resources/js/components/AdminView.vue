<template>
    <section class="studio-shell min-h-screen text-[var(--studio-text)]">
        <div class="mx-auto flex min-h-screen w-full max-w-[1600px] flex-col p-3 md:p-5">
            <header class="studio-topbar flex h-auto min-h-16 items-center justify-between gap-3 rounded-[1.375rem] px-4 py-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="grid size-10 shrink-0 place-items-center rounded-2xl bg-[var(--studio-text)] text-white shadow-lg shadow-slate-900/10">
                        <LayoutDashboard class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-bold md:text-lg">运营后台</h1>
                        <p class="truncate text-xs text-[var(--studio-muted)] md:text-sm">邀请制内测、模型配置、AI 调用日志与项目健康度</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a class="secondary-button hidden sm:inline-flex" href="/workspace">
                        <BookOpen class="size-4" />
                        返回工作台
                    </a>
                    <span class="hidden max-w-28 truncate text-sm font-semibold text-[var(--studio-muted)] sm:inline">{{ user.name }}</span>
                    <button class="icon-button" title="退出登录" @click="$emit('logout')">
                        <LogOut class="size-4" />
                    </button>
                </div>
            </header>

            <div v-if="user.role !== 'admin'" class="mt-4 grid flex-1 place-items-center rounded-[1.375rem] border border-[var(--studio-border)] bg-white p-8 text-center shadow-xl shadow-slate-900/10">
                <div class="max-w-md">
                    <div class="mx-auto mb-4 grid size-14 place-items-center rounded-3xl bg-[var(--studio-danger-soft)] text-[var(--studio-danger)]">
                        <ShieldCheck class="size-7" />
                    </div>
                    <h2 class="text-2xl font-bold">无后台权限</h2>
                    <p class="mt-3 text-sm leading-6 text-[var(--studio-muted)]">当前账号不是管理员，不能进入运营后台。</p>
                    <a class="primary-button mt-6" href="/workspace">返回工作台</a>
                </div>
            </div>

            <AdminPanel v-else class="mt-4 flex-1" full-page />
        </div>
    </section>
</template>

<script setup>
import AdminPanel from './AdminPanel.vue';

defineProps({
    user: { type: Object, required: true },
});

defineEmits(['logout']);
</script>
