<template>
  <AppLayout title="Dashboard">
    <div class="space-y-5">

      <!-- Greeting -->
      <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl p-5 text-white">
        <p class="text-blue-100 text-sm">Selamat datang,</p>
        <p class="text-xl font-bold mt-0.5">{{ authStore.user?.name ?? 'Warga' }}</p>
        <p class="text-blue-200 text-sm mt-1">
          Blok {{ authStore.user?.block_number ?? '-' }} /
          No. {{ authStore.user?.house_number ?? '-' }}
        </p>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Tagihan Belum Bayar</p>
          <p class="text-2xl font-bold text-red-600 mt-1">{{ unpaidBills.length }}</p>
          <p class="text-xs text-gray-400 mt-1">{{ formatCurrency(totalOutstanding) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Status Bulan Ini</p>
          <p class="text-2xl font-bold mt-1"
            :class="unpaidBills.length === 0 ? 'text-green-600' : 'text-yellow-500'">
            {{ unpaidBills.length === 0 ? '✓' : '!' }}
          </p>
          <p class="text-xs text-gray-400 mt-1">
            {{ unpaidBills.length === 0 ? 'Semua Lunas' : 'Ada Tagihan' }}
          </p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Keluhan Aktif</p>
          <p class="text-2xl font-bold text-blue-600 mt-1">{{ activeComplaints }}</p>
          <p class="text-xs text-gray-400 mt-1">tiket terbuka</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Pembayaran Pending</p>
          <p class="text-2xl font-bold text-orange-500 mt-1">{{ pendingPayments }}</p>
          <p class="text-xs text-gray-400 mt-1">menunggu konfirmasi</p>
        </div>
      </div>

      <!-- Tagihan Aktif -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
          <h2 class="font-semibold text-gray-800">Tagihan Aktif</h2>
          <Link href="/bills" class="text-xs text-blue-600 hover:underline">
            Lihat semua →
          </Link>
        </div>

        <div v-if="loadingBills" class="p-8 text-center text-gray-400 text-sm">
          Memuat tagihan...
        </div>
        <div v-else-if="unpaidBills.length === 0" class="p-8 text-center">
          <p class="text-3xl mb-2">🎉</p>
          <p class="text-gray-500 text-sm font-medium">Semua tagihan sudah lunas!</p>
        </div>
        <div v-else class="divide-y">
          <div v-for="bill in unpaidBills" :key="bill.id"
            class="p-4 flex items-center gap-3">
            <div :class="typeColor(bill.type)"
              class="w-11 h-11 rounded-xl flex items-center justify-center text-xl flex-shrink-0">
              {{ typeIcon(bill.type) }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="font-medium text-gray-800 text-sm capitalize">
                Iuran {{ bill.type }}
              </p>
              <p class="text-xs text-gray-500">
                {{ monthName(bill.billing_month) }} {{ bill.billing_year }}
              </p>
              <p class="text-xs mt-0.5"
                :class="bill.status === 'overdue' ? 'text-red-500 font-medium' : 'text-gray-400'">
                Jatuh tempo: {{ formatDate(bill.due_date) }}
                <span v-if="bill.status === 'overdue'"> · TERLAMBAT</span>
              </p>
            </div>
            <div class="text-right flex-shrink-0 mr-2">
              <p class="font-bold text-gray-900 text-sm">
                {{ formatCurrency(bill.final_amount) }}
              </p>
              <span :class="statusClass(bill.status)"
                class="text-xs px-2 py-0.5 rounded-full inline-block mt-0.5">
                {{ statusLabel(bill.status) }}
              </span>
            </div>
            <button @click="selectedBill = bill"
              class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-2 rounded-lg flex-shrink-0 transition-colors">
              Bayar
            </button>
          </div>
        </div>
      </div>

      <!-- Riwayat Pembayaran -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
          <h2 class="font-semibold text-gray-800">Riwayat Pembayaran</h2>
          <Link href="/payments" class="text-xs text-blue-600 hover:underline">
            Lihat semua →
          </Link>
        </div>
        <div v-if="loadingPayments" class="p-6 text-center text-gray-400 text-sm">
          Memuat...
        </div>
        <div v-else class="divide-y">
          <div v-for="p in recentPayments" :key="p.id"
            class="p-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gray-100 flex items-center justify-center text-sm flex-shrink-0">
              {{ methodIcon(p.method) }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-800 capitalize">
                {{ p.bill?.type ?? 'Pembayaran' }}
              </p>
              <p class="text-xs text-gray-400">
                {{ formatDate(p.paid_at) }} · {{ p.method }}
              </p>
            </div>
            <div class="text-right">
              <p class="text-sm font-bold text-gray-900">{{ formatCurrency(p.amount) }}</p>
              <span :class="payStatusClass(p.status)"
                class="text-xs px-2 py-0.5 rounded-full inline-block mt-0.5">
                {{ p.status }}
              </span>
            </div>
          </div>
          <div v-if="recentPayments.length === 0"
            class="p-6 text-center text-gray-400 text-sm">
            Belum ada riwayat pembayaran
          </div>
        </div>
      </div>

      <!-- Keluhan Terbaru -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
          <h2 class="font-semibold text-gray-800">Keluhan Terbaru</h2>
          <Link href="/complaints" class="text-xs text-blue-600 hover:underline">
            Lihat semua →
          </Link>
        </div>
        <div class="divide-y">
          <div v-for="c in recentComplaints" :key="c.id"
            class="p-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gray-100 flex items-center justify-center text-sm flex-shrink-0">
              {{ categoryIcon(c.category) }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-800 truncate">{{ c.title }}</p>
              <p class="text-xs text-gray-400">{{ c.ticket_number }}</p>
            </div>
            <span :class="complaintStatusClass(c.status)"
              class="text-xs px-2 py-0.5 rounded-full flex-shrink-0">
              {{ complaintStatusLabel(c.status) }}
            </span>
          </div>
          <div v-if="recentComplaints.length === 0"
            class="p-6 text-center text-gray-400 text-sm">
            Belum ada keluhan
          </div>
        </div>
      </div>

      <!-- Panic Button -->
      <div class="bg-red-50 border border-red-100 rounded-2xl p-6 text-center">
        <p class="text-sm font-medium text-gray-700 mb-1">Tombol Darurat</p>
        <p class="text-xs text-gray-400 mb-4">
          Tekan jika ada keadaan darurat — satpam akan segera dihubungi
        </p>
        <button @click="showEmergency = true"
          class="bg-red-600 hover:bg-red-700 active:scale-95 text-white font-bold text-base px-8 py-4 rounded-full shadow-lg transition-all">
          🚨 DARURAT
        </button>
      </div>

    </div>

    <PaymentModal
      v-if="selectedBill"
      :bill="selectedBill"
      @close="selectedBill = null"
      @success="onPaySuccess"/>

    <EmergencyModal
      v-if="showEmergency"
      @close="showEmergency = false"/>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PaymentModal from '@/Components/PaymentModal.vue'
import EmergencyModal from '@/Components/EmergencyModal.vue'
import { useAuthStore } from '@/stores/auth'
import axios from 'axios'

const authStore      = useAuthStore()
const loadingBills   = ref(false)
const loadingPayments = ref(false)
const unpaidBills    = ref([])
const recentPayments = ref([])
const recentComplaints = ref([])
const selectedBill   = ref(null)
const showEmergency  = ref(false)

// Computed stats
const totalOutstanding = computed(() =>
  unpaidBills.value.reduce((sum, b) => sum + Number(b.final_amount ?? 0), 0)
)
const activeComplaints = computed(() =>
  recentComplaints.value.filter(c => ['open','in_progress'].includes(c.status)).length
)
const pendingPayments = computed(() =>
  recentPayments.value.filter(p => p.status === 'pending').length
)

// Formatters
const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const formatDate     = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const monthNames     = ['','Januari','Februari','Maret','April','Mei','Juni',
  'Juli','Agustus','September','Oktober','November','Desember']
const monthName  = (m) => monthNames[m] ?? m
const typeIcon   = (t) => ({ air:'💧', kebersihan:'🧹', keamanan:'🔒' })[t] ?? '📄'
const typeColor  = (t) => ({ air:'bg-blue-50', kebersihan:'bg-green-50', keamanan:'bg-orange-50' })[t] ?? 'bg-gray-50'
const methodIcon = (m) => ({ transfer:'🏦', qris:'📱', cash:'💵', midtrans:'💳' })[m] ?? '💳'
const categoryIcon = (c) => ({ kebersihan:'🧹', keamanan:'🔒', fasilitas:'🏗️', tagihan:'💰', lainnya:'📝' })[c] ?? '📝'

const statusClass = (s) => ({
  unpaid:  'bg-yellow-100 text-yellow-700',
  paid:    'bg-green-100 text-green-700',
  overdue: 'bg-red-100 text-red-700',
  waived:  'bg-gray-100 text-gray-500',
})[s] ?? 'bg-gray-100 text-gray-500'

const statusLabel = (s) => ({
  unpaid:'Belum Bayar', paid:'Lunas', overdue:'Terlambat', waived:'Dibebaskan'
})[s] ?? s

const payStatusClass = (s) => ({
  pending:   'bg-yellow-100 text-yellow-700',
  confirmed: 'bg-green-100 text-green-700',
  rejected:  'bg-red-100 text-red-700',
})[s] ?? 'bg-gray-100 text-gray-500'

const complaintStatusClass = (s) => ({
  open:        'bg-yellow-100 text-yellow-700',
  in_progress: 'bg-blue-100 text-blue-700',
  resolved:    'bg-green-100 text-green-700',
  closed:      'bg-gray-100 text-gray-500',
})[s] ?? ''

const complaintStatusLabel = (s) => ({
  open:'Open', in_progress:'Diproses', resolved:'Selesai', closed:'Ditutup'
})[s] ?? s

// Load data
const loadBills = async () => {
  loadingBills.value = true
  try {
    const { data } = await axios.get('/api/bills', {
      params: { status: 'unpaid', per_page: 10 }
    })
    // Handle both paginated and plain array response
    unpaidBills.value = data.data ?? data ?? []

    // Juga ambil overdue
    const { data: overdueData } = await axios.get('/api/bills', {
      params: { status: 'overdue', per_page: 10 }
    })
    const overdueList = overdueData.data ?? overdueData ?? []

    // Gabungkan, hindari duplikat
    const ids = new Set(unpaidBills.value.map(b => b.id))
    overdueList.forEach(b => { if (!ids.has(b.id)) unpaidBills.value.push(b) })

  } catch (e) {
    console.error('Error loading bills:', e)
    unpaidBills.value = []
  } finally {
    loadingBills.value = false
  }
}

const loadPayments = async () => {
  loadingPayments.value = true
  try {
    const { data } = await axios.get('/api/payments', { params: { per_page: 5 } })
    recentPayments.value = data.data ?? data ?? []
  } catch (e) {
    console.error('Error loading payments:', e)
    recentPayments.value = []
  } finally {
    loadingPayments.value = false
  }
}

const loadComplaints = async () => {
  try {
    const { data } = await axios.get('/api/complaints', { params: { per_page: 3 } })
    recentComplaints.value = data.data ?? data ?? []
  } catch (e) {
    console.error('Error loading complaints:', e)
    recentComplaints.value = []
  }
}

const onPaySuccess = () => {
  selectedBill.value = null
  loadBills()
  loadPayments()
}

onMounted(async () => {
  await Promise.all([loadBills(), loadPayments(), loadComplaints()])
})
</script>