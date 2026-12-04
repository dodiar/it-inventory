<template>
  <PageHeader pretitle="Manajemen Aset" title="Unit Aset Fisik (SERIALIZED)">
    <template v-if="auth.canWrite && !showTrash" #actions>
      <button type="button" class="btn btn-primary" @click="openCreate">+ Registrasi Aset</button>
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

          <template v-if="!showTrash">
            <select v-model="filters.status" class="form-select form-select-sm" style="width: 160px" @change="fetchRows(1)">
              <option value="">Semua Status</option>
              <option value="AVAILABLE">AVAILABLE</option>
              <option value="IN_USE">IN_USE</option>
              <option value="MAINTENANCE">MAINTENANCE</option>
              <option value="RETIRED">RETIRED</option>
              <option value="LOST">LOST</option>
            </select>
            <select v-model="filters.asset_condition" class="form-select form-select-sm" style="width: 150px" @change="fetchRows(1)">
              <option value="">Semua Kondisi</option>
              <option value="GOOD">GOOD</option>
              <option value="FAIR">FAIR</option>
              <option value="DAMAGED">DAMAGED</option>
            </select>
          </template>

          <div class="d-flex gap-2 ms-auto">
            <input
              v-model.trim="filters.search"
              type="search"
              class="form-control form-control-sm"
              style="width: 220px"
              placeholder="Cari asset tag / serial..."
              @keyup.enter="fetchRows(1)"
            />
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="fetchRows(1)">Cari</button>
          </div>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat aset...</div>
        <EmptyState v-else-if="rows.length === 0" :title="showTrash ? 'Trash kosong' : 'Belum ada unit aset'" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Asset Tag</th>
                <th>Serial Number</th>
                <th>Barang</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Kondisi</th>
                <th class="w-1">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td>
                  <router-link v-if="!showTrash" :to="`/assets/${row.id}`" class="fw-semibold">{{ row.asset_tag }}</router-link>
                  <span v-else class="fw-semibold">{{ row.asset_tag }}</span>
                </td>
                <td>{{ row.serial_number || '-' }}</td>
                <td>{{ row.item?.name || '-' }}</td>
                <td>{{ row.current_location?.name || '-' }}</td>
                <td><StatusBadge :value="row.status" /></td>
                <td><StatusBadge :value="row.asset_condition" /></td>
                <td>
                  <div class="btn-list">
                    <template v-if="!showTrash">
                      <router-link :to="`/assets/${row.id}`" class="btn btn-sm btn-outline-secondary">Detail</router-link>
                      <button
                        v-if="auth.canWrite && row.status !== 'RETIRED'"
                        type="button"
                        class="btn btn-sm btn-outline-primary"
                        @click="openEdit(row)"
                      >
                        Edit
                      </button>
                      <button v-if="auth.isAdmin" type="button" class="btn btn-sm btn-outline-danger" @click="handleDelete(row)">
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

  <AppModal :open="modalOpen" :title="editingId ? 'Edit Metadata Aset' : 'Registrasi Aset Baru'" :submitting="submitting" @close="modalOpen = false">
    <form id="assetForm" @submit.prevent="handleSubmit">
      <template v-if="!editingId">
        <div class="mb-3">
          <label class="form-label">Item (SERIALIZED) *</label>
          <select v-model="form.item_id" class="form-select" :class="{ 'is-invalid': errors.item_id }" required>
            <option :value="null">-- Pilih Item --</option>
            <option v-for="it in serializedItems" :key="it.id" :value="it.id">{{ it.sku }} - {{ it.name }}</option>
          </select>
          <div v-if="errors.item_id" class="invalid-feedback">{{ errors.item_id[0] }}</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Lokasi Awal</label>
          <select v-model="form.current_location_id" class="form-select" :class="{ 'is-invalid': errors.current_location_id }">
            <option :value="null">-- Pilih Lokasi --</option>
            <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
          </select>
          <div v-if="errors.current_location_id" class="invalid-feedback">{{ errors.current_location_id[0] }}</div>
        </div>
      </template>

      <div class="mb-3">
        <label class="form-label">Asset Tag *</label>
        <input v-model.trim="form.asset_tag" type="text" class="form-control" :class="{ 'is-invalid': errors.asset_tag }" required />
        <div v-if="errors.asset_tag" class="invalid-feedback">{{ errors.asset_tag[0] }}</div>
      </div>

      <div class="mb-3">
        <label class="form-label">Serial Number</label>
        <input v-model.trim="form.serial_number" type="text" class="form-control" :class="{ 'is-invalid': errors.serial_number }" />
        <div v-if="errors.serial_number" class="invalid-feedback">{{ errors.serial_number[0] }}</div>
      </div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Kondisi</label>
          <select v-model="form.asset_condition" class="form-select">
            <option value="GOOD">GOOD</option>
            <option value="FAIR">FAIR</option>
            <option value="DAMAGED">DAMAGED</option>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Harga Perolehan</label>
          <input v-model="form.acquisition_cost" type="number" step="0.01" min="0" class="form-control" />
        </div>
      </div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Tanggal Perolehan</label>
          <input v-model="form.acquisition_date" type="date" class="form-control" />
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Batas Garansi</label>
          <input v-model="form.warranty_until" type="date" class="form-control" />
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Catatan</label>
        <textarea v-model="form.notes" class="form-control" rows="2"></textarea>
      </div>
    </form>

    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="modalOpen = false">Batal</button>
      <button type="submit" form="assetForm" class="btn btn-primary" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
        Simpan
      </button>
    </template>
  </AppModal>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '@/services/api';
