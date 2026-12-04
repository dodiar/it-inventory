<template>
  <Teleport to="body">
    <template v-if="open">
      <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog" @keydown.esc="handleClose">
        <div class="modal-dialog modal-dialog-centered" :class="sizeClass" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">{{ title }}</h5>
              <button
                type="button"
                class="btn-close"
                aria-label="Close"
                :disabled="submitting"
                @click="handleClose"
              ></button>
            </div>
            <div class="modal-body">
              <slot />
            </div>
            <div v-if="$slots.footer" class="modal-footer">
              <slot name="footer" />
            </div>
          </div>
        </div>
      </div>
      <div class="modal-backdrop fade show" @click="handleClose"></div>
    </template>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, required: true },
  size: { type: String, default: 'md' },
  submitting: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const sizeClass = computed(() => {
  if (props.size === 'lg') return 'modal-lg';
  if (props.size === 'xl') return 'modal-xl';
  if (props.size === 'sm') return 'modal-sm';
  return '';
});

function handleClose() {
  if (!props.submitting) {
    emit('close');
  }
}

function onKeyDown(e) {
  if (e.key === 'Escape' && props.open) {
    handleClose();
  }
}

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      window.addEventListener('keydown', onKeyDown);
    } else {
      window.removeEventListener('keydown', onKeyDown);
    }
  }
);

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeyDown);
});
</script>
