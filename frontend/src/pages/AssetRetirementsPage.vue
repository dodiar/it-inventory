<template>
  <PageHeader pretitle="Manajemen Aset" title="Penghentian Aset (Retirements)">
    <template v-if="auth.isAdmin" #actions>
      <button type="button" class="btn btn-danger" @click="openCreateModal">+ Catat Retirement</button>
    </template>
  </PageHeader>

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

  <AppModal :open="createOpen" title="Catat Retirement Aset" :submitting="submitting" @close="createOpen = false">
    <form id="retireForm" @submit.prevent="submitRetire">
      <div class="alert alert-danger">
        Keputusan retirement bersifat final. Aset yang sudah RETIRED tidak dapat diaktifkan atau di-assign kembali.
      </div>
      <div class="mb-3">
        <label class="form-label">Unit Aset (AVAILABLE) *</label>
        <select v-model="retireForm.asset_id" class="form-select" required>
          <option :value="null">-- Pilih Aset --</option>
          <option v-for="a in availableAssets" :key="a.id" :value="a.id">{{ a.asset_tag }} - {{ a.item?.name }}</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Tipe Retirement *</label>
        <select v-model="retireForm.retirement_type" class="form-select" required>
          <option value="DISPOSED">DISPOSED</option>
          <option value="SCRAPPED">SCRAPPED</option>
          <option value="DONATED">DONATED</option>
          <option value="LOST">LOST</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Alasan *</label>
        <textarea v-model="retireForm.reason" class="form-control" rows="2" required></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">No Dokumen Persetujuan</label>
        <input v-model.trim="retireForm.reference_no" type="text" class="form-control" />
      </div>
    </form>
    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="createOpen = false">Batal</button>
      <button type="submit" form="retireForm" class="btn btn-danger" :disabled="submitting">Simpan Retirement</button>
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

const createOpen = ref(false);
const availableAssets = ref([]);
const submitting = ref(false);
const retireForm = reactive({ asset_id: null, retirement_type: 'SCRAPPED', reason: '', reference_no: '' });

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

async function openCreateModal() {
  try {
    const { data } = await api.get('/api/v1/assets', { params: { status: 'AVAILABLE', per_page: 100 } });
    availableAssets.value = data.data || [];
  } catch {
    // ignore
  }
  Object.assign(retireForm, { asset_id: null, retirement_type: 'SCRAPPED', reason: '', reference_no: '' });
  createOpen.value = true;
}

async function submitRetire() {
  if (submitting.value) return;
  const assetObj = availableAssets.value.find((a) => a.id === retireForm.asset_id);
  const ok = await confirmAction({
    title: 'Konfirmasi Retirement Permanen',
    text: `Aset ${assetObj?.asset_tag || ''} akan berstatus RETIRED secara permanen. Lanjutkan?`,
    confirmText: 'Ya, Retire Permanen',
  });
  if (!ok) return;

  submitting.value = true;
  try {
    await api.post('/api/v1/asset-retirements', {
      asset_id: retireForm.asset_id,
      approved_by_user_id: auth.user.id,
      retirement_type: retireForm.retirement_type,
      reason: retireForm.reason,
      reference_no: retireForm.reference_no || null,
    });
    await showSuccess('Retirement aset berhasil dicatat.');
    createOpen.value = false;
    await fetchRows(1);
  } catch (err) {
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

onMounted(() => fetchRows(1));
</script>
