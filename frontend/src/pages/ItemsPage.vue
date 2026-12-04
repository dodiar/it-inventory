<template>
  <MasterCrudPage
    title="Katalog Barang (Items)"
    singular="Barang"
    endpoint="/api/v1/items"
    :columns="[
      { key: 'sku', label: 'SKU' },
      { key: 'name', label: 'Nama Barang' },
      { key: 'tracking_mode', label: 'Mode', type: 'badge' },
      { key: 'category', label: 'Kategori', format: (r) => r.category?.name || '-' },
      { key: 'unit', label: 'Satuan', format: (r) => r.unit?.code || '-' },
      { key: 'is_active', label: 'Status', type: 'boolean' },
    ]"
    :fields="fields"
  />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/services/api';
import MasterCrudPage from '@/components/MasterCrudPage.vue';

const categories = ref([]);
const units = ref([]);

const fields = computed(() => [
  { key: 'sku', label: 'SKU', required: true },
  { key: 'name', label: 'Nama Barang', required: true },
  {
    key: 'category_id',
    label: 'Kategori',
    type: 'select',
    required: true,
    options: categories.value.map((c) => ({ value: c.id, label: c.name })),
  },
  {
    key: 'unit_id',
    label: 'Satuan',
    type: 'select',
    required: true,
    options: units.value.map((u) => ({ value: u.id, label: `${u.code} - ${u.name}` })),
  },
  {
    key: 'tracking_mode',
    label: 'Mode Pelacakan',
    type: 'select',
    required: true,
    default: 'SERIALIZED',
    options: [
      { value: 'SERIALIZED', label: 'SERIALIZED (Unit Fisik)' },
      { value: 'QUANTITY', label: 'QUANTITY (Stok Gudang)' },
    ],
  },
  { key: 'brand', label: 'Merek (Brand)' },
  { key: 'model', label: 'Model' },
  { key: 'min_stock', label: 'Minimum Stok (QUANTITY)', type: 'number', step: '0.001', default: 0 },
  { key: 'description', label: 'Deskripsi', type: 'textarea' },
  { key: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
]);

onMounted(async () => {
  const [catRes, unitRes] = await Promise.all([
    api.get('/api/v1/categories', { params: { per_page: 100 } }),
    api.get('/api/v1/units', { params: { per_page: 100 } }),
  ]);
  categories.value = catRes.data.data || [];
  units.value = unitRes.data.data || [];
});
</script>
