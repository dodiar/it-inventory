<template>
  <MasterCrudPage
    title="Departemen"
    singular="Departemen"
    endpoint="/api/v1/departments"
    :admin-only-write="true"
    :columns="[
      { key: 'code', label: 'Kode' },
      { key: 'name', label: 'Nama Departemen' },
      { key: 'is_active', label: 'Status', type: 'boolean' },
    ]"
    :fields="[
      { key: 'code', label: 'Kode', required: true },
      { key: 'name', label: 'Nama', required: true },
      { key: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
    ]"
  />
</template>

<script setup>
import MasterCrudPage from '@/components/MasterCrudPage.vue';
</script>
