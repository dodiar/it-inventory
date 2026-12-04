<template>
  <MasterCrudPage
    pretitle="Administrasi"
    title="Manajemen Role"
    singular="Role"
    endpoint="/api/v1/roles"
    :admin-only-write="true"
    :columns="[
      { key: 'code', label: 'Kode Role' },
      { key: 'name', label: 'Nama Role' },
      { key: 'description', label: 'Deskripsi' },
    ]"
    :fields="[
      { key: 'code', label: 'Kode', required: true },
      { key: 'name', label: 'Nama', required: true },
      { key: 'description', label: 'Deskripsi', type: 'textarea' },
    ]"
  />
</template>

<script setup>
import MasterCrudPage from '@/components/MasterCrudPage.vue';
</script>
