<template>
  <PageHeader pretitle="Laporan" title="Buku Besar Stok & Rekonsiliasi">
    <template #actions>
      <button type="button" class="btn btn-outline-success" @click="exportCsv">Export CSV</button>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div v-if="reconciliation" class="alert mb-3" :class="reconciliation.is_balanced ? 'alert-success' : 'alert-danger'">
        <strong>Rekonsiliasi Saldo ({{ reconciliation.scope }}):</strong>
        Net Ledger = <code>{{ reconciliation.ledger_net_quantity }}</code> |
        Saldo Saat Ini = <code>{{ reconciliation.current_balance_quantity }}</code> |
        Selisih = <code>{{ reconciliation.discrepancy }}</code>
        ({{ reconciliation.is_balanced ? 'SEIMBANG' : 'TIDAK SEIMBANG' }})
      </div>

      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2">
          <select v-model="filters.item_id" class="form-select form-select-sm" style="width: 220px" @change="fetchRows(1)">
            <option value="">Semua Barang</option>
            <option v-for="it in items" :key="it.id" :value="it.id">{{ it.sku }} - {{ it.name }}</option>
          </select>
          <select v-model="filters.location_id" class="form-select form-select-sm" style="width: 190px" @change="fetchRows(1)">
            <option value="">Semua Lokasi</option>
            <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option>
          </select>
          <input v-model="filters.date_from" type="date" class="form-control form-control-sm" style="width: 150px" @change="fetchRows(1)" />
          <input v-model="filters.date_to" type="date" class="form-control form-control-sm" style="width: 150px" @change="fetchRows(1)" />
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat buku besar...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada mutasi stok" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>No Transaksi</th>
                <th>Tipe</th>
                <th>Barang</th>
                <th>Dari</th>
                <th>Ke</th>
                <th class="text-end">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td class="small">{{ formatDate(row.occurred_at) }}</td>
                <td class="fw-semibold">{{ row.movement_no }}</td>
                <td><StatusBadge :value="row.movement_type" /></td>
                <td>{{ row.item?.name }}</td>
                <td>{{ row.source_location?.name || '-' }}</td>
                <td>{{ row.destination_location?.name || '-' }}</td>
                <td class="text-end fw-bold">{{ row.quantity }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="meta" @page="fetchRows" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '@/services/api';
import { presentApiError } from '@/services/apiErrors';
import { downloadCsvReport } from '@/services/csvDownload';
import PageHeader from '@/components/PageHeader.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';

const rows = ref([]);
const meta = ref(null);
const reconciliation = ref(null);
const loading = ref(true);
const items = ref([]);
const locations = ref([]);
const filters = reactive({ item_id: '', location_id: '', date_from: '', date_to: '' });

function formatDate(val) {
  return val ? new Date(val).toLocaleString('id-ID') : '-';
}

function currentParams() {
  return {
    item_id: filters.item_id || undefined,
    location_id: filters.location_id || undefined,
    date_from: filters.date_from || undefined,
    date_to: filters.date_to || undefined,
  };
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/reports/stock-ledger', { params: { page, ...currentParams() } });
    rows.value = data.data || [];
    meta.value = data.meta || null;
    reconciliation.value = data.reconciliation || null;
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

function exportCsv() {
  downloadCsvReport('/api/v1/reports/stock-ledger', currentParams(), 'stock-ledger-report.csv');
}

onMounted(async () => {
  try {
    const [itemRes, locRes] = await Promise.all([
      api.get('/api/v1/items', { params: { per_page: 100 } }),
      api.get('/api/v1/locations', { params: { per_page: 100 } }),
    ]);
    items.value = (itemRes.data.data || []).filter((i) => i.tracking_mode === 'QUANTITY');
    locations.value = (locRes.data.data || []).filter((l) => l.is_stock_location);
  } catch {
    // ignore
  }
  await fetchRows(1);
});
</script>
