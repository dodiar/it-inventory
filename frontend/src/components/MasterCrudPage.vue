<template>
  <PageHeader :pretitle="pretitle" :title="title">
    <template #actions>
      <button v-if="canCreate && !showTrash" type="button" class="btn btn-primary" @click="openCreate">
        + Tambah {{ singular }}
      </button>
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div class="btn-group" v-if="auth.isAdmin">
            <button
              type="button"
              class="btn btn-sm"
              :class="!showTrash ? 'btn-primary' : 'btn-outline-secondary'"
              @click="switchTab(false)"
            >
              Data Aktif
            </button>
            <button
              type="button"
              class="btn btn-sm"
              :class="showTrash ? 'btn-primary' : 'btn-outline-secondary'"
              @click="switchTab(true)"
            >
              Trash
            </button>
          </div>

          <div class="d-flex gap-2 ms-auto">
            <input
              v-model.trim="search"
              type="search"
              class="form-control form-control-sm"
              style="width: 240px"
              placeholder="Cari data..."
              @keyup.enter="fetchRows(1)"
            />
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="fetchRows(1)">Cari</button>
          </div>
        </div>

        <div v-if="loading" class="card-body text-center text-secondary">Memuat data...</div>
        <EmptyState v-else-if="rows.length === 0" :title="showTrash ? 'Trash kosong' : 'Belum ada data'" />
        <div v-else class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th v-for="col in columns" :key="col.key">{{ col.label }}</th>
                <th class="w-1">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td v-for="col in columns" :key="col.key">
                  <template v-if="col.type === 'boolean'">
                    <span class="badge" :class="row[col.key] ? 'bg-green-lt' : 'bg-secondary-lt'">
                      {{ row[col.key] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </template>
                  <template v-else-if="col.type === 'badge'">
                    <StatusBadge :value="String(row[col.key] ?? '')" />
                  </template>
                  <template v-else>
                    {{ col.format ? col.format(row) : row[col.key] }}
                  </template>
                </td>
                <td>
                  <div class="btn-list">
                    <template v-if="!showTrash">
                      <button v-if="canUpdate" type="button" class="btn btn-sm btn-outline-primary" @click="openEdit(row)">
                        Edit
                      </button>
                      <button v-if="canDelete" type="button" class="btn btn-sm btn-outline-danger" @click="handleDelete(row)">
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

  <AppModal :open="modalOpen" :title="editingId ? `Edit ${singular}` : `Tambah ${singular}`" :submitting="submitting" @close="modalOpen = false">
    <form id="masterCrudForm" @submit.prevent="handleSubmit">
      <div v-for="field in visibleFields" :key="field.key" class="mb-3">
        <template v-if="field.type === 'checkbox'">
          <label class="form-check">
            <input v-model="form[field.key]" type="checkbox" class="form-check-input" />
            <span class="form-check-label">{{ field.label }}</span>
          </label>
        </template>
        <template v-else>
          <label class="form-label">
            {{ field.label }}
            <span v-if="isFieldRequired(field)" class="text-danger">*</span>
          </label>
          <select
            v-if="field.type === 'select'"
            v-model="form[field.key]"
            class="form-select"
            :class="{ 'is-invalid': errors[field.key] }"
          >
            <option :value="null">-- Pilih --</option>
            <option v-for="opt in resolveOptions(field)" :key="opt.value" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
          <textarea
            v-else-if="field.type === 'textarea'"
            v-model="form[field.key]"
            class="form-control"
            :class="{ 'is-invalid': errors[field.key] }"
            rows="2"
          ></textarea>
          <input
            v-else
            v-model="form[field.key]"
            :type="field.type || 'text'"
            :step="field.step || undefined"
            class="form-control"
            :class="{ 'is-invalid': errors[field.key] }"
            :placeholder="field.placeholder || ''"
          />
          <div v-if="errors[field.key]" class="invalid-feedback">{{ errors[field.key][0] }}</div>
        </template>
      </div>
    </form>

    <template #footer>
      <button type="button" class="btn me-auto" :disabled="submitting" @click="modalOpen = false">Batal</button>
      <button type="submit" form="masterCrudForm" class="btn btn-primary" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
        Simpan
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

const props = defineProps({
  pretitle: { type: String, default: 'Master Data' },
  title: { type: String, required: true },
  singular: { type: String, required: true },
  endpoint: { type: String, required: true },
  columns: { type: Array, required: true },
  fields: { type: Array, required: true },
  adminOnlyWrite: { type: Boolean, default: false },
});

const emit = defineEmits(['saved']);

const auth = useAuthStore();
const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const showTrash = ref(false);
const search = ref('');
const modalOpen = ref(false);
const submitting = ref(false);
const editingId = ref(null);
const errors = ref({});
const form = reactive({});

const canCreate = computed(() => (props.adminOnlyWrite ? auth.isAdmin : auth.canWrite));
const canUpdate = computed(() => (props.adminOnlyWrite ? auth.isAdmin : auth.canWrite));
const canDelete = computed(() => auth.isAdmin);

const visibleFields = computed(() =>
  props.fields.filter((f) => !(editingId.value && f.createOnly))
);

function isFieldRequired(field) {
  if (editingId.value && field.optionalOnEdit) return false;
  return Boolean(field.required);
}

function resolveOptions(field) {
  if (typeof field.options === 'function') {
    return field.options(editingId.value);
  }
  return field.options || [];
}

function resetForm(row = null) {
  errors.value = {};
  props.fields.forEach((f) => {
    if (row) {
      form[f.key] = f.type === 'password' ? '' : (row[f.key] ?? f.default ?? null);
    } else {
      form[f.key] = f.default !== undefined ? f.default : f.type === 'checkbox' ? true : null;
    }
  });
}

async function fetchRows(page = 1) {
  loading.value = true;
  try {
    const url = showTrash.value ? `${props.endpoint}/trash` : props.endpoint;
    const { data } = await api.get(url, {
      params: { page, search: search.value || undefined },
    });
    rows.value = data.data || [];
    meta.value = data.meta || null;
  } catch (err) {
    await presentApiError(err);
  } finally {
    loading.value = false;
  }
}

function switchTab(trashMode) {
  showTrash.value = trashMode;
  fetchRows(1);
}

function openCreate() {
  editingId.value = null;
  resetForm(null);
  modalOpen.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  resetForm(row);
  modalOpen.value = true;
}

async function handleSubmit() {
  if (submitting.value) return;
  submitting.value = true;
  errors.value = {};

  const payload = {};
  props.fields.forEach((f) => {
    if (editingId.value && f.createOnly) return;
    if (f.type === 'password' && editingId.value && !form[f.key]) return;
    payload[f.key] = form[f.key];
  });

  try {
    if (editingId.value) {
      await api.patch(`${props.endpoint}/${editingId.value}`, payload);
      await showSuccess(`${props.singular} berhasil diperbarui.`);
    } else {
      await api.post(props.endpoint, payload);
      await showSuccess(`${props.singular} berhasil ditambahkan.`);
    }
    modalOpen.value = false;
    emit('saved');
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
    title: `Pindahkan ${props.singular} ke Trash?`,
    text: `Data "${row.name || row.code || row.sku || row.id}" dapat dipulihkan oleh Admin.`,
    confirmText: 'Ya, pindahkan',
  });
  if (!ok) return;

  try {
    await api.delete(`${props.endpoint}/${row.id}`);
    await showSuccess(`${props.singular} dipindahkan ke Trash.`);
    emit('saved');
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  }
}

async function handleRestore(row) {
  const ok = await confirmAction({
    title: `Pulihkan ${props.singular}?`,
    text: `Data "${row.name || row.code || row.sku || row.id}" akan diaktifkan kembali.`,
    confirmText: 'Ya, pulihkan',
    icon: 'question',
  });
  if (!ok) return;

  try {
    await api.post(`${props.endpoint}/${row.id}/restore`);
    await showSuccess(`${props.singular} berhasil dipulihkan.`);
    emit('saved');
    await fetchRows(meta.value?.current_page || 1);
  } catch (err) {
    await presentApiError(err);
  }
}

onMounted(() => fetchRows(1));
</script>
