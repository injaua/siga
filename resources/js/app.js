import { createApp } from 'vue';
import App from './App.vue';
import i18nPlugin from './i18n';
import router from './router';
import './tema';

createApp(App).use(i18nPlugin).use(router).mount('#app');
