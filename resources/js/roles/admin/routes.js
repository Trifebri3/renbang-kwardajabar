import MonitoringView from './views/MonitoringView.vue';
import PerencanaanView from './views/PerencanaanView.vue';
import EvaluasiLaporanView from './views/EvaluasiLaporanView.vue';
import KwarcabView from './views/KwarcabView.vue';
import OperatorView from './views/OperatorView.vue';
import TutorialView from './views/TutorialView.vue';
import LaporanAkhirView from './views/LaporanAkhirView.vue';

export default [
    {
        path: '/admin/dashboard',
        redirect: '/admin/monitoring',
    },
    {
        path: '/admin/monitoring',
        name: 'admin.monitoring',
        component: MonitoringView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
    {
        path: '/admin/perencanaan',
        name: 'admin.perencanaan',
        component: PerencanaanView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
    {
        path: '/admin/evaluasi-laporan',
        name: 'admin.evaluasi-laporan',
        component: EvaluasiLaporanView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
    {
        path: '/admin/kwarcab',
        name: 'admin.kwarcab',
        component: KwarcabView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
    {
        path: '/admin/operator',
        name: 'admin.operator',
        component: OperatorView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
    {
        path: '/admin/laporan-akhir',
        name: 'admin.laporan-akhir',
        component: LaporanAkhirView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
    {
        path: '/admin/tutorial',
        name: 'admin.tutorial',
        component: TutorialView,
        meta: { requiresAuth: true, roles: ['admin', 'super_admin'] },
    },
];
