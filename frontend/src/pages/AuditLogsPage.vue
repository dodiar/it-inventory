<template>
  <PageHeader pretitle="Administrasi" title="Audit Logs (Append-Only)" />

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2">
          <input v-model.trim="filters.entity_type" type="text" class="form-control form-control-sm" style="width: 170px" placeholder="Entitas (mis. items)" @keyup.enter="fetchRows(1)" />
          <input v-model.trim="filters.action" type="text" class="form-control form-control-sm" style="width: 170px" placeholder="Aksi (mis. CREATE)" @keyup.enter="fetchRows(1)" />
          <input v-model="filters.date_from" type="date" class="form-control form-control-sm" style="width: 150px" @change="fetchRows(1)" />
          <input v-model="filters.date_to" type="date" class="form-control form-control-sm" style="width: 150px" @change="fetchRows(1)" />
          <button type="button" class="btn btn-sm btn-outline-secondary" @click="fetchRows(1)">Filter</button>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat audit logs...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada log audit" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Aktor</th>
                <th>Aksi</th>
                <th>Entitas</th>
                <th>ID</th>
                <th class="w-1">Detail</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td class="small">{{ formatDate(row.created_at) }}</td>
                <td>{{ row.actor?.name || 'System' }}</td>
                <td><span class="badge bg-azure-lt">{{ row.action }}</span></td>
                <td>{{ row.entity_type }}</td>
                <td>{{ row.entity_id }}</td>
                <td>
                  <button type="button" class="btn btn-sm btn-outline-primary" @click="selectedLog = row">Lihat Perubahan</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="meta" @page="fetchRows" />
      </div>
    </div>
  </div>

  <AppModal :open="Boolean(selectedLog)" title="Detail Snapshot Audit Log" size="lg" @close="selectedLog = null">
    <div v-if="selectedLog" class="row">
      <div class="col-md-6 mb-3">
        <h6>Before Data</h6>
        <pre class="bg-dark text-white p-3 rounded small" style="max-height: 360px; overflow: auto"><code>{{ JSON.stringify(selectedLog.before_data, null, 2) }}</code></pre>
      </div>
      <div class="col-md-6 mb-3">
        <h6>After Data</h6>
        <pre class="bg-dark text-white p-3 rounded small" style="max-height: 360px; overflow: auto"><code>{{ JSON.stringify(selectedLog.after_data, null, 2) }}</code></pre>
      </div>
    </div>
  </AppModal>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '@/services/api';
import { presentApiError } from '@/services/apiErrors';
import PageHeader from '@/components/PageHeader.vue';
import AppModal from '@/components/AppModal.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import EmptyState from '@/components/EmptyState.vue';

const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const selectedLog = ref(null);
const filters = reactive({ entity_type: '', action: '', date_from: '', date_to: '' });

function formatDate(val) {
  return val ? new Date(val).toLocaleString('id-ID') : '-';
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/audit-logs', {
      params: {
        page,
        entity_type: filters.entity_type || undefined,
        action: filters.action || undefined,
        date_from: filters.date_from || undefined,
        date_to: filters.date_to || undefined,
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

onMounted(() => fetchRows(1));
</script>
