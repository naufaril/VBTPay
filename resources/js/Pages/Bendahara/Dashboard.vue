<template>
  <AppLayout title="Dashboard Bendahara">
    <div class="space-y-5">
      <!-- Greeting -->
      <div class="bg-gradient-to-r from-green-600 to-green-700 rounded-2xl p-5 text-white">
        <p class="text-green-100 text-sm">Selamat datang,</p>
        <p class="text-xl font-bold mt-0.5">{{ authStore.user?.name }}</p>
        <p class="text-green-200 text-sm mt-1">Panel Bendahara — {{ currentMonth }}</p>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Terkumpul Bulan Ini</p>
            <span class="text-green-500 text-lg">💰</span>
          </div>
          <p class="text-xl font-bold text-green-600">{{ formatCurrency(kpi.collected_this_month) }}</p>
          <p class="text-xs text-gray-400 mt-1">dari {{ formatCurrency(kpi.total_billed_this_month) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Belum Terkumpul</p>
            <span class="text-red-400 text-lg">⏳</span>
          </div>
          <p class="text-xl font-bold text-red-500">{{ formatCurrency(kpi.outstanding) }}</p>
          <p class="text-xs text-gray-400 mt-1">{{ kpi.unpaid_count }} tagihan</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Menunggu Validasi</p>
            <span class="text-yellow-400 text-lg">🔔</span>
          </div>
          <p class="text-xl font-bold text-yellow-600">{{ kpi.pending_payments }}</p>
          <p class="text-xs text-gray-400 mt-1">pembayaran pending</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Tingkat Koleksi</p>
            <span class="text-blue-400 text-lg">📊</span>
          </div>
          <p class="text-xl font-bold text-blue-600">{{ kpi.collection_rate }}%</p>
          <div class="mt-2 bg-gray-100 rounded-full h-1.5">
            <div class="bg-blue-500 h-1.5 rounded-full transition-all"
              :style="`width: ${kpi.collection_rate}%`"/>
          </div>
        </div>
      </div>

      <!-- Ringkasan per jenis tagihan -->
      <div class="grid grid-cols-3 gap-3">
        <div v-for="type in billTypes" :key="type.key"
          class="bg-white rounded-xl border p-4">
          <div class="flex items-center gap-2 mb-3">
            <span class="text-2xl">{{ type.icon }}</span>
            <p class="font-medium text-gray-700 capitalize">{{ type.key }}</p>
          </div>
          <p class="text-lg font-bold" :class="type.color">{{ formatCurrency(type.collected) }}</p>
          <p class="text-xs text-gray-400 mt-0.5">dari {{ formatCurrency(type.total) }}</p>
          <div class="mt-2 bg-gray-100 rounded-full h-1">
            <div :class="type.barColor" class="h-1 rounded-full transition-all"
              :style="`width: ${type.total > 0 ? Math.round((type.collected/type.total)*100) : 0}%`"/>
          </div>
        </div>
      </div>

      <div class="grid lg:grid-cols-2 gap-4">
        <!-- Pembayaran pending -->
        <div class="bg-white rounded-xl border overflow-hidden">
          <div class="p-4 border-b flex justify-between items-center">
            <h2 class="font-semibold text-gray-800">Pembayaran Pending</h2>
            <Link href="/bendahara/payments"
              class="text-xs text-blue-600 hover:underline">Lihat semua →</Link>
          </div>
          <div class="divide-y max-h-72 overflow-y-auto">
            <div v-for="p in pendingPayments" :key="p.id"
              class="p-3 flex items-center gap-3">
              <img v-if="p.proof_image" :src="`/storage/${p.proof_image}`"
                class="w-10 h-10 rounded-lg object-cover flex-shrink-0 border"/>
              <div v-else class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0 text-lg">💳</div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800 truncate">{{ p.user?.name }}</p>
                <p class="text-xs text-gray-500 capitalize">{{ p.bill?.type }} · {{ p.method }}</p>
              </div>
              <div class="text-right flex-shrink-0">
                <p class="text-sm font-bold text-gray-900">{{ formatCurrency(p.amount) }}</p>
                <p class="text-xs text-gray-400">{{ timeAgo(p.paid_at) }}</p>
              </div>
            </div>
            <div v-if="pendingPayments.length === 0"
              class="p-6 text-center text-gray-400 text-sm">
              Tidak ada pembayaran pending
            </div>
          </div>
        </div>

        <!-- Warga terlambat -->
        <div class="bg-white rounded-xl border overflow-hidden">
          <div class="p-4 border-b flex justify-between items-center">
            <h2 class="font-semibold text-gray-800">Tagihan Terlambat</h2>
            <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">
              {{ overdueBills.length }} tagihan
            </span>
          </div>
          <div class="divide-y max-h-72 overflow-y-auto">
            <div v-for="b in overdueBills" :key="b.id"
              class="p-3 flex items-center gap-3">
              <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center text-lg flex-shrink-0">
                ⚠️
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800 truncate">{{ b.user?.name }}</p>
                <p class="text-xs text-gray-500 capitalize">{{ b.type }} · {{ monthName(b.billing_month) }}</p>
              </div>
              <div class="text-right flex-shrink-0">
                <p class="text-sm font-bold text-red-600">{{ formatCurrency(b.final_amount) }}</p>
                <p class="text-xs text-gray-400">Jatuh tempo {{ formatDate(b.due_date) }}</p>
              </div>
            </div>
            <div v-if="overdueBills.length === 0"
              class="p-6 text-center text-gray-400 text-sm">
              Tidak ada tagihan terlambat 🎉
            </div>
          </div>
        </div>
      </div>

      <!-- Grafik bulanan -->
      <div class="bg-white rounded-xl border p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Grafik Koleksi {{ currentYear }}</h2>
        <div class="flex items-end gap-2 h-32">
          <div v-for="m in chartData" :key="m.month"
            class="flex-1 flex flex-col items-center gap-1">
            <p class="text-xs text-gray-500">{{ formatCurrency(m.collected) }}</p>
            <div class="w-full relative bg-gray-100 rounded-t-lg overflow-hidden"
              style="height: 80px">
              <div class="absolute bottom-0 w-full bg-green-500 rounded-t-lg transition-all duration-700"
                :style="`height: ${m.pct}%`"/>
              <div class="absolute bottom-0 w-full bg-red-200 rounded-t-lg"
                :style="`height: ${100 - m.pct}%; opacity: 0.4`"/>
            </div>
            <p class="text-xs text-gray-400">{{ m.label }}</p>
          </div>
        </div>
        <div class="flex gap-4 mt-3 text-xs text-gray-500">
          <span class="flex items-center gap-1"><span class="w-3 h-3 bg-green-500 rounded inline-block"/>Terkumpul</span>
          <span class="flex items-center gap-1"><span class="w-3 h-3 bg-red-200 rounded inline-block"/>Belum</span>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useAuthStore } from '@/stores/auth'
import axios from 'axios'

const authStore = useAuthStore()
const kpi = ref({
  collected_this_month: 0, total_billed_this_month: 0,
  outstanding: 0, unpaid_count: 0, pending_payments: 0, collection_rate: 0,
})
const pendingPayments = ref([])
const overdueBills    = ref([])
const monthlyData     = ref([])

const currentMonth = computed(() => new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }))
const currentYear  = computed(() => new Date().getFullYear())

const monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des']
const monthNames  = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']

const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const monthName  = (m) => monthNames[m] ?? m
const timeAgo = (d) => {
  const diff = Math.floor((Date.now() - new Date(d)) / 1000)
  if (diff < 60) return 'Baru saja'
  if (diff < 3600) return Math.floor(diff / 60) + 'm lalu'
  if (diff < 86400) return Math.floor(diff / 3600) + 'j lalu'
  return Math.floor(diff / 86400) + 'h lalu'
}

const billTypes = computed(() => [
  { key: 'air',        icon: '💧', color: 'text-blue-600',   barColor: 'bg-blue-500',   collected: kpi.value.air_collected ?? 0,        total: kpi.value.air_total ?? 0 },
  { key: 'kebersihan', icon: '🧹', color: 'text-green-600',  barColor: 'bg-green-500',  collected: kpi.value.kebersihan_collected ?? 0,  total: kpi.value.kebersihan_total ?? 0 },
  { key: 'keamanan',   icon: '🔒', color: 'text-orange-600', barColor: 'bg-orange-500', collected: kpi.value.keamanan_collected ?? 0,    total: kpi.value.keamanan_total ?? 0 },
])

const chartData = computed(() => {
  return monthLabels.map((label, i) => {
    const found = monthlyData.value.find(m => m.billing_month === i + 1)
    const total     = Number(found?.total_billed ?? 0)
    const collected = Number(found?.total_collected ?? 0)
    return { month: i + 1, label, total, collected, pct: total > 0 ? Math.round((collected / total) * 100) : 0 }
  })
})

const load = async () => {
  try {
    const [overviewRes, reportRes, paymentRes, overdueRes] = await Promise.all([
      axios.get('/api/admin/overview'),
      axios.get('/api/reports/collection', { params: { year: currentYear.value } }),
      axios.get('/api/payments?status=pending&per_page=10'),
      axios.get('/api/bills?status=overdue&per_page=10'),
    ])

    const s = reportRes.data.summary ?? {}
    kpi.value = {
      collected_this_month:    s.total_collected ?? 0,
      total_billed_this_month: s.total_billed ?? 0,
      outstanding:             s.total_outstanding ?? 0,
      unpaid_count:            overviewRes.data.bills?.unpaid ?? 0,
      pending_payments:        overviewRes.data.payments_pending?.length ?? 0,
      collection_rate:         s.total_billed > 0 ? Math.round((s.total_collected / s.total_billed) * 100) : 0,
    }

    monthlyData.value     = reportRes.data.monthly ?? []
    pendingPayments.value = overviewRes.data.payments_pending ?? []
    overdueBills.value    = overdueRes.data.data ?? []
  } catch (e) {
    console.error(e)
  }
}

onMounted(load)
</script>