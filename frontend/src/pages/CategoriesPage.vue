<template>
  <MasterCrudPage
    title="Kategori Barang"
    singular="Kategori"
    endpoint="/api/v1/categories"
    :columns="[
      { key: 'code', label: 'Kode' },
      { key: 'name', label: 'Nama Kategori' },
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
