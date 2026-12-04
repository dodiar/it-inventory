<template>
  <MasterCrudPage
    title="Data Pegawai"
    singular="Pegawai"
    endpoint="/api/v1/employees"
    :columns="[
      { key: 'employee_code', label: 'NIP / Kode' },
      { key: 'name', label: 'Nama Pegawai' },
      { key: 'department', label: 'Departemen', format: (r) => r.department?.name || '-' },
      { key: 'home_location', label: 'Lokasi Kerja', format: (r) => r.home_location?.name || '-' },
      { key: 'is_active', label: 'Status', type: 'boolean' },
    ]"
    :fields="fields"
  />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/services/api';
import MasterCrudPage from '@/components/MasterCrudPage.vue';

const departments = ref([]);
const locations = ref([]);

const fields = computed(() => [
  { key: 'employee_code', label: 'Kode Pegawai', required: true },
  { key: 'name', label: 'Nama Pegawai', required: true },
  { key: 'email', label: 'Email Kontak', type: 'email' },
  {
    key: 'department_id',
    label: 'Departemen',
    type: 'select',
    required: true,
    options: departments.value.map((d) => ({ value: d.id, label: d.name })),
  },
  {
    key: 'home_location_id',
    label: 'Lokasi Kerja (Opsional)',
    type: 'select',
    options: locations.value.map((l) => ({ value: l.id, label: l.name })),
  },
  { key: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
]);

onMounted(async () => {
  const [deptRes, locRes] = await Promise.all([
    api.get('/api/v1/departments', { params: { per_page: 100 } }),
    api.get('/api/v1/locations', { params: { per_page: 100 } }),
  ]);
  departments.value = deptRes.data.data || [];
  locations.value = locRes.data.data || [];
});
</script>
