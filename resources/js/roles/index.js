import superAdminRoutes from './super-admin/routes';
import adminRoutes from './admin/routes';
import bidangRoutes from './bidang/routes';
import pimpinanRoutes from './pimpinan/routes';

export const ROLES = {
    super_admin: {
        label: 'Super Admin',
        dashboardPath: '/super-admin/dashboard',
        badgeClass: 'bg-purple-100 text-purple-800',
    },
    admin: {
        label: 'Admin (Renbang)',
        dashboardPath: '/admin/monitoring',
        badgeClass: 'bg-amber-100 text-amber-800',
    },
    bidang: {
        label: 'Bidang',
        dashboardPath: '/bidang/dashboard',
        badgeClass: 'bg-sky-100 text-sky-800',
    },
    pimpinan: {
        label: 'Pimpinan',
        dashboardPath: '/pimpinan/dashboard',
        badgeClass: 'bg-emerald-100 text-emerald-800',
    },
};

export function getRoleMeta(role) {
    return ROLES[role] || ROLES.bidang;
}

export function getRoleDashboardPath(role) {
    return getRoleMeta(role).dashboardPath;
}

export const roleRoutes = [
    ...superAdminRoutes,
    ...adminRoutes,
    ...bidangRoutes,
    ...pimpinanRoutes,
];
