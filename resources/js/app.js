import { createApp } from 'vue';
import App from './components/AppShell.vue';
import router from './router';
import { installApi } from './services/api';

installApi();

createApp(App).use(router).mount('#app');
