import DashboardView from './views/DashboardView.vue';
import BidangView from './views/BidangView.vue';
import PeriodeRenstraView from './views/PeriodeRenstraView.vue';
import PerencanaanPeriodeView from './views/PerencanaanPeriodeView.vue';
import IntelligenceView from './views/IntelligenceView.vue';
import ItToolsView from './views/ItToolsView.vue';
import TutorialView from './views/TutorialView.vue';
import LaporanAkhirView from './views/LaporanAkhirView.vue';

export default [
    {
        path: '/super-admin/dashboard',
        name: 'super-admin.dashboard',
        component: DashboardView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/bidang',
        name: 'super-admin.bidang',
        component: BidangView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/periode',
        name: 'super-admin.periode',
        component: PeriodeRenstraView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/perencanaan',
        name: 'super-admin.perencanaan',
        component: PerencanaanPeriodeView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/intelligence',
        name: 'super-admin.intelligence',
        component: IntelligenceView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/laporan-akhir',
        name: 'super-admin.laporan-akhir',
        component: LaporanAkhirView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/tutorial',
        name: 'super-admin.tutorial',
        component: TutorialView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/super-admin/it-tools',
        name: 'super-admin.it-tools',
        component: ItToolsView,
        meta: { requiresAuth: true, role: 'super_admin' },
    },
];
