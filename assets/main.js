import { createApp } from 'vue'
import './styles/app.scss'
import Dashboard from './Dashboard.vue'
const app =
    location.pathname === '/admin/login'
        ? (await import('./Login.vue')).default
        : location.pathname === '/admin/'
          ? (await import('./Admin.vue')).default
          : location.pathname === '/notifications'
            ? (await import('./Notifications.vue')).default
            : Dashboard
createApp(app).mount('#app')
