<template>
  <PageHeader pretitle="Stok Gudang" title="Saldo Stok (QUANTITY)">
    <template v-if="auth.canWrite" #actions>
      <router-link to="/stock-movements" class="btn btn-primary">Catat Transaksi Stok</router-link>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
          <select v-model="filters.location_id" class="form-select form-select-sm" style="width: 200px" @change="fetchRows(1)">
            <option value="">Semua Lokasi</option>
            <option v-for="loc in stockLocations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
          </select>

          <label class="form-check m-0 ms-2">
            <input v-model="filters.below_min" type="checkbox" class="form-check-input" @change="fetchRows(1)" />
            <span class="form-check-label">Di bawah stok minimum</span>
          </label>

          <div class="d-flex gap-2 ms-auto">
            <input
              v-model.trim="filters.search"
              type="search"
              class="form-control form-control-sm"
              style="width: 220px"
              placeholder="Cari SKU / nama barang..."
              @keyup.enter="fetchRows(1)"
            />
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="fetchRows(1)">Filter</button>
          </div>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat saldo stok...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada saldo stok" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>SKU</th>
                <th>Nama Barang</th>
                <th>Lokasi</th>
                <th class="text-end">Saldo</th>
                <th class="text-end">Minimum</th>
                <th>Satuan</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td class="fw-semibold">{{ row.item?.sku }}</td>
                <td>{{ row.item?.name }}</td>
                <td>{{ row.location?.name }}</td>
                <td class="text-end fw-bold">{{ row.quantity }}</td>
                <td class="text-end">{{ row.min_quantity }}</td>
                <td>{{ row.item?.unit?.code }}</td>
                <td>
                  <span v-if="row.is_below_min" class="badge bg-red-lt">Di Bawah Min</span>
                  <span v-else class="badge bg-green-lt">Aman</span>
                </td>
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
import { useAuthStore } from '@/stores/auth';
import PageHeader from '@/components/PageHeader.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import EmptyState from '@/components/EmptyState.vue';

const auth = useAuthStore();
const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const stockLocations = ref([]);
const filters = reactive({ location_id: '', below_min: false, search: '' });

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/stock-balances', {
      params: {
        page,
        location_id: filters.location_id || undefined,
        below_min: filters.below_min ? 1 : undefined,
        search: filters.search || undefined,
      },
    });
    rows.value = data.data || [];
    meta.value = data.meta || null;
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  try {
    const { data } = await api.get('/api/v1/locations', { params: { per_page: 100 } });
    stockLocations.value = (data.data || []).filter((l) => l.is_stock_location);
  } catch {
    // ignore
  }
  await fetchRows(1);
});
</script>
