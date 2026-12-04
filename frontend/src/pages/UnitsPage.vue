<template>
  <MasterCrudPage
    title="Satuan (Units)"
    singular="Satuan"
    endpoint="/api/v1/units"
    :columns="[
      { key: 'code', label: 'Kode' },
      { key: 'name', label: 'Nama Satuan' },
    ]"
    :fields="[
      { key: 'code', label: 'Kode', required: true },
      { key: 'name', label: 'Nama', required: true },
    ]"
  />
</template>

<script setup>
import MasterCrudPage from '@/components/MasterCrudPage.vue';
</script>
