<template>
  <PageHeader pretitle="Ringkasan Operasional" title="Dashboard">
    <template v-if="auth.canWrite" #actions>
      <div class="btn-list">
        <router-link to="/stock-movements" class="btn btn-primary">Catat Transaksi Stok</router-link>
        <router-link to="/assets" class="btn btn-outline-primary">Registrasi Aset</router-link>
        <router-link to="/asset-assignments" class="btn btn-outline-secondary">Assign Aset</router-link>
      </div>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="row row-deck row-cards mb-4">
        <div v-for="card in statusCards" :key="card.key" class="col-sm-6 col-lg">
          <div class="card">
            <div class="card-body">
              <div class="subheader">{{ card.label }}</div>
              <div class="h1 mb-1">{{ summary[card.key] || 0 }}</div>
              <StatusBadge :value="card.key" />
            </div>
          </div>
        </div>
      </div>

      <div class="row row-cards">
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Peringatan Stok di Bawah Minimum</h3>
              <div class="card-actions">
                <router-link to="/reports/stock" class="btn btn-sm btn-outline-primary">Lihat Semua</router-link>
              </div>
            </div>
            <div v-if="loading" class="card-body text-center text-secondary">Memuat data...</div>
            <EmptyState v-else-if="lowStock.length === 0" title="Semua stok aman" subtitle="Tidak ada item di bawah batas minimum." />
            <div v-else class="table-responsive">
              <table class="table table-vcenter card-table">
                <thead>
                  <tr>
                    <th>SKU / Barang</th>
                    <th>Lokasi</th>
                    <th class="text-end">Saldo</th>
                    <th class="text-end">Min</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in lowStock" :key="row.id">
                    <td>
                      <div class="fw-semibold">{{ row.item?.name }}</div>
                      <div class="small text-secondary">{{ row.item?.sku }}</div>
                    </td>
                    <td>{{ row.location?.name }}</td>
                    <td class="text-end text-danger fw-bold">{{ row.quantity }}</td>
                    <td class="text-end">{{ row.min_quantity }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Tiket Maintenance Terbuka</h3>
              <div class="card-actions">
                <router-link to="/maintenance-tickets" class="btn btn-sm btn-outline-primary">Lihat Semua</router-link>
              </div>
            </div>
            <div v-if="loading" class="card-body text-center text-secondary">Memuat data...</div>
            <EmptyState v-else-if="openTickets.length === 0" title="Tidak ada tiket OPEN" />
            <div v-else class="table-responsive">
              <table class="table table-vcenter card-table">
                <thead>
                  <tr>
                    <th>No Tiket</th>
                    <th>Aset</th>
                    <th>Keluhan</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="ticket in openTickets" :key="ticket.id">
                    <td class="fw-semibold">{{ ticket.ticket_no }}</td>
                    <td>{{ ticket.asset?.asset_tag }}</td>
                    <td class="text-truncate" style="max-width: 220px">{{ ticket.issue_description }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '@/services/api';
import { presentApiError } from '@/services/apiErrors';
import { useAuthStore } from '@/stores/auth';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';

const auth = useAuthStore();
const loading = ref(true);
const summary = ref({});
const lowStock = ref([]);
const openTickets = ref([]);

const statusCards = [
  { key: 'AVAILABLE', label: 'Aset Tersedia' },
  { key: 'IN_USE', label: 'Sedang Dipakai' },
  { key: 'MAINTENANCE', label: 'Maintenance' },
  { key: 'RETIRED', label: 'Retired' },
  { key: 'LOST', label: 'Hilang' },
];

onMounted(async () => {
  try {
    const [assetsRes, stockRes, ticketsRes] = await Promise.all([
      api.get('/api/v1/reports/assets', { params: { per_page: 5 } }),
      api.get('/api/v1/reports/stock', { params: { below_min: 1, per_page: 5 } }),
      api.get('/api/v1/maintenance-tickets', { params: { status: 'OPEN', per_page: 5 } }),
    ]);

    summary.value = assetsRes.data.summary?.by_status || {};
    lowStock.value = stockRes.data.data || [];
    openTickets.value = ticketsRes.data.data || [];
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
});
</script>
