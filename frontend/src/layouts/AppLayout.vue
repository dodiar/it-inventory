<template>
  <div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
      <div class="container-fluid">
        <button
          class="navbar-toggler"
          type="button"
          aria-label="Toggle navigation"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <span class="navbar-toggler-icon"></span>
        </button>

        <h1 class="navbar-brand navbar-brand-autodark">
          <router-link to="/" class="text-decoration-none text-white d-flex align-items-center gap-2">
            <IconBoxSeam :size="24" />
            <span>IT Inventory</span>
            <span class="badge bg-blue-lt">v1.3</span>
          </router-link>
        </h1>

        <div class="navbar-nav flex-row d-lg-none">
          <button type="button" class="btn btn-sm btn-outline-light" @click="handleLogout">
            Logout
          </button>
        </div>

        <div class="collapse navbar-collapse" :class="{ show: mobileMenuOpen }" id="sidebar-menu">
          <ul class="navbar-nav pt-lg-3">
            <li class="nav-item">
              <router-link to="/" class="nav-link" active-class="active" exact-active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconHome :size="18" /></span>
                <span class="nav-link-title">Dashboard</span>
              </router-link>
            </li>

            <li class="nav-item mt-2">
              <div class="px-3 text-uppercase text-secondary small fw-bold">Master Data</div>
            </li>
            <li class="nav-item">
              <router-link to="/items" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconPackages :size="18" /></span>
                <span class="nav-link-title">Barang (Items)</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/categories" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconCategory :size="18" /></span>
                <span class="nav-link-title">Kategori</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/units" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconRuler :size="18" /></span>
                <span class="nav-link-title">Satuan</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/locations" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconMapPin :size="18" /></span>
                <span class="nav-link-title">Lokasi</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/departments" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconBuilding :size="18" /></span>
                <span class="nav-link-title">Departemen</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/employees" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconUsers :size="18" /></span>
                <span class="nav-link-title">Pegawai</span>
              </router-link>
            </li>

            <li class="nav-item mt-2">
              <div class="px-3 text-uppercase text-secondary small fw-bold">Stok Gudang</div>
            </li>
            <li class="nav-item">
              <router-link to="/stock-balances" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconBuildingWarehouse :size="18" /></span>
                <span class="nav-link-title">Saldo Stok</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/stock-movements" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconArrowsExchange :size="18" /></span>
                <span class="nav-link-title">Mutasi Stok</span>
              </router-link>
            </li>

            <li class="nav-item mt-2">
              <div class="px-3 text-uppercase text-secondary small fw-bold">Manajemen Aset</div>
            </li>
            <li class="nav-item">
              <router-link to="/assets" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconDevices :size="18" /></span>
                <span class="nav-link-title">Unit Aset</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/asset-assignments" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconUserCheck :size="18" /></span>
                <span class="nav-link-title">Penugasan Aset</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/maintenance-tickets" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconTool :size="18" /></span>
                <span class="nav-link-title">Maintenance</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/asset-retirements" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconArchive :size="18" /></span>
                <span class="nav-link-title">Retirement</span>
              </router-link>
            </li>

            <li class="nav-item mt-2">
              <div class="px-3 text-uppercase text-secondary small fw-bold">Laporan</div>
            </li>
            <li class="nav-item">
              <router-link to="/reports/stock" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconReportAnalytics :size="18" /></span>
                <span class="nav-link-title">Laporan Stok</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/reports/assets" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconFileSpreadsheet :size="18" /></span>
                <span class="nav-link-title">Laporan Aset</span>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/reports/stock-ledger" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconBook :size="18" /></span>
                <span class="nav-link-title">Buku Besar Stok</span>
              </router-link>
            </li>

            <template v-if="auth.isAdmin">
              <li class="nav-item mt-2">
                <div class="px-3 text-uppercase text-secondary small fw-bold">Administrasi</div>
              </li>
              <li class="nav-item">
                <router-link to="/audit-logs" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                  <span class="nav-link-icon d-md-none d-lg-inline-block"><IconHistory :size="18" /></span>
                  <span class="nav-link-title">Audit Logs</span>
                </router-link>
              </li>
              <li class="nav-item">
                <router-link to="/users" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                  <span class="nav-link-icon d-md-none d-lg-inline-block"><IconUserCog :size="18" /></span>
                  <span class="nav-link-title">Pengguna</span>
                </router-link>
              </li>
              <li class="nav-item">
                <router-link to="/roles" class="nav-link" active-class="active" @click="mobileMenuOpen = false">
                  <span class="nav-link-icon d-md-none d-lg-inline-block"><IconShieldLock :size="18" /></span>
                  <span class="nav-link-title">Role</span>
                </router-link>
              </li>
            </template>
          </ul>
        </div>
      </div>
    </aside>

    <header class="navbar navbar-expand-md d-none d-lg-flex d-print-none">
      <div class="container-xl">
        <div class="navbar-nav flex-row order-md-last align-items-center gap-2">
          <button
            type="button"
            class="btn btn-icon btn-ghost-secondary"
            :title="theme === 'dark' ? 'Switch ke Light Mode' : 'Switch ke Dark Mode'"
            @click="toggleTheme"
          >
            <IconSun v-if="theme === 'dark'" :size="18" />
            <IconMoon v-else :size="18" />
          </button>

          <div class="d-flex align-items-center gap-2 px-2">
            <div>
              <div class="fw-semibold">{{ auth.user?.name }}</div>
              <div class="small text-secondary">{{ auth.user?.email }}</div>
            </div>
            <span class="badge bg-azure-lt">{{ auth.roleCode }}</span>
          </div>

          <button type="button" class="btn btn-outline-danger btn-sm" @click="handleLogout">
            <IconLogout :size="16" class="me-1" />
            Logout
          </button>
        </div>
      </div>
    </header>

    <div class="page-wrapper">
      <router-view />
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import {
  IconArchive,
  IconArrowsExchange,
  IconBook,
  IconBoxSeam,
  IconBuilding,
  IconBuildingWarehouse,
  IconCategory,
  IconDevices,
  IconFileSpreadsheet,
  IconHistory,
  IconHome,
  IconLogout,
  IconMapPin,
  IconMoon,
  IconPackages,
  IconReportAnalytics,
  IconRuler,
  IconShieldLock,
  IconSun,
  IconTool,
  IconUserCheck,
  IconUserCog,
  IconUsers,
} from '@tabler/icons-vue';
import { useAuthStore } from '@/stores/auth';
import { confirmAction, showSuccess } from '@/lib/alerts';

const auth = useAuthStore();
const router = useRouter();
const mobileMenuOpen = ref(false);
const theme = ref('light');

function applyTheme(value) {
  theme.value = value;
  document.documentElement.setAttribute('data-bs-theme', value);
  localStorage.setItem('ui_theme', value);
}

function toggleTheme() {
  applyTheme(theme.value === 'dark' ? 'light' : 'dark');
}

async function handleLogout() {
  const ok = await confirmAction({
    title: 'Keluar dari sistem?',
    text: 'Sesi Anda akan diakhiri.',
    confirmText: 'Ya, Logout',
  });
  if (!ok) return;

  await auth.logout();
  await showSuccess('Berhasil logout.');
  await router.push({ name: 'login' });
}

onMounted(() => {
  const saved = localStorage.getItem('ui_theme') || 'light';
  applyTheme(saved === 'dark' ? 'dark' : 'light');
});
</script>
