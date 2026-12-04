<template>
  <div v-if="meta && meta.total > 0" class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
    <p class="m-0 text-secondary">
      Menampilkan <span>{{ meta.from || 0 }}</span>–<span>{{ meta.to || 0 }}</span> dari <span>{{ meta.total }}</span> data
    </p>
    <ul v-if="meta.last_page > 1" class="pagination m-0">
      <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
        <button type="button" class="page-link" :disabled="meta.current_page <= 1" @click="$emit('page', meta.current_page - 1)">
          Prev
        </button>
      </li>
      <li
        v-for="pageNumber in pages"
        :key="pageNumber"
        class="page-item"
        :class="{ active: pageNumber === meta.current_page }"
      >
        <button type="button" class="page-link" @click="$emit('page', pageNumber)">
          {{ pageNumber }}
        </button>
      </li>
      <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
        <button
          type="button"
          class="page-link"
          :disabled="meta.current_page >= meta.last_page"
          @click="$emit('page', meta.current_page + 1)"
        >
          Next
        </button>
      </li>
    </ul>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  meta: { type: Object, default: null },
});

defineEmits(['page']);

const pages = computed(() => {
  if (!props.meta) return [];
  const total = props.meta.last_page || 1;
  const current = props.meta.current_page || 1;
  const start = Math.max(1, current - 2);
  const end = Math.min(total, current + 2);
  const result = [];
  for (let i = start; i <= end; i += 1) {
    result.push(i);
  }
  return result;
});
</script>
