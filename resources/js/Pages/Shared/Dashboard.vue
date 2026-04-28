<template>
  <div class="min-h-screen bg-gray-50 flex items-center justify-center">
    <p class="text-gray-400 text-sm">Memuat dashboard...</p>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()

onMounted(() => {
  const role = authStore.user?.roles?.[0]?.name ?? 'warga'
  const map = {
    pengurus:  '/pengurus/dashboard',
    bendahara: '/bendahara/dashboard',
    satpam:    '/satpam/emergency',
    vendor:    '/vendor/dashboard',
    warga:     '/warga/dashboard',
  }
  window.location.href = map[role] ?? '/warga/dashboard'
})
</script>