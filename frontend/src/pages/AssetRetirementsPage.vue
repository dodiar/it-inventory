<template>
  <PageHeader pretitle="Manajemen Aset" title="Penghentian Aset (Retirements)" />

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div v-if="loading" class="card-body text-center text-secondary">Memuat data retirement...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada aset yang di-retire" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Asset Tag</th>
                <th>Tipe</th>
                <th>Alasan</th>
                <th>No Referensi</th>
                <th>Disetujui Oleh</th>
                <th>Tanggal Efektif</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td><router-link :to="`/assets/${row.asset_id}`" class="fw-semibold">{{ row.asset?.asset_tag }}</router-link></td>
                <td><span class="badge bg-secondary-lt">{{ row.retirement_type }}</span></td>
                <td>{{ row.reason }}</td>
                <td>{{ row.reference_no || '-' }}</td>
                <td>{{ row.approved_by?.name || '-' }}</td>
                <td>{{ formatDate(row.effective_at) }}</td>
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
import { onMounted, ref } from 'vue';
import api from '@/services/api';
import { presentApiError } from '@/services/apiErrors';
import PageHeader from '@/components/PageHeader.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import EmptyState from '@/components/EmptyState.vue';

const rows = ref([]);
const meta = ref(null);
const loading = ref(true);

function formatDate(val) {
  return val ? new Date(val).toLocaleString('id-ID') : '-';
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/asset-retirements', { params: { page } });
    rows.value = data.data || [];
    meta.value = data.meta || null;
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

onMounted(() => fetchRows(1));
</script>
