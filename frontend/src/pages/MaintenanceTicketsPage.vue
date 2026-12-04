<template>
  <PageHeader pretitle="Manajemen Aset" title="Tiket Maintenance">
    <template v-if="auth.canWrite && !showTrash" #actions>
      <button type="button" class="btn btn-primary" @click="openCreateModal">+ Buka Tiket</button>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
          <div v-if="auth.isAdmin" class="btn-group">
            <button type="button" class="btn btn-sm" :class="!showTrash ? 'btn-primary' : 'btn-outline-secondary'" @click="switchTab(false)">
              Data Aktif
            </button>
            <button type="button" class="btn btn-sm" :class="showTrash ? 'btn-primary' : 'btn-outline-secondary'" @click="switchTab(true)">
              Trash
            </button>
          </div>

          <select v-if="!showTrash" v-model="statusFilter" class="form-select form-select-sm" style="width: 170px" @change="fetchRows(1)">
            <option value="">Semua Status</option>
            <option value="OPEN">OPEN</option>
            <option value="IN_PROGRESS">IN_PROGRESS</option>
            <option value="RESOLVED">RESOLVED</option>
            <option value="CANCELLED">CANCELLED</option>
          </select>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat tiket...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada tiket maintenance" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>No Tiket</th>
                <th>Asset Tag</th>
                <th>Status</th>
                <th>Keluhan</th>
                <th>Biaya</th>
                <th class="w-1">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td class="fw-semibold">{{ row.ticket_no }}</td>
                <td>{{ row.asset?.asset_tag }}</td>
                <td><StatusBadge :value="row.status" /></td>
                <td class="text-truncate" style="max-width: 240px">{{ row.issue_description }}</td>
                <td>{{ row.cost }}</td>
                <td>
                  <div class="btn-list">
                    <template v-if="!showTrash">
                      <button
                        v-if="auth.canWrite && ['OPEN', 'IN_PROGRESS'].includes(row.status)"
                        type="button"
                        class="btn btn-sm btn-outline-primary"
                        @click="openUpdate(row)"
                      >
                        Proses
                      </button>
                      <button
                        v-if="auth.isAdmin && row.status === 'OPEN'"
                        type="button"
                        class="btn btn-sm btn-outline-danger"
                        @click="handleTrash(row)"
                      >
                        Hapus
                      </button>
                    </template>
                    <button v-else-if="auth.isAdmin" type="button" class="btn btn-sm btn-outline-success" @click="handleRestore(row)">
                      Pulihkan
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="meta" @page="fetchRows" />
      </div>
    </div>
  </div>

  <AppModal :open="modalOpen" title="Update Status Maintenance" :submitting="submitting" @close="modalOpen = false">
    <form id="ticketForm" @submit.prevent="submitUpdate">
      <div class="mb-3">
        <label class="form-label">Status Baru *</label>
        <select v-model="form.status" class="form-select" required>
          <option v-if="selectedRow?.status === 'OPEN'" value="IN_PROGRESS">IN_PROGRESS</option>
          <option value="RESOLVED">RESOLVED</option>
          <option value="CANCELLED">CANCELLED</option>
        </select>
      </div>
      <div v-if="form.status === 'RESOLVED'" class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Biaya Perbaikan</label>
          <input v-model.number="form.cost" type="number" min="0" step="0.01" class="form-control" />
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Kondisi Aset Akhir</label>
          <select v-model="form.asset_condition" class="form-select">
            <option value="GOOD">GOOD</option>
            <option value="FAIR">FAIR</option>
            <option value="DAMAGED">DAMAGED</option>
          </select>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Catatan Teknisi</label>
        <textarea v-model="form.resolution_note" class="form-control" rows="2"></textarea>
      </div>
    </form>
    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="modalOpen = false">Batal</button>
      <button type="submit" form="ticketForm" class="btn btn-primary" :disabled="submitting">Simpan</button>
    </template>
  </AppModal>

  <AppModal :open="createOpen" title="Buka Tiket Maintenance" :submitting="submitting" @close="createOpen = false">
    <form id="createTicketForm" @submit.prevent="submitCreate">
      <div class="mb-3">
        <label class="form-label">Unit Aset (AVAILABLE) *</label>
        <select v-model="createForm.asset_id" class="form-select" required>
          <option :value="null">-- Pilih Aset --</option>
          <option v-for="a in availableAssets" :key="a.id" :value="a.id">{{ a.asset_tag }} - {{ a.item?.name }}</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Deskripsi Kerusakan / Keluhan *</label>
        <textarea v-model="createForm.issue_description" class="form-control" rows="3" required></textarea>
      </div>
    </form>
    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="createOpen = false">Batal</button>
      <button type="submit" form="createTicketForm" class="btn btn-warning" :disabled="submitting">Buka Tiket</button>
    </template>
  </AppModal>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '@/services/api';
