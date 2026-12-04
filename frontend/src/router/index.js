import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { showError } from '@/lib/alerts';
import AppLayout from '@/layouts/AppLayout.vue';
import LoginPage from '@/pages/LoginPage.vue';
import DashboardPage from '@/pages/DashboardPage.vue';
import ItemsPage from '@/pages/ItemsPage.vue';
import CategoriesPage from '@/pages/CategoriesPage.vue';
import UnitsPage from '@/pages/UnitsPage.vue';
import LocationsPage from '@/pages/LocationsPage.vue';
import DepartmentsPage from '@/pages/DepartmentsPage.vue';
import EmployeesPage from '@/pages/EmployeesPage.vue';
import UsersPage from '@/pages/UsersPage.vue';
import RolesPage from '@/pages/RolesPage.vue';
import StockBalancesPage from '@/pages/StockBalancesPage.vue';
import StockMovementsPage from '@/pages/StockMovementsPage.vue';
import AssetsPage from '@/pages/AssetsPage.vue';
import AssetDetailPage from '@/pages/AssetDetailPage.vue';
import AssetAssignmentsPage from '@/pages/AssetAssignmentsPage.vue';
import MaintenanceTicketsPage from '@/pages/MaintenanceTicketsPage.vue';
import AssetRetirementsPage from '@/pages/AssetRetirementsPage.vue';
import ReportStockPage from '@/pages/ReportStockPage.vue';
import ReportAssetsPage from '@/pages/ReportAssetsPage.vue';
import ReportStockLedgerPage from '@/pages/ReportStockLedgerPage.vue';
import AuditLogsPage from '@/pages/AuditLogsPage.vue';

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginPage,
    meta: { requiresAuth: false },
  },
  {
    path: '/',
    component: AppLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'dashboard', component: DashboardPage },
      { path: 'items', name: 'items', component: ItemsPage },
      { path: 'categories', name: 'categories', component: CategoriesPage },
      { path: 'units', name: 'units', component: UnitsPage },
      { path: 'locations', name: 'locations', component: LocationsPage },
      { path: 'departments', name: 'departments', component: DepartmentsPage },
      { path: 'employees', name: 'employees', component: EmployeesPage },
      { path: 'stock-balances', name: 'stock-balances', component: StockBalancesPage },
      { path: 'stock-movements', name: 'stock-movements', component: StockMovementsPage },
      { path: 'assets', name: 'assets', component: AssetsPage },
      { path: 'assets/:id', name: 'asset-detail', component: AssetDetailPage },
      { path: 'asset-assignments', name: 'asset-assignments', component: AssetAssignmentsPage },
      { path: 'maintenance-tickets', name: 'maintenance-tickets', component: MaintenanceTicketsPage },
      { path: 'asset-retirements', name: 'asset-retirements', component: AssetRetirementsPage },
      { path: 'reports/stock', name: 'report-stock', component: ReportStockPage },
      { path: 'reports/assets', name: 'report-assets', component: ReportAssetsPage },
      { path: 'reports/stock-ledger', name: 'report-stock-ledger', component: ReportStockLedgerPage },
      {
        path: 'audit-logs',
        name: 'audit-logs',
        component: AuditLogsPage,
        meta: { roles: ['ADMIN'] },
      },
      {
        path: 'users',
        name: 'users',
        component: UsersPage,
        meta: { roles: ['ADMIN'] },
      },
      {
        path: 'roles',
        name: 'roles',
        component: RolesPage,
        meta: { roles: ['ADMIN'] },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(async (to) => {
  const auth = useAuthStore();

  if (!auth.initialized) {
    await auth.fetchMe();
  }

  if (to.meta.requiresAuth !== false && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } };
  }

  if (to.name === 'login' && auth.isAuthenticated) {
    return { name: 'dashboard' };
  }

  if (to.meta.roles && !to.meta.roles.includes(auth.roleCode)) {
    await showError('Halaman ini khusus Administrator.');
    return { name: 'dashboard' };
  }

  return true;
});

export default router;
