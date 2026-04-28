import { defineStore } from 'pinia'
import axios from 'axios'

export const useAuthStore = defineStore('auth', {
    state: () => {
        // Restore user dari localStorage saat store dibuat
        const saved = localStorage.getItem('vbtpay_user')
        let user = null
        if (saved) {
            try { user = JSON.parse(saved) } catch {}
        }
        return { user }
    },
    getters: {
        isAuthenticated: (s) => !!s.user,
        userRole:    (s) => s.user?.roles?.[0]?.name ?? '',
        isWarga:     (s) => s.user?.roles?.[0]?.name === 'warga',
        isPengurus:  (s) => s.user?.roles?.[0]?.name === 'pengurus',
        isBendahara: (s) => s.user?.roles?.[0]?.name === 'bendahara',
        isSatpam:    (s) => s.user?.roles?.[0]?.name === 'satpam',
        isVendor:    (s) => s.user?.roles?.[0]?.name === 'vendor',
    },
    actions: {
        setUser(user) {
            this.user = user
            localStorage.setItem('vbtpay_user', JSON.stringify(user))
        },
        async fetchUser() {
            try {
                const { data } = await axios.get('/api/me')
                this.setUser(data)
            } catch {
                this.user = null
            }
        },
        async logout() {
            try { await axios.post('/api/logout') } catch {}
            this.user = null
            localStorage.removeItem('vbtpay_token')
            localStorage.removeItem('vbtpay_user')
            delete axios.defaults.headers.common['Authorization']
            window.location.href = '/login'
        },
    },
})