import { presentApiError } from '@/services/apiErrors';
import { confirmAction, showSuccess } from '@/lib/alerts';
import { useAuthStore } from '@/stores/auth';
import PageHeader from '@/components/PageHeader.vue';
import AppModal from '@/components/AppModal.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';

const auth = useAuthStore();
const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const showTrash = ref(false);
const statusFilter = ref('');

const modalOpen = ref(false);
const selectedRow = ref(null);
const submitting = ref(false);
const form = reactive({ status: 'RESOLVED', cost: 0, asset_condition: 'GOOD', resolution_note: '' });

const createOpen = ref(false);
const availableAssets = ref([]);
const createForm = reactive({ asset_id: null, issue_description: '' });

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const url = showTrash.value ? '/api/v1/maintenance-tickets/trash' : '/api/v1/maintenance-tickets';
    const { data } = await api.get(url, {
      params: { page, status: statusFilter.value || undefined },
    });
    rows.value = data.data || [];
    meta.value = data.meta || null;
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

function switchTab(val) {
  showTrash.value = val;
  fetchRows(1);
}

function openUpdate(row) {
  selectedRow.value = row;
  Object.assign(form, {
    status: row.status === 'OPEN' ? 'IN_PROGRESS' : 'RESOLVED',
    cost: 0,
    asset_condition: 'GOOD',
    resolution_note: '',
  });
  modalOpen.value = true;
}

async function openCreateModal() {
  try {
    const { data } = await api.get('/api/v1/assets', { params: { status: 'AVAILABLE', per_page: 100 } });
    availableAssets.value = data.data || [];
  } catch {
    // ignore
  }
  Object.assign(createForm, { asset_id: null, issue_description: '' });
  createOpen.value = true;
}

async function submitCreate() {
  if (submitting.value) return;
  const assetObj = availableAssets.value.find((a) => a.id === createForm.asset_id);
  const ok = await confirmAction({
    title: 'Buka Tiket Maintenance?',
    text: `Status aset ${assetObj?.asset_tag || ''} akan berubah menjadi MAINTENANCE.`,
  });
  if (!ok) return;

  submitting.value = true;
  try {
    await api.post('/api/v1/maintenance-tickets', {
      asset_id: createForm.asset_id,
      issue_description: createForm.issue_description,
    });
    await showSuccess('Tiket maintenance berhasil dibuka.');
    createOpen.value = false;
    await fetchRows(1);
  } catch (err) {
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

async function submitUpdate() {
  if (submitting.value || !selectedRow.value) return;
  submitting.value = true;
  try {
    await api.patch(`/api/v1/maintenance-tickets/${selectedRow.value.id}`, { ...form });
    await showSuccess('Tiket maintenance diperbarui.');
    modalOpen.value = false;
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

async function handleTrash(row) {
  const ok = await confirmAction({
    title: 'Hapus Tiket ke Trash?',
    text: `Tiket ${row.ticket_no} akan dipindahkan ke Trash.`,
  });
  if (!ok) return;
  try {
    await api.delete(`/api/v1/maintenance-tickets/${row.id}`);
    await showSuccess('Tiket dipindahkan ke Trash.');
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  }
}

async function handleRestore(row) {
  const ok = await confirmAction({
    title: 'Pulihkan Tiket?',
    text: `Tiket ${row.ticket_no} akan dipulihkan.`,
    icon: 'question',
  });
  if (!ok) return;
  try {
    await api.post(`/api/v1/maintenance-tickets/${row.id}/restore`);
    await showSuccess('Tiket dipulihkan.');
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  }
}

onMounted(() => fetchRows(1));
</script>
