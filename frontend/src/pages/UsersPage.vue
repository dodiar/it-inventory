<template>
  <MasterCrudPage
    pretitle="Administrasi"
    title="Manajemen Pengguna"
    singular="Pengguna"
    endpoint="/api/v1/users"
    :admin-only-write="true"
    :columns="[
      { key: 'name', label: 'Nama' },
      { key: 'email', label: 'Email' },
      { key: 'role', label: 'Role', format: (r) => r.role?.code || '-' },
      { key: 'is_active', label: 'Status', type: 'boolean' },
    ]"
    :fields="fields"
  />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/services/api';
import MasterCrudPage from '@/components/MasterCrudPage.vue';

const roles = ref([]);

const fields = computed(() => [
  { key: 'name', label: 'Nama Lengkap', required: true },
  { key: 'email', label: 'Email', type: 'email', required: true },
  {
    key: 'role_id',
    label: 'Role',
    type: 'select',
    required: true,
    options: roles.value.map((r) => ({ value: r.id, label: `${r.code} - ${r.name}` })),
  },
  {
    key: 'password',
    label: 'Password (kosongkan saat edit jika tidak berubah)',
    type: 'password',
    required: true,
    optionalOnEdit: true,
  },
  { key: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
]);

onMounted(async () => {
  const { data } = await api.get('/api/v1/roles', { params: { per_page: 100 } });
  roles.value = data.data || [];
});
</script>
