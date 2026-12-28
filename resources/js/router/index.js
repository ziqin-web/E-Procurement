import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const routes = [
    // halaman publik
    { path: '/login', name: 'login', component: () => import('../pages/Login.vue'), meta: { public: true } },
    { path: '/register', name: 'register', component: () => import('../pages/Register.vue'), meta: { public: true } },

    // portal vendor
    {
        path: '/portal',
        component: () => import('../layouts/PortalLayout.vue'),
        meta: { requiresAuth: true, portal: true },
        children: [
            { path: '', redirect: '/portal/opportunities' },
            { path: 'opportunities', name: 'portal-opportunities', component: () => import('../pages/portal/Opportunities.vue'), meta: { title: 'Peluang Pengadaan' } },
            { path: 'rfqs/:id', name: 'portal-rfq-detail', component: () => import('../pages/portal/RfqDetail.vue'), meta: { title: 'Detail RFQ' } },
            { path: 'tenders/:id', name: 'portal-tender-detail', component: () => import('../pages/portal/TenderDetail.vue'), meta: { title: 'Detail Tender' } },
            { path: 'purchase-orders', name: 'portal-pos', component: () => import('../pages/portal/PurchaseOrders.vue'), meta: { title: 'Purchase Order' } },
            { path: 'contracts', name: 'portal-contracts', component: () => import('../pages/portal/Contracts.vue'), meta: { title: 'Kontrak' } },
            { path: 'invoices', name: 'portal-invoices', component: () => import('../pages/portal/Invoices.vue'), meta: { title: 'Invoice' } },
            { path: 'profile', name: 'portal-profile', component: () => import('../pages/portal/Profile.vue'), meta: { title: 'Profil & Legalitas' } },
        ],
    },

    // aplikasi internal
    {
        path: '/',
        component: () => import('../layouts/MainLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            { path: '', redirect: '/dashboard' },
            { path: 'dashboard', name: 'dashboard', component: () => import('../pages/Dashboard.vue'), meta: { title: 'Dashboard' } },
            { path: 'notifications', name: 'notifications', component: () => import('../pages/Notifications.vue'), meta: { title: 'Notifikasi' } },

            { path: 'planning', name: 'planning', component: () => import('../pages/Planning.vue'), meta: { title: 'Procurement Planning' } },

            { path: 'requisitions', name: 'requisitions', component: () => import('../pages/Requisition.vue'), meta: { title: 'Purchase Requisition' } },

            { path: 'approvals', name: 'approvals', component: () => import('../pages/Approval.vue'), meta: { title: 'Approval Management' } },

            { path: 'vendors', name: 'vendors', component: () => import('../pages/Vendor.vue'), meta: { title: 'Vendor Management' } },

            { path: 'rfqs', name: 'rfqs', component: () => import('../pages/Rfq.vue'), meta: { title: 'E-Sourcing / RFQ' } },

            { path: 'tenders', name: 'tenders', component: () => import('../pages/Tender.vue'), meta: { title: 'E-Tendering' } },

            { path: 'evaluations', name: 'evaluations', component: () => import('../pages/Evaluation.vue'), meta: { title: 'Bid Evaluation' } },

            { path: 'purchase-orders', name: 'purchase-orders', component: () => import('../pages/PurchaseOrder.vue'), meta: { title: 'Purchase Order' } },

            { path: 'contracts', name: 'contracts', component: () => import('../pages/Contract.vue'), meta: { title: 'Contract' } },

            { path: 'receipts', name: 'receipts', component: () => import('../pages/Receipt.vue'), meta: { title: 'Penerimaan (BAST)' } },

            { path: 'invoices', name: 'invoices', component: () => import('../pages/Invoice.vue'), meta: { title: 'Invoice' } },

            { path: 'performance', name: 'performance', component: () => import('../pages/Performance.vue'), meta: { title: 'Vendor Performance' } },

            { path: 'reports', name: 'reports', component: () => import('../pages/Reports.vue'), meta: { title: 'Reporting & Analytics' } },

            { path: 'master', name: 'master', component: () => import('../pages/Master.vue'), meta: { title: 'Master Data' } },
            { path: 'admin', name: 'admin', component: () => import('../pages/Admin.vue'), meta: { title: 'System Administration' } },
        ],
    },

    { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach((to) => {
    const auth = useAuthStore();

    if (to.meta.public) {
        if (auth.isAuthenticated) return auth.isVendor ? '/portal' : '/dashboard';
        return true;
    }

    if (!auth.isAuthenticated) return '/login';

    // Vendor hanya boleh ke portal; user internal tidak boleh ke portal
    if (auth.isVendor && !to.path.startsWith('/portal')) return '/portal';
    if (!auth.isVendor && to.path.startsWith('/portal')) return '/dashboard';

    return true;
});

export default router;
