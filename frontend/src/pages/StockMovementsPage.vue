<template>
  <PageHeader pretitle="Stok Gudang" title="Mutasi & Transaksi Stok">
    <template v-if="auth.canWrite" #actions>
      <div class="btn-list">
        <button type="button" class="btn btn-success" @click="openTxModal('receipt')">+ Barang Masuk</button>
        <button type="button" class="btn btn-warning" @click="openTxModal('issue')">- Barang Keluar</button>
        <button type="button" class="btn btn-info" @click="openTxModal('transfer')">Transfer</button>
        <button type="button" class="btn btn-outline-secondary" @click="openTxModal('adjustment')">Penyesuaian</button>
      </div>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2">
          <select v-model="filters.movement_type" class="form-select form-select-sm" style="width: 180px" @change="fetchRows(1)">
            <option value="">Semua Tipe</option>
            <option value="RECEIVE">RECEIVE</option>
            <option value="ISSUE">ISSUE</option>
            <option value="TRANSFER">TRANSFER</option>
            <option value="ADJUST_IN">ADJUST_IN</option>
            <option value="ADJUST_OUT">ADJUST_OUT</option>
          </select>
          <select v-model="filters.item_id" class="form-select form-select-sm" style="width: 220px" @change="fetchRows(1)">
            <option value="">Semua Barang</option>
            <option v-for="it in quantityItems" :key="it.id" :value="it.id">{{ it.sku }} - {{ it.name }}</option>
          </select>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat mutasi stok...</div>
        <EmptyState v-else-if="rows.length === 0" title="Belum ada transaksi stok" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>No Transaksi</th>
                <th>Tipe</th>
                <th>Barang</th>
                <th>Asal</th>
                <th>Tujuan</th>
                <th class="text-end">Jumlah</th>
                <th>Waktu</th>
                <th class="w-1">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td class="fw-semibold">{{ row.movement_no }}</td>
                <td><StatusBadge :value="row.movement_type" /></td>
                <td>{{ row.item?.name }}</td>
                <td>{{ row.source_location?.name || '-' }}</td>
                <td>{{ row.destination_location?.name || '-' }}</td>
                <td class="text-end fw-bold">{{ row.quantity }}</td>
                <td class="small text-secondary">{{ formatDate(row.occurred_at) }}</td>
                <td>
                  <span v-if="row.is_reversed" class="badge bg-secondary-lt">Reversed</span>
                  <button
                    v-else-if="auth.canWrite && !row.reversal_of_movement_id"
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    @click="openReverseModal(row)"
                  >
                    Reverse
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

  <!-- Transaction Modal -->
  <AppModal :open="txModalOpen" :title="txTitle" :submitting="submitting" @close="txModalOpen = false">
    <form id="stockTxForm" @submit.prevent="submitTx">
      <div class="mb-3">
        <label class="form-label">Barang (QUANTITY) *</label>
        <select v-model="txForm.item_id" class="form-select" :class="{ 'is-invalid': errors.item_id }" required>
          <option :value="null">-- Pilih Barang --</option>
          <option v-for="it in quantityItems" :key="it.id" :value="it.id">{{ it.sku }} - {{ it.name }}</option>
        </select>
        <div v-if="errors.item_id" class="invalid-feedback">{{ errors.item_id[0] }}</div>
      </div>

      <div v-if="txType === 'receipt'" class="mb-3">
        <label class="form-label">Lokasi Tujuan *</label>
        <select v-model="txForm.to_location_id" class="form-select" :class="{ 'is-invalid': errors.to_location_id }" required>
          <option :value="null">-- Pilih Gudang --</option>
          <option v-for="loc in stockLocations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
        </select>
        <div v-if="errors.to_location_id" class="invalid-feedback">{{ errors.to_location_id[0] }}</div>
      </div>

      <div v-if="txType === 'issue'" class="mb-3">
        <label class="form-label">Lokasi Sumber *</label>
        <select v-model="txForm.from_location_id" class="form-select" :class="{ 'is-invalid': errors.from_location_id }" required>
          <option :value="null">-- Pilih Gudang --</option>
          <option v-for="loc in stockLocations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
        </select>
        <div v-if="errors.from_location_id" class="invalid-feedback">{{ errors.from_location_id[0] }}</div>
      </div>

      <div v-if="txType === 'issue'" class="mb-3">
        <label class="form-label">Pegawai Penerima *</label>
        <select v-model="txForm.employee_id" class="form-select" :class="{ 'is-invalid': errors.employee_id }" required>
          <option :value="null">-- Pilih Pegawai --</option>
          <option v-for="emp in employees" :key="emp.id" :value="emp.id">{{ emp.employee_code }} - {{ emp.name }}</option>
        </select>
        <div v-if="errors.employee_id" class="invalid-feedback">{{ errors.employee_id[0] }}</div>
      </div>

      <template v-if="txType === 'transfer'">
        <div class="mb-3">
          <label class="form-label">Dari Gudang *</label>
          <select v-model="txForm.from_location_id" class="form-select" :class="{ 'is-invalid': errors.from_location_id }" required>
            <option :value="null">-- Pilih Gudang Asal --</option>
            <option v-for="loc in stockLocations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
          </select>
          <div v-if="errors.from_location_id" class="invalid-feedback">{{ errors.from_location_id[0] }}</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Ke Gudang *</label>
          <select v-model="txForm.to_location_id" class="form-select" :class="{ 'is-invalid': errors.to_location_id }" required>
            <option :value="null">-- Pilih Gudang Tujuan --</option>
            <option v-for="loc in stockLocations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
          </select>
          <div v-if="errors.to_location_id" class="invalid-feedback">{{ errors.to_location_id[0] }}</div>
        </div>
      </template>

      <template v-if="txType === 'adjustment'">
        <div class="mb-3">
          <label class="form-label">Lokasi Gudang *</label>
          <select v-model="txForm.location_id" class="form-select" :class="{ 'is-invalid': errors.location_id }" required>
            <option :value="null">-- Pilih Gudang --</option>
            <option v-for="loc in stockLocations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
          </select>
          <div v-if="errors.location_id" class="invalid-feedback">{{ errors.location_id[0] }}</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Arah Penyesuaian *</label>
          <select v-model="txForm.direction" class="form-select">
            <option value="IN">IN (Tambah Stok)</option>
            <option value="OUT">OUT (Kurangi Stok)</option>
          </select>
        </div>
      </template>

      <div class="mb-3">
        <label class="form-label">Jumlah *</label>
        <input v-model.number="txForm.quantity" type="number" step="0.001" min="0.001" class="form-control" :class="{ 'is-invalid': errors.quantity }" required />
        <div v-if="errors.quantity" class="invalid-feedback">{{ errors.quantity[0] }}</div>
      </div>

      <div class="mb-3">
        <label class="form-label">No Referensi</label>
        <input v-model.trim="txForm.reference_no" type="text" class="form-control" />
      </div>

      <div class="mb-3">
        <label class="form-label">Catatan <span v-if="txType === 'adjustment'" class="text-danger">*</span></label>
        <textarea v-model="txForm.notes" class="form-control" :class="{ 'is-invalid': errors.notes }" rows="2" :required="txType === 'adjustment'"></textarea>
        <div v-if="errors.notes" class="invalid-feedback">{{ errors.notes[0] }}</div>
      </div>
    </form>

    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="txModalOpen = false">Batal</button>
      <button type="submit" form="stockTxForm" class="btn btn-primary" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
        Simpan Transaksi
      </button>
    </template>
  </AppModal>

  <!-- Reverse Modal -->
  <AppModal :open="reverseModalOpen" title="Batalkan Transaksi (Reversal)" :submitting="submitting" @close="reverseModalOpen = false">
    <form id="reverseForm" @submit.prevent="submitReverse">
      <p class="text-secondary">
        Transaksi <strong>{{ reversingRow?.movement_no }}</strong> ({{ reversingRow?.movement_type }}, jumlah {{ reversingRow?.quantity }}) akan dibuatkan jurnal pembalik.
      </p>
      <div class="mb-3">
        <label class="form-label">Alasan Pembatalan *</label>
        <textarea v-model.trim="reverseReason" class="form-control" :class="{ 'is-invalid': errors.reason }" rows="2" required></textarea>
        <div v-if="errors.reason" class="invalid-feedback">{{ errors.reason[0] }}</div>
      </div>
    </form>
    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="reverseModalOpen = false">Batal</button>
      <button type="submit" form="reverseForm" class="btn btn-danger" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
        Proses Reversal
      </button>
    </template>
  </AppModal>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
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
const quantityItems = ref([]);
const stockLocations = ref([]);
const employees = ref([]);
const filters = reactive({ movement_type: '', item_id: '' });

