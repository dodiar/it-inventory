<template>
  <MasterCrudPage
    title="Master Lokasi"
    singular="Lokasi"
    endpoint="/api/v1/locations"
    :columns="[
      { key: 'code', label: 'Kode' },
      { key: 'name', label: 'Nama Lokasi' },
      { key: 'location_type', label: 'Tipe' },
      { key: 'is_stock_location', label: 'Gudang Stok', format: (r) => (r.is_stock_location ? 'Ya' : 'Tidak') },
      { key: 'is_active', label: 'Status', type: 'boolean' },
    ]"
    :fields="fields"
    @saved="loadLocations"
  />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/services/api';
import MasterCrudPage from '@/components/MasterCrudPage.vue';

const locations = ref([]);

const fields = computed(() => [
  { key: 'code', label: 'Kode Lokasi', required: true },
  { key: 'name', label: 'Nama Lokasi', required: true },
  {
    key: 'location_type',
    label: 'Tipe Lokasi',
    type: 'select',
    required: true,
    default: 'WAREHOUSE',
    options: [
      { value: 'OFFICE', label: 'OFFICE' },
      { value: 'BUILDING', label: 'BUILDING' },
      { value: 'FLOOR', label: 'FLOOR' },
      { value: 'ROOM', label: 'ROOM' },
      { value: 'WAREHOUSE', label: 'WAREHOUSE' },
    ],
  },
  {
    key: 'parent_id',
    label: 'Parent Lokasi (Opsional)',
    type: 'select',
    options: (editingId) =>
      locations.value
        .filter((l) => l.id !== editingId)
        .map((l) => ({ value: l.id, label: `${l.code} - ${l.name}` })),
  },
  { key: 'is_stock_location', label: 'Lokasi Penyimpanan Stok (QUANTITY)', type: 'checkbox', default: false },
  { key: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
]);

async function loadLocations() {
  const { data } = await api.get('/api/v1/locations', { params: { per_page: 100 } });
  locations.value = data.data || [];
}

onMounted(loadLocations);
</script>