import { extractFieldErrors, presentApiError } from '@/services/apiErrors';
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
const serializedItems = ref([]);
const locations = ref([]);
const filters = reactive({ status: '', asset_condition: '', search: '' });

const modalOpen = ref(false);
const editingId = ref(null);
const submitting = ref(false);
const errors = ref({});
const form = reactive({
  item_id: null,
  current_location_id: null,
  asset_tag: '',
  serial_number: '',
  asset_condition: 'GOOD',
  acquisition_date: '',
  acquisition_cost: '',
  warranty_until: '',
  notes: '',
});

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const url = showTrash.value ? '/api/v1/assets/trash' : '/api/v1/assets';
    const { data } = await api.get(url, {
      params: {
        page,
        status: filters.status || undefined,
        asset_condition: filters.asset_condition || undefined,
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

function switchTab(val) {
  showTrash.value = val;
  fetchRows(1);
}

function openCreate() {
  editingId.value = null;
  errors.value = {};
  Object.assign(form, {
    item_id: null,
    current_location_id: null,
    asset_tag: '',
    serial_number: '',
    asset_condition: 'GOOD',
    acquisition_date: '',
    acquisition_cost: '',
    warranty_until: '',
    notes: '',
  });
  modalOpen.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  errors.value = {};
  Object.assign(form, {
    asset_tag: row.asset_tag || '',
    serial_number: row.serial_number || '',
    asset_condition: row.asset_condition || 'GOOD',
    acquisition_date: row.acquisition_date || '',
    acquisition_cost: row.acquisition_cost || '',
    warranty_until: row.warranty_until || '',
    notes: row.notes || '',
  });
  modalOpen.value = true;
}

async function handleSubmit() {
  if (submitting.value) return;
  submitting.value = true;
  errors.value = {};

  const payload = {
    asset_tag: form.asset_tag,
    serial_number: form.serial_number || null,
    asset_condition: form.asset_condition,
    acquisition_date: form.acquisition_date || null,
    acquisition_cost: form.acquisition_cost !== '' ? form.acquisition_cost : null,
    warranty_until: form.warranty_until || null,
    notes: form.notes || null,
  };

  if (!editingId.value) {
    payload.item_id = form.item_id;
    payload.current_location_id = form.current_location_id;
  }

  try {
    if (editingId.value) {
      await api.patch(`/api/v1/assets/${editingId.value}`, payload);
      await showSuccess('Metadata aset berhasil diperbarui.');
    } else {
      await api.post('/api/v1/assets', payload);
      await showSuccess('Aset baru berhasil diregistrasi.');
    }
    modalOpen.value = false;
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    errors.value = extractFieldErrors(err);
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

async function handleDelete(row) {
  const ok = await confirmAction({
    title: 'Pindahkan Aset ke Trash?',
    text: `Hanya aset tanpa riwayat operasional yang dapat dihapus. Tag: ${row.asset_tag}`,
    confirmText: 'Ya, pindahkan',
  });
  if (!ok) return;

  try {
    await api.delete(`/api/v1/assets/${row.id}`);
    await showSuccess('Aset dipindahkan ke Trash.');
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  }
}

async function handleRestore(row) {
  const ok = await confirmAction({
    title: 'Pulihkan Aset?',
    text: `Aset ${row.asset_tag} akan diaktifkan kembali.`,
    confirmText: 'Ya, pulihkan',
    icon: 'question',
  });
  if (!ok) return;

  try {
    await api.post(`/api/v1/assets/${row.id}/restore`);
    await showSuccess('Aset berhasil dipulihkan.');
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  }
}

onMounted(async () => {
  try {
    const [itemsRes, locsRes] = await Promise.all([
      api.get('/api/v1/items', { params: { per_page: 100 } }),
      api.get('/api/v1/locations', { params: { per_page: 100 } }),
    ]);
    serializedItems.value = (itemsRes.data.data || []).filter((i) => i.tracking_mode === 'SERIALIZED' && i.is_active);
    locations.value = (locsRes.data.data || []).filter((l) => l.is_active);
  } catch {
    // ignore
  }
  await fetchRows(1);
});
</script>
