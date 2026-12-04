<template>
  <div class="empty py-5">
    <div class="empty-icon">
      <IconInbox :size="40" class="text-secondary" />
    </div>
    <p class="empty-title">{{ title }}</p>
    <p v-if="subtitle" class="empty-subtitle text-secondary">{{ subtitle }}</p>
  </div>
</template>

<script setup>
import { IconInbox } from '@tabler/icons-vue';

defineProps({
  title: { type: String, default: 'Belum ada data' },
  subtitle: { type: String, default: '' },
});
</script>
