<template>
  <AppLayout title="Dashboard Vendor">
    <div class="space-y-5">

      <!-- Greeting -->
      <div class="bg-gradient-to-r from-purple-600 to-purple-700 rounded-2xl p-5 text-white">
        <p class="text-purple-100 text-sm">Selamat datang,</p>
        <p class="text-xl font-bold mt-0.5">{{ authStore.user?.name }}</p>
        <p class="text-purple-200 text-sm mt-1">Panel Vendor — Villa Bukit Tidar</p>
      </div>

      <!-- KPI -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Pesanan Masuk</p>
          <p class="text-2xl font-bold text-blue-600 mt-1">{{ stats.pending }}</p>
          <p class="text-xs text-gray-400 mt-1">menunggu konfirmasi</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Sedang Dikerjakan</p>
          <p class="text-2xl font-bold text-orange-500 mt-1">{{ stats.in_progress }}</p>
          <p class="text-xs text-gray-400 mt-1">pesanan aktif</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Selesai Bulan Ini</p>
          <p class="text-2xl font-bold text-green-600 mt-1">{{ stats.completed_month }}</p>
          <p class="text-xs text-gray-400 mt-1">pesanan</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Pesanan</p>
          <p class="text-2xl font-bold text-gray-700 mt-1">{{ stats.total }}</p>
          <p class="text-xs text-gray-400 mt-1">sepanjang waktu</p>
        </div>
      </div>

      <!-- Pesanan Pending -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b flex justify-between items-center">
          <h2 class="font-semibold text-gray-800 flex items-center gap-2">
            <span class="w-2 h-2 bg-yellow-400 rounded-full"/>
            Pesanan Menunggu Konfirmasi
          </h2>
          <span class="bg-yellow-100 text-yellow-700 text-xs px-2 py-0.5 rounded-full">
            {{ stats.pending }} pesanan
          </span>
        </div>
        <div v-if="pendingOrders.length === 0" class="p-8 text-center text-gray-400 text-sm">
          Tidak ada pesanan pending
        </div>
        <div v-else class="divide-y">
          <div v-for="o in pendingOrders" :key="o.id" class="p-4">
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center flex-shrink-0">
                  <span class="text-purple-700 font-bold text-sm">{{ o.user?.name?.charAt(0) }}</span>
                </div>
                <div>
                  <p class="font-medium text-gray-800">{{ o.user?.name }}</p>
                  <p class="text-xs text-gray-500">
                    Blok {{ o.user?.block_number }}/{{ o.user?.house_number }}
                  </p>
                  <p class="text-sm text-gray-600 mt-1">{{ o.description }}</p>
                  <p v-if="o.schedule_at" class="text-xs text-blue-600 mt-0.5">
                    📅 {{ formatDateTime(o.schedule_at) }}
                  </p>
                  <p class="text-xs text-gray-400 mt-0.5">{{ timeAgo(o.created_at) }}</p>
                </div>
              </div>
              <div class="flex flex-col gap-2 flex-shrink-0">
                <button @click="updateStatus(o, 'accepted')"
                  class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1.5 rounded-lg">
                  ✓ Terima
                </button>
                <button @click="updateStatus(o, 'cancelled')"
                  class="border border-red-200 text-red-600 text-xs px-3 py-1.5 rounded-lg hover:bg-red-50">
                  ✕ Tolak
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pesanan Aktif -->
      <div v-if="activeOrders.length > 0" class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b">
          <h2 class="font-semibold text-gray-800">Sedang Dikerjakan</h2>
        </div>
        <div class="divide-y">
          <div v-for="o in activeOrders" :key="o.id" class="p-4 flex items-center gap-3">
            <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center flex-shrink-0 text-lg">
              🔧
            </div>
            <div class="flex-1 min-w-0">
              <p class="font-medium text-gray-800 text-sm">{{ o.user?.name }}</p>
              <p class="text-xs text-gray-500 line-clamp-1">{{ o.description }}</p>
              <p class="text-xs text-gray-400">{{ formatDateTime(o.created_at) }}</p>
            </div>
            <button @click="updateStatus(o, 'completed')"
              class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-2 rounded-lg flex-shrink-0">
              Selesai
            </button>
          </div>
        </div>
      </div>

      <!-- Grafik mingguan -->
      <div class="bg-white rounded-xl border p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Pesanan 7 Hari Terakhir</h2>
        <div class="flex items-end gap-2 h-24">
          <div v-for="day in weeklyChart" :key="day.date"
            class="flex-1 flex flex-col items-center gap-1">
            <p class="text-xs text-gray-500">{{ day.count || '' }}</p>
            <div class="w-full bg-gray-100 rounded-t-lg relative" style="height: 60px">
              <div class="absolute bottom-0 w-full rounded-t-lg bg-purple-400 transition-all duration-700"
                :style="`height: ${maxChart > 0 ? (day.count/maxChart)*100 : 5}%`"/>
            </div>
            <p class="text-xs text-gray-400">{{ day.label }}</p>
          </div>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useAuthStore } from '@/stores/auth'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast = useToast()
const authStore = useAuthStore()
const orders = ref([])
const stats  = ref({ pending: 0, in_progress: 0, completed_month: 0, total: 0 })

const pendingOrders = computed(() => orders.value.filter(o => o.status === 'pending'))
const activeOrders  = computed(() => orders.value.filter(o => ['accepted','in_progress'].includes(o.status)))

const dayLabels = ['Min','Sen','Sel','Rab','Kam','Jum','Sab']
const weeklyChart = computed(() => {
  const days = []
  for (let i = 6; i >= 0; i--) {
    const d = new Date(); d.setDate(d.getDate() - i)
    const count = orders.value.filter(o =>
      new Date(o.created_at).toDateString() === d.toDateString()
    ).length
    days.push({ date: d.toDateString(), label: dayLabels[d.getDay()], count })
  }
  return days
})
const maxChart = computed(() => Math.max(...weeklyChart.value.map(d => d.count), 1))

const formatDateTime = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'
const timeAgo = (d) => {
  const s = Math.floor((Date.now() - new Date(d)) / 1000)
  if (s < 60) return s + 'd lalu'
  if (s < 3600) return Math.floor(s/60) + 'm lalu'
  return Math.floor(s/3600) + 'j lalu'
}

const load = async () => {
  try {
    const { data } = await axios.get('/api/vendor-orders/my-vendor')
    orders.value = data.data ?? []
    stats.value = {
      pending:         orders.value.filter(o => o.status === 'pending').length,
      in_progress:     orders.value.filter(o => ['accepted','in_progress'].includes(o.status)).length,
      completed_month: orders.value.filter(o => o.status === 'completed' && new Date(o.updated_at).getMonth() === new Date().getMonth()).length,
      total:           orders.value.length,
    }
  } catch (e) { console.error(e) }
}

const updateStatus = async (o, status) => {
  try {
    await axios.patch(`/api/vendor-orders/${o.id}/status`, { status })
    o.status = status
    toast.success('Status pesanan diperbarui')
    // update stats
    stats.value.pending     = orders.value.filter(o => o.status === 'pending').length
    stats.value.in_progress = orders.value.filter(o => ['accepted','in_progress'].includes(o.status)).length
  } catch { toast.error('Gagal update status') }
}

onMounted(load)
</script>