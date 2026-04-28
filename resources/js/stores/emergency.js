import { defineStore } from 'pinia'
import axios from 'axios'
import { useToast } from 'vue-toastification'

export const useEmergencyStore = defineStore('emergency', {
    state: () => ({ activeEmergencies: [], loading: false }),
    actions: {
        async trigger(payload) {
            this.loading = true
            try {
                const { data } = await axios.post('/api/emergency/trigger', payload)
                useToast().success(data.message)
                return data
            } catch (e) {
                useToast().error('Gagal mengirim darurat')
                throw e
            } finally {
                this.loading = false
            }
        },
        listenForEmergencies() {
            if (!window.Echo) return
            window.Echo.channel('emergency-alerts')
                .listen('.emergency.triggered', (e) => {
                    this.activeEmergencies.unshift(e)
                    useToast().error(
                        `🚨 DARURAT: ${e.user?.name} - ${e.type?.toUpperCase()}`,
                        { timeout: false }
                    )
                })
        },
    },
})