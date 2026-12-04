<template>
  <PageHeader pretitle="Laporan" title="Laporan Daftar Aset">
    <template #actions>
      <button type="button" class="btn btn-outline-success" @click="exportCsv">Export CSV</button>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="row row-cards mb-3">
        <div v-for="st in ['AVAILABLE', 'IN_USE', 'MAINTENANCE', 'RETIRED', 'LOST']" :key="st" class="col">
          <div class="card card-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
              <StatusBadge :value="st" />
              <strong class="fs-3">{{ summary[st] || 0 }}</strong>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2">
          <select v-model="filters.status" class="form-select form-select-sm" style="width: 170px" @change="fetchRows(1)">
            <option value="">Semua Status</option>
            <option value="AVAILABLE">AVAILABLE</option>
            <option value="IN_USE">IN_USE</option>
            <option value="MAINTENANCE">MAINTENANCE</option>
            <option value="RETIRED">RETIRED</option>
            <option value="LOST">LOST</option>
          </select>
          <select v-model="filters.location_id" class="form-select form-select-sm" style="width: 190px" @change="fetchRows(1)">
            <option value="">Semua Lokasi</option>
            <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option>
          </select>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat laporan aset...</div>
        <EmptyState v-else-if="rows.length === 0" title="Tidak ada data aset" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Asset Tag</th>
                <th>Barang</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Kondisi</th>
                <th>Pemegang Aktif</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td><router-link :to="`/assets/${row.id}`" class="fw-semibold">{{ row.asset_tag }}</router-link></td>
                <td>{{ row.item?.name }}</td>
                <td>{{ row.current_location?.name || '-' }}</td>
                <td><StatusBadge :value="row.status" /></td>
                <td><StatusBadge :value="row.asset_condition" /></td>
                <td>{{ row.active_assignment?.employee?.name || '-' }}</td>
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
const summary = ref({});
const loading = ref(true);
const locations = ref([]);
const filters = reactive({ status: '', location_id: '' });

function currentParams() {
  return {
    status: filters.status || undefined,
    location_id: filters.location_id || undefined,
  };
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/reports/assets', { params: { page, ...currentParams() } });
    rows.value = data.data || [];
    meta.value = data.meta || null;
    summary.value = data.summary?.by_status || {};
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

function exportCsv() {
  downloadCsvReport('/api/v1/reports/assets', currentParams(), 'asset-report.csv');
}

onMounted(async () => {
  try {
    const { data } = await api.get('/api/v1/locations', { params: { per_page: 100 } });
    locations.value = data.data || [];
  } catch {
    // ignore
  }
  await fetchRows(1);
});
</script>
