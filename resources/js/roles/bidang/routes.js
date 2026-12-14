import DashboardView from './views/DashboardView.vue';

export default [
    {
        path: '/bidang/dashboard',
        name: 'bidang.dashboard',
        component: DashboardView,
        meta: { requiresAuth: true, role: 'bidang' },
    },
];
