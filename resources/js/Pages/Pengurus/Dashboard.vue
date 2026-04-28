<template>
  <AppLayout title="Dashboard Pengurus">
    <div class="space-y-5">

      <!-- Greeting -->
      <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-2xl p-5 text-white">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-blue-100 text-sm">Selamat datang,</p>
            <p class="text-xl font-bold mt-0.5">{{ authStore.user?.name }}</p>
            <p class="text-blue-200 text-sm mt-1">
              Panel Pengurus — {{ currentMonth }}
            </p>
          </div>
          <div class="text-right">
            <p class="text-blue-100 text-xs">Tingkat Koleksi</p>
            <p class="text-3xl font-bold">{{ kpi.collection_rate }}%</p>
          </div>
        </div>
        <div class="mt-3 bg-white/20 rounded-full h-2">
          <div class="bg-white h-2 rounded-full transition-all duration-700"
            :style="`width: ${kpi.collection_rate}%`"/>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div @click="$router.push ? null : goTo('/admin/users')"
          class="bg-white rounded-xl border p-4 cursor-pointer hover:shadow-md transition-all">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Total Warga</p>
            <span class="text-blue-500 text-xl">👥</span>
          </div>
          <p class="text-2xl font-bold text-blue-600">{{ kpi.total_warga }}</p>
          <p class="text-xs text-gray-400 mt-1">warga aktif</p>
        </div>
        <div class="bg-white rounded-xl border p-4 cursor-pointer hover:shadow-md transition-all"
          @click="goTo('/admin/bills')">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Tagihan Pending</p>
            <span class="text-red-400 text-xl">📄</span>
          </div>
          <p class="text-2xl font-bold text-red-600">{{ kpi.unpaid_bills }}</p>
          <p class="text-xs text-gray-400 mt-1">{{ formatCurrency(kpi.total_outstanding) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4 cursor-pointer hover:shadow-md transition-all"
          @click="goTo('/admin/complaints')">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Keluhan Aktif</p>
            <span class="text-orange-400 text-xl">📢</span>
          </div>
          <p class="text-2xl font-bold text-orange-500">{{ kpi.open_complaints }}</p>
          <p class="text-xs text-gray-400 mt-1">perlu ditangani</p>
        </div>
        <div class="bg-white rounded-xl border p-4 cursor-pointer hover:shadow-md transition-all"
          @click="goTo('/emergency')">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Darurat Aktif</p>
            <span class="text-red-500 text-xl">🚨</span>
          </div>
          <p class="text-2xl font-bold text-red-500">{{ kpi.active_emergencies }}</p>
          <p class="text-xs text-gray-400 mt-1">
            {{ kpi.active_emergencies > 0 ? 'Perhatian!' : 'Semua aman' }}
          </p>
        </div>
      </div>

      <!-- Keuangan bulan ini -->
      <div class="bg-white rounded-xl border p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-semibold text-gray-800">Keuangan Bulan Ini</h2>
          <button @click="goTo('/admin/reports')"
            class="text-xs text-blue-600 hover:underline">
            Laporan lengkap →
          </button>
        </div>
        <div class="grid grid-cols-3 gap-4 mb-4">
          <div>
            <p class="text-xs text-gray-500">Terkumpul</p>
            <p class="text-lg font-bold text-green-600">{{ formatCurrency(kpi.collected) }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Belum Terkumpul</p>
            <p class="text-lg font-bold text-red-500">{{ formatCurrency(kpi.total_outstanding) }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Target</p>
            <p class="text-lg font-bold text-gray-700">{{ formatCurrency(kpi.target) }}</p>
          </div>
        </div>
        <!-- Per jenis tagihan -->
        <div class="space-y-2">
          <div v-for="t in billTypeStats" :key="t.key" class="flex items-center gap-3">
            <span class="text-sm w-20 flex-shrink-0 flex items-center gap-1">
              {{ t.icon }} <span class="text-gray-600 capitalize">{{ t.key }}</span>
            </span>
            <div class="flex-1 bg-gray-100 rounded-full h-2">
              <div :class="t.color" class="h-2 rounded-full transition-all duration-700"
                :style="`width: ${t.pct}%`"/>
            </div>
            <span class="text-xs text-gray-500 w-8 text-right">{{ t.pct }}%</span>
          </div>
        </div>
      </div>

      <div class="grid lg:grid-cols-2 gap-4">
        <!-- Pembayaran butuh validasi -->
        <div class="bg-white rounded-xl border overflow-hidden">
          <div class="p-4 border-b flex justify-between items-center">
            <h2 class="font-semibold text-gray-800">Menunggu Validasi</h2>
            <button @click="goTo('/bendahara/payments')"
              class="text-xs text-blue-600 hover:underline">
              Validasi sekarang →
            </button>
          </div>
          <div class="divide-y max-h-64 overflow-y-auto">
            <div v-for="p in pendingPayments" :key="p.id"
              class="p-3 flex items-center gap-3">
              <img v-if="p.proof_image" :src="`/storage/${p.proof_image}`"
                class="w-10 h-10 rounded-lg object-cover flex-shrink-0 border"/>
              <div v-else class="w-10 h-10 bg-yellow-50 rounded-lg flex items-center justify-center text-lg flex-shrink-0">💳</div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800 truncate">{{ p.user?.name }}</p>
                <p class="text-xs text-gray-500 capitalize">{{ p.bill?.type }} · {{ p.method }}</p>
              </div>
              <p class="text-sm font-bold text-gray-900 flex-shrink-0">
                {{ formatCurrency(p.amount) }}
              </p>
            </div>
            <div v-if="pendingPayments.length === 0"
              class="p-6 text-center text-gray-400 text-sm">
              Tidak ada pembayaran pending ✓
            </div>
          </div>
        </div>

        <!-- Keluhan terbaru -->
        <div class="bg-white rounded-xl border overflow-hidden">
          <div class="p-4 border-b flex justify-between items-center">
            <h2 class="font-semibold text-gray-800">Keluhan Terbaru</h2>
            <button @click="goTo('/admin/complaints')"
              class="text-xs text-blue-600 hover:underline">
              Lihat semua →
            </button>
          </div>
          <div class="divide-y max-h-64 overflow-y-auto">
            <div v-for="c in recentComplaints" :key="c.id"
              class="p-3 flex items-center gap-3 hover:bg-gray-50 cursor-pointer"
              @click="goTo('/admin/complaints')">
              <div :class="priorityDot(c.priority)"
                class="w-2.5 h-2.5 rounded-full flex-shrink-0 mt-0.5"/>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800 truncate">{{ c.title }}</p>
                <p class="text-xs text-gray-500">
                  {{ c.user?.name }} · {{ c.ticket_number }}
                </p>
              </div>
              <span :class="complaintStatusClass(c.status)"
                class="text-xs px-2 py-0.5 rounded-full flex-shrink-0">
                {{ complaintStatusLabel(c.status) }}
              </span>
            </div>
            <div v-if="recentComplaints.length === 0"
              class="p-6 text-center text-gray-400 text-sm">
              Tidak ada keluhan aktif ✓
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="bg-white rounded-xl border p-5">
        <h2 class="font-semibold text-gray-800 mb-3">Aksi Cepat</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <button v-for="action in quickActions" :key="action.label"
            @click="goTo(action.href)"
            class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-dashed border-gray-200 hover:border-blue-300 hover:bg-blue-50 transition-all">
            <span class="text-2xl">{{ action.icon }}</span>
            <span class="text-xs text-gray-600 text-center font-medium">{{ action.label }}</span>
          </button>
        </div>
      </div>

      <!-- Darurat aktif -->
      <div v-if="activeEmergencies.length > 0"
        class="bg-red-50 border-2 border-red-200 rounded-2xl p-5">
        <div class="flex items-center gap-2 mb-3">
          <span class="w-3 h-3 bg-red-500 rounded-full animate-pulse"/>
          <h2 class="font-bold text-red-800">Darurat Aktif!</h2>
        </div>
        <div class="space-y-2">
          <div v-for="e in activeEmergencies" :key="e.id"
            class="bg-white rounded-xl p-3 flex items-center gap-3">
            <span class="text-2xl">{{ eIcon(e.type) }}</span>
            <div class="flex-1">
              <p class="font-semibold text-gray-800 text-sm">{{ e.user?.name }}</p>
              <p class="text-xs text-gray-500">{{ e.location_desc }} · {{ timeAgo(e.created_at) }}</p>
            </div>
            <button @click="goTo('/emergency')"
              class="bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg">
              Monitor
            </button>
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

const authStore = useAuthStore()

const kpi = ref({
  total_warga: 0, unpaid_bills: 0, total_outstanding: 0,
  open_complaints: 0, active_emergencies: 0,
  collected: 0, target: 0, collection_rate: 0,
})
const pendingPayments   = ref([])
const recentComplaints  = ref([])
const activeEmergencies = ref([])

const currentMonth = computed(() =>
  new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' })
)

const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')

const goTo = (url) => { window.location.href = url }

const billTypeStats = computed(() => [
  { key: 'air',        icon: '💧', color: 'bg-blue-500',   pct: kpi.value.air_pct ?? 0 },
  { key: 'kebersihan', icon: '🧹', color: 'bg-green-500',  pct: kpi.value.kebersihan_pct ?? 0 },
  { key: 'keamanan',   icon: '🔒', color: 'bg-orange-500', pct: kpi.value.keamanan_pct ?? 0 },
])

const quickActions = [
  { icon: '⚡', label: 'Generate Tagihan', href: '/admin/bills' },
  { icon: '👥', label: 'Tambah Warga',     href: '/admin/users' },
  { icon: '💰', label: 'Atur Harga',       href: '/admin/pricing' },
  { icon: '📊', label: 'Lihat Laporan',    href: '/admin/reports' },
]

const priorityDot = (p) => ({
  low: 'bg-gray-400', medium: 'bg-yellow-400',
  high: 'bg-orange-500', urgent: 'bg-red-600'
})[p] ?? 'bg-gray-400'

const complaintStatusClass = (s) => ({
  open: 'bg-yellow-100 text-yellow-700',
  in_progress: 'bg-blue-100 text-blue-700',
  resolved: 'bg-green-100 text-green-700',
  closed: 'bg-gray-100 text-gray-500',
})[s] ?? ''

const complaintStatusLabel = (s) => ({
  open: 'Open', in_progress: 'Diproses',
  resolved: 'Selesai', closed: 'Ditutup'
})[s] ?? s

const eIcon = (t) => ({
  medical: '🏥', fire: '🔥', security: '🔒',
  accident: '⚠️', other: '❓'
})[t] ?? '🚨'

const timeAgo = (d) => {
  const s = Math.floor((Date.now() - new Date(d)) / 1000)
  if (s < 60) return s + 'd lalu'
  if (s < 3600) return Math.floor(s / 60) + 'm lalu'
  return Math.floor(s / 3600) + 'j lalu'
}

const load = async () => {
  try {
    const [overviewRes, reportRes, emergencyRes] = await Promise.all([
      axios.get('/api/admin/overview'),
      axios.get('/api/reports/collection', {
        params: { year: new Date().getFullYear() }
      }),
      axios.get('/api/emergency'),
    ])

    const s = reportRes.data.summary ?? {}
    const o = overviewRes.data

    kpi.value = {
      total_warga:       s.total_warga ?? 0,
      unpaid_bills:      o.bills?.unpaid ?? 0,
      total_outstanding: s.total_outstanding ?? 0,
      open_complaints:   s.open_complaints ?? 0,
      active_emergencies: s.active_emergencies ?? 0,
      collected:         s.total_collected ?? 0,
      target:            s.total_billed ?? 0,
      collection_rate:   s.total_billed > 0
        ? Math.round((s.total_collected / s.total_billed) * 100) : 0,
      air_pct:           0,
      kebersihan_pct:    0,
      keamanan_pct:      0,
    }

    pendingPayments.value   = o.payments_pending ?? []
    recentComplaints.value  = o.recent_complaints ?? []
    activeEmergencies.value = (emergencyRes.data.data ?? [])
      .filter(e => e.status !== 'resolved')
  } catch (e) {
    console.error(e)
  }
}

onMounted(load)
</script>