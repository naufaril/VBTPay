import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createPinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import Toast from 'vue-toastification'
import 'vue-toastification/dist/index.css'
import '../css/app.css'
import axios from 'axios'

// Restore token dari localStorage
const token = localStorage.getItem('vbtpay_token')
if (token) {
    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`
}

axios.defaults.headers.common['Accept'] = 'application/json'

// Intercept 401 — redirect ke login
axios.interceptors.response.use(
    res => res,
    err => {
        if (err.response?.status === 401) {
            localStorage.removeItem('vbtpay_token')
            localStorage.removeItem('vbtpay_user')
            delete axios.defaults.headers.common['Authorization']
            if (!window.location.pathname.includes('/login')) {
                window.location.href = '/login'
            }
        }
        return Promise.reject(err)
    }
)

createInertiaApp({
    title: (title) => `${title} | VBTPay`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),
    setup({ el, App, props, plugin }) {
        const pinia = createPinia()

        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(pinia)
            .use(Toast, { position: 'top-right', timeout: 4000 })
            .mount(el)

        // Restore user ke store dari localStorage (sync, tidak perlu await)
        const authStore = useAuthStore()
        const savedUser = localStorage.getItem('vbtpay_user')
        if (savedUser) {
            try {
                authStore.user = JSON.parse(savedUser)
            } catch {
                localStorage.removeItem('vbtpay_user')
            }
        }
    },
    progress: { color: '#2563eb' },
})