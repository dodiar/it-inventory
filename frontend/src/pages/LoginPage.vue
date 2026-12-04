<template>
  <div class="page page-center">
    <div class="container container-tight py-4">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center gap-2 fs-2 fw-bold">
          <IconBoxSeam :size="28" class="text-primary" />
          <span>IT Inventory</span>
        </div>
      </div>

      <div class="card card-md">
        <div class="card-body">
          <h2 class="h2 text-center mb-4">Masuk ke Akun Anda</h2>
          <form novalidate @submit.prevent="handleSubmit">
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input
                v-model.trim="form.email"
                type="email"
                class="form-control"
                :class="{ 'is-invalid': errors.email }"
                placeholder="admin@itinventory.local"
                autocomplete="username"
                required
              />
              <div v-if="errors.email" class="invalid-feedback">{{ errors.email[0] }}</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <div class="input-group input-group-flat">
                <input
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  class="form-control"
                  :class="{ 'is-invalid': errors.password }"
                  placeholder="Password Anda"
                  autocomplete="current-password"
                  required
                />
                <span class="input-group-text">
                  <button
                    type="button"
                    class="btn btn-link link-secondary p-0"
                    :title="showPassword ? 'Sembunyikan' : 'Tampilkan'"
                    @click="showPassword = !showPassword"
                  >
                    <IconEyeOff v-if="showPassword" :size="18" />
                    <IconEye v-else :size="18" />
                  </button>
                </span>
              </div>
              <div v-if="errors.password" class="text-danger small mt-1">{{ errors.password[0] }}</div>
            </div>

            <div class="form-footer">
              <button type="submit" class="btn btn-primary w-100" :disabled="submitting">
                <span v-if="submitting" class="spinner-border spinner-border-sm me-2" role="status"></span>
                Sign in
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { IconBoxSeam, IconEye, IconEyeOff } from '@tabler/icons-vue';
import { useAuthStore } from '@/stores/auth';
import { extractFieldErrors, presentApiError } from '@/services/apiErrors';
import { showSuccess } from '@/lib/alerts';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive({
  email: '',
  password: '',
});

const showPassword = ref(false);
const submitting = ref(false);
const errors = ref({});

async function handleSubmit() {
  if (submitting.value) return;
  submitting.value = true;
  errors.value = {};

  try {
    await auth.login({ email: form.email, password: form.password });
    await showSuccess('Login berhasil.');
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/';
    await router.push(redirect);
  } catch (err) {
    errors.value = extractFieldErrors(err);
    await presentApiError(err);
  } finally {
    submitting.value = false;
  }
}
</script>
