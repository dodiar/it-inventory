<template>
  <PageHeader pretitle="Detail Unit Aset" :title="asset?.asset_tag || 'Memuat...'">
    <template v-if="asset" #actions>
      <div class="btn-list">
        <button v-if="auth.canWrite && asset.status === 'AVAILABLE'" type="button" class="btn btn-primary" @click="openAction('assign')">
          Assign ke Pegawai
        </button>
        <button v-if="auth.canWrite && asset.status === 'IN_USE'" type="button" class="btn btn-success" @click="openAction('return')">
          Kembalikan (Return)
        </button>
        <button
          v-if="auth.canWrite && ['AVAILABLE', 'IN_USE'].includes(asset.status)"
          type="button"
          class="btn btn-info"
          @click="openAction('transfer')"
        >
          Mutasi Lokasi
        </button>
        <button v-if="auth.canWrite && asset.status === 'AVAILABLE'" type="button" class="btn btn-warning" @click="openAction('maintenance')">
          Buka Tiket Maintenance
        </button>
        <button v-if="auth.isAdmin && asset.status === 'AVAILABLE'" type="button" class="btn btn-danger" @click="openAction('retire')">
          Retire Aset
        </button>
      </div>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div v-if="loading" class="card card-body text-center text-secondary">Memuat detail aset...</div>
      <template v-else-if="asset">
        <div class="card mb-4">
          <div class="card-body">
            <div class="datagrid">
              <div class="datagrid-item">
                <div class="datagrid-title">Asset Tag</div>
                <div class="datagrid-content fw-bold">{{ asset.asset_tag }}</div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">Serial Number</div>
                <div class="datagrid-content">{{ asset.serial_number || '-' }}</div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">Barang</div>
                <div class="datagrid-content">{{ asset.item?.name }} ({{ asset.item?.sku }})</div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">Status</div>
                <div class="datagrid-content"><StatusBadge :value="asset.status" /></div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">Kondisi</div>
                <div class="datagrid-content"><StatusBadge :value="asset.asset_condition" /></div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">Lokasi Terkini</div>
                <div class="datagrid-content">{{ asset.current_location?.name || '-' }}</div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">Pemegang Aktif</div>
                <div class="datagrid-content">{{ activeAssignment?.employee?.name || '-' }}</div>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
              <li class="nav-item">
                <button type="button" class="nav-link" :class="{ active: activeTab === 'movements' }" @click="activeTab = 'movements'">
                  Pergerakan Fisik ({{ movements.length }})
                </button>
              </li>
              <li class="nav-item">
                <button type="button" class="nav-link" :class="{ active: activeTab === 'assignments' }" @click="activeTab = 'assignments'">
                  Penugasan ({{ assignments.length }})
                </button>
              </li>
              <li class="nav-item">
                <button type="button" class="nav-link" :class="{ active: activeTab === 'maintenance' }" @click="activeTab = 'maintenance'">
                  Maintenance ({{ maintenanceTickets.length }})
                </button>
              </li>
              <li class="nav-item">
                <button type="button" class="nav-link" :class="{ active: activeTab === 'retirement' }" @click="activeTab = 'retirement'">
                  Retirement
                </button>
              </li>
            </ul>
          </div>

          <div class="table-responsive" v-if="activeTab === 'movements'">
            <EmptyState v-if="movements.length === 0" title="Belum ada pergerakan" />
            <table v-else class="table table-vcenter card-table">
              <thead>
                <tr><th>Tipe</th><th>Asal</th><th>Tujuan</th><th>Ref</th><th>Waktu</th></tr>
              </thead>
              <tbody>
                <tr v-for="m in movements" :key="m.id">
                  <td><StatusBadge :value="m.movement_type" /></td>
                  <td>{{ m.from_location?.name || '-' }}</td>
                  <td>{{ m.to_location?.name || '-' }}</td>
                  <td>{{ m.reference_no || '-' }}</td>
                  <td>{{ formatDate(m.moved_at) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="table-responsive" v-if="activeTab === 'assignments'">
            <EmptyState v-if="assignments.length === 0" title="Belum ada riwayat penugasan" />
            <table v-else class="table table-vcenter card-table">
              <thead>
                <tr><th>Pegawai</th><th>Diserahkan</th><th>Dikembalikan</th><th>Kondisi Keluar / Masuk</th></tr>
              </thead>
              <tbody>
                <tr v-for="a in assignments" :key="a.id">
                  <td class="fw-semibold">{{ a.employee?.name }}</td>
                  <td>{{ formatDate(a.issued_at) }}</td>
                  <td>{{ a.returned_at ? formatDate(a.returned_at) : 'Aktif' }}</td>
                  <td>{{ a.issue_condition }} / {{ a.return_condition || '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="table-responsive" v-if="activeTab === 'maintenance'">
            <EmptyState v-if="maintenanceTickets.length === 0" title="Belum ada tiket maintenance" />
            <table v-else class="table table-vcenter card-table">
              <thead>
                <tr><th>No Tiket</th><th>Status</th><th>Keluhan</th><th>Biaya</th><th>Dilaporkan</th></tr>
              </thead>
              <tbody>
                <tr v-for="t in maintenanceTickets" :key="t.id">
                  <td class="fw-semibold">{{ t.ticket_no }}</td>
                  <td><StatusBadge :value="t.status" /></td>
                  <td>{{ t.issue_description }}</td>
                  <td>{{ t.cost }}</td>
                  <td>{{ formatDate(t.reported_at) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="card-body" v-if="activeTab === 'retirement'">
            <EmptyState v-if="!retirement" title="Aset belum di-retire" />
            <div v-else class="datagrid">
              <div class="datagrid-item"><div class="datagrid-title">Tipe</div><div class="datagrid-content">{{ retirement.retirement_type }}</div></div>
              <div class="datagrid-item"><div class="datagrid-title">Alasan</div><div class="datagrid-content">{{ retirement.reason }}</div></div>
              <div class="datagrid-item"><div class="datagrid-title">No Ref</div><div class="datagrid-content">{{ retirement.reference_no || '-' }}</div></div>
              <div class="datagrid-item"><div class="datagrid-title">Tanggal Efektif</div><div class="datagrid-content">{{ formatDate(retirement.effective_at) }}</div></div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </div>

  <!-- Action Modal -->
  <AppModal :open="actionOpen" :title="actionTitle" :submitting="submitting" @close="actionOpen = false">
    <form id="assetActionForm" @submit.prevent="submitAction">
      <template v-if="actionType === 'assign'">
        <div class="mb-3">
          <label class="form-label">Pegawai Penerima *</label>
          <select v-model="actionForm.employee_id" class="form-select" required>
            <option :value="null">-- Pilih Pegawai --</option>
            <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.employee_code }} - {{ e.name }}</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Kondisi Penyerahan</label>
          <select v-model="actionForm.issue_condition" class="form-select">
            <option value="GOOD">GOOD</option>
            <option value="FAIR">FAIR</option>
            <option value="DAMAGED">DAMAGED</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">No Berita Acara</label>
          <input v-model.trim="actionForm.handover_ref" type="text" class="form-control" />
        </div>
      </template>

      <template v-if="actionType === 'return'">
        <div class="mb-3">
          <label class="form-label">Lokasi Pengembalian *</label>
          <select v-model="actionForm.to_location_id" class="form-select" required>
            <option :value="null">-- Pilih Lokasi --</option>
            <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Kondisi Kembali *</label>
          <select v-model="actionForm.return_condition" class="form-select" required>
            <option value="GOOD">GOOD</option>
            <option value="FAIR">FAIR</option>
            <option value="DAMAGED">DAMAGED</option>
          </select>
        </div>
      </template>

      <template v-if="actionType === 'transfer'">
        <div class="mb-3">
          <label class="form-label">Lokasi Tujuan *</label>
          <select v-model="actionForm.to_location_id" class="form-select" required>
            <option :value="null">-- Pilih Lokasi --</option>
            <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">No Referensi</label>
          <input v-model.trim="actionForm.reference_no" type="text" class="form-control" />
        </div>
      </template>

      <template v-if="actionType === 'maintenance'">
        <div class="mb-3">
          <label class="form-label">Deskripsi Kerusakan / Keluhan *</label>
          <textarea v-model="actionForm.issue_description" class="form-control" rows="3" required></textarea>
        </div>
      </template>

      <template v-if="actionType === 'retire'">
        <div class="alert alert-danger">Keputusan retirement bersifat final dan aset tidak dapat diaktifkan kembali.</div>
        <div class="mb-3">
          <label class="form-label">Tipe Retirement *</label>
          <select v-model="actionForm.retirement_type" class="form-select" required>
            <option value="DISPOSED">DISPOSED</option>
            <option value="SCRAPPED">SCRAPPED</option>
            <option value="DONATED">DONATED</option>
            <option value="LOST">LOST</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Alasan *</label>
          <textarea v-model="actionForm.reason" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">No Dokumen</label>
          <input v-model.trim="actionForm.reference_no" type="text" class="form-control" />
        </div>
      </template>
    </form>

    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="actionOpen = false">Batal</button>
      <button type="submit" form="assetActionForm" class="btn btn-primary" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
        Simpan
      </button>
    </template>
  </AppModal>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '@/services/api';
import { presentApiError } from '@/services/apiErrors';
import { confirmAction, showSuccess } from '@/lib/alerts';
import { useAuthStore } from '@/stores/auth';
import PageHeader from '@/components/PageHeader.vue';
import AppModal from '@/components/AppModal.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';

const route = useRoute();
const auth = useAuthStore();
const loading = ref(true);
const asset = ref(null);
const assignments = ref([]);
const movements = ref([]);
const maintenanceTickets = ref([]);
const retirement = ref(null);
const activeTab = ref('movements');

const employees = ref([]);
const locations = ref([]);

const actionOpen = ref(false);
const actionType = ref('assign');
const submitting = ref(false);
const actionForm = reactive({});

const activeAssignment = computed(() => assignments.value.find((a) => !a.returned_at) || null);
const actionTitle = computed(() => ({
  assign: 'Serahkan Aset ke Pegawai',
  return: 'Kembalikan Aset',
  transfer: 'Mutasi Lokasi Aset',
  maintenance: 'Buka Tiket Maintenance',
  retire: 'Retire Aset Permanen',
}[actionType.value]));

function formatDate(val) {
  return val ? new Date(val).toLocaleString('id-ID') : '-';
}

async function fetchDetail() {
  loading.value = true;
  try {
    const { data } = await api.get(`/api/v1/reports/asset-history/${route.params.id}`);
    asset.value = data.data.asset;
    assignments.value = data.data.assignments || [];
    movements.value = data.data.movements || [];
    maintenanceTickets.value = data.data.maintenance_tickets || [];
    retirement.value = data.data.retirement || null;
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

function openAction(type) {
  actionType.value = type;
  Object.assign(actionForm, {
    employee_id: null,
    issue_condition: asset.value?.asset_condition || 'GOOD',
    handover_ref: '',
    to_location_id: null,
    return_condition: asset.value?.asset_condition || 'GOOD',
    reference_no: '',
    issue_description: '',
    retirement_type: 'SCRAPPED',
    reason: '',
  });
  actionOpen.value = true;
}

async function submitAction() {
  if (submitting.value || !asset.value) return;
  const ok = await confirmAction({
    title: actionTitle.value,
    text: `Unit Aset: ${asset.value.asset_tag}. Lanjutkan proses?`,
  });
  if (!ok) return;

  submitting.value = true;
  try {
    if (actionType.value === 'assign') {
      await api.post('/api/v1/asset-assignments', {
        asset_id: asset.value.id,
        employee_id: actionForm.employee_id,
        issue_condition: actionForm.issue_condition,
        handover_ref: actionForm.handover_ref || null,
      });
    } else if (actionType.value === 'return' && activeAssignment.value) {
      await api.post(`/api/v1/asset-assignments/${activeAssignment.value.id}/return`, {
        to_location_id: actionForm.to_location_id,
        return_condition: actionForm.return_condition,
      });
    } else if (actionType.value === 'transfer') {
      await api.post('/api/v1/asset-transfers', {
        asset_id: asset.value.id,
        to_location_id: actionForm.to_location_id,
        reference_no: actionForm.reference_no || null,
      });
    } else if (actionType.value === 'maintenance') {
      await api.post('/api/v1/maintenance-tickets', {
        asset_id: asset.value.id,
        issue_description: actionForm.issue_description,
      });
    } else if (actionType.value === 'retire') {
      await api.post('/api/v1/asset-retirements', {
        asset_id: asset.value.id,
        approved_by_user_id: auth.user.id,
        retirement_type: actionForm.retirement_type,
        reason: actionForm.reason,
        reference_no: actionForm.reference_no || null,
      });
    }
    await showSuccess('Operasi aset berhasil dicatat.');
    actionOpen.value = false;
    await fetchDetail();
  } catch (err) {
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}

onMounted(async () => {
  try {
    const [empRes, locRes] = await Promise.all([
      api.get('/api/v1/employees', { params: { per_page: 100 } }),
      api.get('/api/v1/locations', { params: { per_page: 100 } }),
    ]);
    employees.value = (empRes.data.data || []).filter((e) => e.is_active);
    locations.value = (locRes.data.data || []).filter((l) => l.is_active);
  } catch {
    // ignore
  }
  await fetchDetail();
});
</script>
