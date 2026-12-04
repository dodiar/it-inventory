import { createApp } from 'vue';
import { createPinia } from 'pinia';
import './assets/tabler/tabler.min.css';
import 'sweetalert2/dist/sweetalert2.min.css';
import './assets/app.css';
import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';
import { setupApiInterceptors } from './services/api';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

const authStore = useAuthStore(pinia);
setupApiInterceptors(authStore, router);

app.mount('#app');
