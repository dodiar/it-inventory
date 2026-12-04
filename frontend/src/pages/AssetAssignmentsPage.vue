<template>
  <PageHeader pretitle="Manajemen Aset" title="Penugasan Aset (Assignments)">
    <template v-if="auth.canWrite" #actions>
      <button type="button" class="btn btn-primary" @click="openAssignModal">+ Assign Aset</button>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div class="card-header d-flex gap-2">
          <select v-model="activeFilter" class="form-select form-select-sm" style="width: 200px" @change="fetchRows(1)">
            <option value="">Semua Penugasan</option>
            <option value="1">Aktif Dipinjam</option>
            <option value="0">Sudah Dikembalikan</option>
          </select>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat penugasan...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada data penugasan" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Asset Tag</th>
                <th>Barang</th>
                <th>Pegawai</th>
                <th>Tanggal Pinjam</th>
                <th>Status</th>
                <th class="w-1">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td>
                  <router-link :to="`/assets/${row.asset_id}`" class="fw-semibold">{{ row.asset?.asset_tag }}</router-link>
                </td>
                <td>{{ row.asset?.item?.name }}</td>
                <td>{{ row.employee?.name }}</td>
                <td>{{ formatDate(row.issued_at) }}</td>
                <td>
                  <span class="badge" :class="row.returned_at ? 'bg-secondary-lt' : 'bg-blue-lt'">
                    {{ row.returned_at ? 'Dikembalikan' : 'Aktif' }}
                  </span>
                </td>
                <td>
                  <button
                    v-if="auth.canWrite && !row.returned_at"
                    type="button"
                    class="btn btn-sm btn-outline-success"
                    @click="openReturn(row)"
                  >
                    Return
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="meta" @page="fetchRows" />
      </div>
    </div>
  </div>

  <AppModal :open="returnOpen" title="Pengembalian Aset" :submitting="submitting" @close="returnOpen = false">
    <form id="returnForm" @submit.prevent="submitReturn">
      <div class="mb-3">
        <label class="form-label">Lokasi Pengembalian *</label>
        <select v-model="returnForm.to_location_id" class="form-select" required>
          <option :value="null">-- Pilih Lokasi --</option>
          <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Kondisi Aset Saat Kembali *</label>
        <select v-model="returnForm.return_condition" class="form-select" required>
          <option value="GOOD">GOOD</option>
          <option value="FAIR">FAIR</option>
          <option value="DAMAGED">DAMAGED</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Catatan</label>
        <textarea v-model="returnForm.notes" class="form-control" rows="2"></textarea>
      </div>
    </form>
    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="returnOpen = false">Batal</button>
      <button type="submit" form="returnForm" class="btn btn-success" :disabled="submitting">Proses Return</button>
    </template>
  </AppModal>

  <AppModal :open="assignOpen" title="Assign Aset ke Pegawai" :submitting="submitting" @close="assignOpen = false">
    <form id="assignForm" @submit.prevent="submitAssign">
      <div class="mb-3">
        <label class="form-label">Unit Aset (AVAILABLE) *</label>
        <select v-model="assignForm.asset_id" class="form-select" required>
          <option :value="null">-- Pilih Aset --</option>
          <option v-for="a in availableAssets" :key="a.id" :value="a.id">{{ a.asset_tag }} - {{ a.item?.name }}</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Pegawai Penerima *</label>
        <select v-model="assignForm.employee_id" class="form-select" required>
          <option :value="null">-- Pilih Pegawai --</option>
          <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.employee_code }} - {{ e.name }}</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Kondisi Penyerahan</label>
        <select v-model="assignForm.issue_condition" class="form-select">
          <option value="GOOD">GOOD</option>
          <option value="FAIR">FAIR</option>
          <option value="DAMAGED">DAMAGED</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">No Berita Acara</label>
        <input v-model.trim="assignForm.handover_ref" type="text" class="form-control" />
      </div>
      <div class="mb-3">
        <label class="form-label">Catatan</label>
        <textarea v-model="assignForm.notes" class="form-control" rows="2"></textarea>
      </div>
    </form>
    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="assignOpen = false">Batal</button>
      <button type="submit" form="assignForm" class="btn btn-primary" :disabled="submitting">Simpan Assignment</button>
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
import EmptyState from '@/components/EmptyState.vue';

const auth = useAuthStore();
const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const activeFilter = ref('');
const locations = ref([]);
const availableAssets = ref([]);
const employees = ref([]);

const returnOpen = ref(false);
const selectedRow = ref(null);
const submitting = ref(false);
const returnForm = reactive({ to_location_id: null, return_condition: 'GOOD', notes: '' });

const assignOpen = ref(false);
const assignForm = reactive({ asset_id: null, employee_id: null, issue_condition: 'GOOD', handover_ref: '', notes: '' });

function formatDate(val) {
  return val ? new Date(val).toLocaleString('id-ID') : '-';
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/asset-assignments', {
      params: {
        page,
        active_only: activeFilter.value !== '' ? activeFilter.value : undefined,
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

function openReturn(row) {
  selectedRow.value = row;
  Object.assign(returnForm, { to_location_id: null, return_condition: 'GOOD', notes: '' });
  returnOpen.value = true;
}

async function loadAvailableAssets() {
  try {
    const { data } = await api.get('/api/v1/assets', { params: { status: 'AVAILABLE', per_page: 100 } });
    availableAssets.value = data.data || [];
  } catch {
    // ignore
  }
}

async function openAssignModal() {
  await loadAvailableAssets();
  Object.assign(assignForm, { asset_id: null, employee_id: null, issue_condition: 'GOOD', handover_ref: '', notes: '' });
  assignOpen.value = true;
}

async function submitAssign() {
  if (submitting.value) return;
  const assetObj = availableAssets.value.find((a) => a.id === assignForm.asset_id);
  const empObj = employees.value.find((e) => e.id === assignForm.employee_id);
  const ok = await confirmAction({
    title: 'Konfirmasi Penyerahan Aset',
    text: `Serahkan ${assetObj?.asset_tag || 'aset'} kepada ${empObj?.name || 'pegawai'}?`,
  });
  if (!ok) return;

  submitting.value = true;
  try {
    await api.post('/api/v1/asset-assignments', {
      asset_id: assignForm.asset_id,
      employee_id: assignForm.employee_id,
      issue_condition: assignForm.issue_condition,
      handover_ref: assignForm.handover_ref || null,
      notes: assignForm.notes || null,
    });
    await showSuccess('Penugasan aset berhasil dicatat.');
    assignOpen.value = false;
    await fetchRows(1);
  } catch (err) {
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

async function submitReturn() {
  if (submitting.value || !selectedRow.value) return;
  const ok = await confirmAction({
    title: 'Konfirmasi Pengembalian',
    text: `Aset ${selectedRow.value.asset?.asset_tag} dikembalikan dari ${selectedRow.value.employee?.name}?`,
  });
  if (!ok) return;

  submitting.value = true;
  try {
    await api.post(`/api/v1/asset-assignments/${selectedRow.value.id}/return`, { ...returnForm });
    await showSuccess('Pengembalian aset berhasil dicatat.');
    returnOpen.value = false;
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

onMounted(async () => {
  try {
    const [locRes, empRes] = await Promise.all([
      api.get('/api/v1/locations', { params: { per_page: 100 } }),
      api.get('/api/v1/employees', { params: { per_page: 100 } }),
    ]);
    locations.value = (locRes.data.data || []).filter((l) => l.is_active);
    employees.value = (empRes.data.data || []).filter((e) => e.is_active);
  } catch {
    // ignore
  }
  await fetchRows(1);
});
</script>
