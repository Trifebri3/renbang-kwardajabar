import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { getRoleDashboardPath, roleRoutes } from '@/roles';
import LoginView from '@/views/LoginView.vue';
import RegisterView from '@/views/RegisterView.vue';
import ForgotPasswordView from '@/views/ForgotPasswordView.vue';
import ResetPasswordView from '@/views/ResetPasswordView.vue';
import PublicFormView from '@/views/PublicFormView.vue';

const routes = [
    {
        path: '/',
        name: 'root',
        redirect: '/dashboard',
    },
    {
        path: '/dashboard',
        name: 'dashboard',
        meta: { requiresAuth: true },
        beforeEnter: () => {
            const auth = useAuthStore();
            return getRoleDashboardPath(auth.user?.role);
        },
        component: { template: '<div />' },
    },
    {
        path: '/login',
        name: 'login',
        component: LoginView,
        meta: { guestOnly: true },
    },
    {
        path: '/register',
        name: 'register',
        component: RegisterView,
        meta: { guestOnly: true },
    },
    {
        path: '/forgot-password',
        name: 'forgot-password',
        component: ForgotPasswordView,
        meta: { guestOnly: true },
    },
    {
        path: '/password-reset/:token',
        name: 'password-reset',
        component: ResetPasswordView,
        meta: { guestOnly: true },
    },
    {
        path: '/f/:slug',
        name: 'public.form',
        component: PublicFormView,
        meta: { public: true },
    },
    ...roleRoutes,
    {
        path: '/:pathMatch(.*)*',
        redirect: '/dashboard',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.initialized) {
        await auth.fetchUser();
    }

    auth.clearFeedback();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return getRoleDashboardPath(auth.user?.role);
    }

    const allowedRoles = to.meta.roles || (to.meta.role ? [to.meta.role] : null);
    if (allowedRoles && !allowedRoles.includes(auth.user?.role)) {
        return getRoleDashboardPath(auth.user?.role);
    }
});

export default router;