const txModalOpen = ref(false);
const txType = ref('receipt');
const submitting = ref(false);
const errors = ref({});
const txForm = reactive({
  item_id: null,
  from_location_id: null,
  to_location_id: null,
  location_id: null,
  employee_id: null,
  direction: 'IN',
  quantity: 1,
  reference_no: '',
  notes: '',
});

const reverseModalOpen = ref(false);
const reversingRow = ref(null);
const reverseReason = ref('');

const txTitle = computed(() => ({
  receipt: 'Catat Barang Masuk (Receipt)',
  issue: 'Catat Barang Keluar (Issue)',
  transfer: 'Transfer Stok Antar Gudang',
  adjustment: 'Penyesuaian Stok (Adjustment)',
}[txType.value]));

function formatDate(val) {
  return val ? new Date(val).toLocaleString('id-ID') : '-';
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/api/v1/stock-movements', {
      params: {
        page,
        movement_type: filters.movement_type || undefined,
        item_id: filters.item_id || undefined,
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

function openTxModal(type) {
  txType.value = type;
  errors.value = {};
  Object.assign(txForm, {
    item_id: null,
    from_location_id: null,
    to_location_id: null,
    location_id: null,
    employee_id: null,
    direction: 'IN',
    quantity: 1,
    reference_no: '',
    notes: '',
  });
  txModalOpen.value = true;
}

async function submitTx() {
  if (submitting.value) return;
  const itemName = quantityItems.value.find((i) => i.id === txForm.item_id)?.name || txForm.item_id;
  const ok = await confirmAction({
    title: txTitle.value,
    text: `Barang: ${itemName}, Jumlah: ${txForm.quantity}. Lanjutkan transaksi?`,
  });
  if (!ok) return;

  submitting.value = true;
  errors.value = {};

  const endpointMap = {
    receipt: '/api/v1/stock-receipts',
    issue: '/api/v1/stock-issues',
    transfer: '/api/v1/stock-transfers',
    adjustment: '/api/v1/stock-adjustments',
  };

  const payloadByType = {
    receipt: {
      item_id: txForm.item_id,
      to_location_id: txForm.to_location_id,
      quantity: txForm.quantity,
      reference_no: txForm.reference_no || null,
      notes: txForm.notes || null,
    },
    issue: {
      item_id: txForm.item_id,
      from_location_id: txForm.from_location_id,
      employee_id: txForm.employee_id,
      quantity: txForm.quantity,
      reference_no: txForm.reference_no || null,
      notes: txForm.notes || null,
    },
    transfer: {
      item_id: txForm.item_id,
      from_location_id: txForm.from_location_id,
      to_location_id: txForm.to_location_id,
      quantity: txForm.quantity,
      reference_no: txForm.reference_no || null,
      notes: txForm.notes || null,
    },
    adjustment: {
      item_id: txForm.item_id,
      location_id: txForm.location_id,
      direction: txForm.direction,
      quantity: txForm.quantity,
      reference_no: txForm.reference_no || null,
      notes: txForm.notes,
    },
  };

  try {
    await api.post(endpointMap[txType.value], payloadByType[txType.value]);
    await showSuccess('Transaksi stok berhasil dicatat.');
    txModalOpen.value = false;
    await fetchRows(1);
  } catch (err) {
    errors.value = extractFieldErrors(err);
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

function openReverseModal(row) {
  reversingRow.value = row;
  reverseReason.value = '';
  errors.value = {};
  reverseModalOpen.value = true;
}

async function submitReverse() {
  if (submitting.value || !reversingRow.value) return;
  const ok = await confirmAction({
    title: 'Konfirmasi Reversal',
    text: `Jurnal pembalik akan dibuat untuk ${reversingRow.value.movement_no}.`,
    confirmText: 'Ya, Reverse',
  });
  if (!ok) return;

  submitting.value = true;
  errors.value = {};
  try {
    await api.post(`/api/v1/stock-movements/${reversingRow.value.id}/reverse`, {
      reason: reverseReason.value,
    });
    await showSuccess('Reversal transaksi berhasil dicatat.');
    reverseModalOpen.value = false;
    await fetchRows(1);
  } catch (err) {
    errors.value = extractFieldErrors(err);
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

onMounted(async () => {
  try {
    const [itemsRes, locsRes, empsRes] = await Promise.all([
      api.get('/api/v1/items', { params: { per_page: 100 } }),
      api.get('/api/v1/locations', { params: { per_page: 100 } }),
      api.get('/api/v1/employees', { params: { per_page: 100 } }),
    ]);
    quantityItems.value = (itemsRes.data.data || []).filter((i) => i.tracking_mode === 'QUANTITY' && i.is_active);
    stockLocations.value = (locsRes.data.data || []).filter((l) => l.is_stock_location && l.is_active);
    employees.value = (empsRes.data.data || []).filter((e) => e.is_active);
  } catch {
    // ignore
  }
  await fetchRows(1);
});
</script>
