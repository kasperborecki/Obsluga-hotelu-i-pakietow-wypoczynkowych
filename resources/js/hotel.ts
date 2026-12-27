import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from './hotel/App.vue';
import { router } from './hotel/router';

createApp(App).use(createPinia()).use(router).mount('#hotel-app');
