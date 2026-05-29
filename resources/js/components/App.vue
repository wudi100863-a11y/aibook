<template>
    <main class="min-h-screen">
        <OfficialHomeView v-if="isHomeRoute || isUnknownRoute" :user="user" @navigate="navigate" />
        <section v-else-if="isSessionLoading" class="studio-shell grid min-h-screen place-items-center px-5 text-center">
            <div class="rounded-[1.25rem] border border-[var(--studio-border)] bg-white px-6 py-5 shadow-lg shadow-slate-900/10">
                <p class="section-title">MOJING AI</p>
                <p class="mt-2 text-sm text-[var(--studio-muted)]">正在确认登录状态...</p>
            </div>
        </section>
        <AuthView v-else-if="shouldShowAuth" @authenticated="setUser" @navigate="navigate" />
        <AdminView v-else-if="isAdminRoute" :user="user" @logout="logout" />
        <UserCenterView v-else-if="isUserRoute" :user="user" @logout="logout" />
        <WorkspaceView v-else-if="isWorkspaceRoute" :user="user" @logout="logout" />
        <OfficialHomeView v-else :user="user" @navigate="navigate" />
    </main>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AdminView from './AdminView.vue';
import AuthView from './AuthView.vue';
import OfficialHomeView from './OfficialHomeView.vue';
import UserCenterView from './UserCenterView.vue';
import WorkspaceView from './WorkspaceView.vue';
import { fetchSession, logout as logoutRequest } from '../services/authApi';

const user = ref(null);
const currentPath = ref(window.location.pathname);
const sessionReady = ref(false);
const knownPublicRoutes = ['/', '/login'];
const isHomeRoute = computed(() => currentPath.value === '/');
const isLoginRoute = computed(() => currentPath.value === '/login' || currentPath.value.startsWith('/login/'));
const isAdminRoute = computed(() => currentPath.value === '/admin' || currentPath.value.startsWith('/admin/'));
const isUserRoute = computed(() => currentPath.value === '/user' || currentPath.value.startsWith('/user/'));
const isWorkspaceRoute = computed(() => currentPath.value === '/workspace' || currentPath.value.startsWith('/workspace/'));
const isProtectedRoute = computed(() => isAdminRoute.value || isUserRoute.value || isWorkspaceRoute.value);
const isUnknownRoute = computed(() => !knownPublicRoutes.includes(currentPath.value)
    && !isAdminRoute.value
    && !isUserRoute.value
    && !isWorkspaceRoute.value);
const isSessionLoading = computed(() => !sessionReady.value && isProtectedRoute.value);
const shouldShowAuth = computed(() => isLoginRoute.value || (sessionReady.value && isProtectedRoute.value && !user.value));

function setUser(nextUser) {
    user.value = nextUser;
    navigate('/workspace');
}

async function logout() {
    await logoutRequest().catch(() => null);
    user.value = null;
    navigate('/');
}

function navigate(path, replace = false) {
    if (currentPath.value !== path) {
        const method = replace ? 'replaceState' : 'pushState';
        window.history[method]({}, '', path);
        currentPath.value = path;
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function syncRouteForAuth() {
    if (! sessionReady.value) {
        return;
    }

    if (isLoginRoute.value && user.value) {
        navigate('/workspace', true);
        return;
    }

    if (isProtectedRoute.value && ! user.value) {
        navigate('/login', true);
    }
}

onMounted(async () => {
    window.addEventListener('popstate', () => {
        currentPath.value = window.location.pathname;
    });

    const session = await fetchSession().catch(() => null);
    user.value = session?.user || null;
    sessionReady.value = true;
    syncRouteForAuth();
});

watch([currentPath, user, sessionReady], syncRouteForAuth);
</script>
