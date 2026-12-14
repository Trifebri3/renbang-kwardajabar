import DashboardView from './views/DashboardView.vue';

export default [
    {
        path: '/pimpinan/dashboard',
        name: 'pimpinan.dashboard',
        component: DashboardView,
        meta: { requiresAuth: true, role: 'pimpinan' },
    },
];
