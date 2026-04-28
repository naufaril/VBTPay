<template>
  <AppLayout title="Riwayat Pembayaran">
    <div class="space-y-4">
      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex flex-wrap gap-3">
        <select v-model="filters.status" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Status</option>
          <option value="pending">Pending</option>
          <option value="confirmed">Dikonfirmasi</option>
          <option value="rejected">Ditolak</option>
        </select>
        <select v-model="filters.year" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option v-for="y in [2024,2025,2026]" :key="y" :value="y">{{ y }}</option>
        </select>
      </div>

      <!-- Summary -->
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-xl font-bold text-green-600">{{ formatCurrency(totalConfirmed) }}</p>
          <p class="text-xs text-gray-500 mt-1">Total Terbayar</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-xl font-bold text-yellow-600">{{ pendingCount }}</p>
          <p class="text-xs text-gray-500 mt-1">Menunggu Konfirmasi</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-xl font-bold text-gray-700">{{ payments.length }}</p>
          <p class="text-xs text-gray-500 mt-1">Total Transaksi</p>
        </div>
      </div>

      <!-- List -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">Memuat...</div>
        <div v-else-if="payments.length === 0" class="p-10 text-center">
          <p class="text-4xl mb-2">📭</p>
          <p class="text-gray-400 text-sm">Belum ada riwayat pembayaran</p>
        </div>
        <div v-else class="divide-y">
          <div v-for="p in payments" :key="p.id"
            class="p-4 flex items-center gap-4 hover:bg-gray-50 transition-colors">
            <div :class="statusBg(p.status)"
              class="w-12 h-12 rounded-xl flex items-center justify-center text-xl flex-shrink-0">
              {{ methodIcon(p.method) }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="font-medium text-gray-800 text-sm capitalize">
                Iuran {{ p.bill?.type }}
              </p>
              <p class="text-xs text-gray-500">
                {{ monthName(p.bill?.billing_month) }} {{ p.bill?.billing_year }}
                · {{ p.method }}
              </p>
              <p class="text-xs text-gray-400 mt-0.5">{{ formatDate(p.paid_at) }}</p>
            </div>
            <div class="text-right flex-shrink-0">
              <p class="font-bold text-gray-900">{{ formatCurrency(p.amount) }}</p>
              <span :class="statusClass(p.status)"
                class="text-xs px-2 py-0.5 rounded-full inline-block mt-0.5">
                {{ statusLabel(p.status) }}
              </span>
            </div>
            <!-- Actions -->
            <div class="flex flex-col gap-1 flex-shrink-0">
              <button @click="openDetail(p)"
                class="text-blue-600 hover:text-blue-800 text-xs border border-blue-200 px-2 py-1 rounded-lg hover:bg-blue-50">
                Detail
              </button>
              <button v-if="p.status === 'confirmed'"
                @click="downloadReceipt(p)"
                class="text-green-600 hover:text-green-800 text-xs border border-green-200 px-2 py-1 rounded-lg hover:bg-green-50">
                🧾 Kwitansi
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="selected"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">Detail Pembayaran</h2>
          <button @click="selected = null" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <!-- Status -->
          <div :class="statusBg(selected.status)" class="rounded-xl p-4 text-center">
            <p class="text-3xl mb-1">{{ statusIcon(selected.status) }}</p>
            <p class="font-semibold text-gray-800">{{ statusLabel(selected.status) }}</p>
            <p v-if="selected.status === 'pending'" class="text-xs text-gray-500 mt-0.5">
              Menunggu konfirmasi bendahara
            </p>
            <p v-if="selected.status === 'confirmed'" class="text-xs text-green-600 mt-0.5">
              Dikonfirmasi {{ formatDate(selected.validated_at) }}
            </p>
            <p v-if="selected.status === 'rejected'" class="text-xs text-red-600 mt-0.5">
              Ditolak: {{ selected.notes }}
            </p>
          </div>

          <!-- Info -->
          <div class="grid grid-cols-2 gap-3 text-sm">
            <div>
              <p class="text-xs text-gray-400">Jenis Tagihan</p>
              <p class="font-medium text-gray-800 capitalize">{{ selected.bill?.type }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Periode</p>
              <p class="font-medium text-gray-800">
                {{ monthName(selected.bill?.billing_month) }} {{ selected.bill?.billing_year }}
              </p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Metode</p>
              <p class="font-medium text-gray-800 capitalize">{{ selected.method }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Tanggal Bayar</p>
              <p class="font-medium text-gray-800">{{ formatDate(selected.paid_at) }}</p>
            </div>
            <div class="col-span-2">
              <p class="text-xs text-gray-400">Jumlah</p>
              <p class="text-xl font-bold text-blue-600">{{ formatCurrency(selected.amount) }}</p>
            </div>
          </div>

          <!-- Bukti Pembayaran -->
          <div v-if="selected.proof_image">
            <p class="text-xs text-gray-400 mb-2 font-medium">Bukti Pembayaran</p>
            <div class="relative">
              <img
                :src="`/storage/${selected.proof_image}`"
                class="w-full rounded-xl border object-cover max-h-56 cursor-pointer hover:opacity-90 transition-opacity"
                @click="previewImg = `/storage/${selected.proof_image}`"
                @error="imgError = true"
                alt="Bukti Pembayaran"/>
              <div v-if="imgError"
                class="w-full h-32 bg-gray-100 rounded-xl flex items-center justify-center text-gray-400 text-sm">
                <div class="text-center">
                  <p class="text-2xl mb-1">🖼️</p>
                  <p>Gambar tidak tersedia</p>
                  <p class="text-xs mt-1">{{ `/storage/${selected.proof_image}` }}</p>
                </div>
              </div>
              <button @click="previewImg = `/storage/${selected.proof_image}`"
                class="absolute bottom-2 right-2 bg-black/50 text-white text-xs px-2 py-1 rounded-lg hover:bg-black/70">
                🔍 Perbesar
              </button>
            </div>
          </div>
          <div v-else class="bg-gray-50 rounded-xl p-4 text-center text-gray-400 text-sm">
            <p class="text-2xl mb-1">📎</p>
            <p>Tidak ada bukti pembayaran</p>
          </div>

          <!-- Tombol Kwitansi -->
          <div v-if="selected.status === 'confirmed'" class="space-y-2">
            <button @click="downloadReceipt(selected)"
              class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2">
              📥 Download Kwitansi PDF
            </button>
            <button @click="previewReceipt(selected)"
              class="w-full border border-green-200 text-green-700 py-2.5 rounded-xl text-sm hover:bg-green-50 flex items-center justify-center gap-2">
              👁️ Preview Kwitansi
            </button>
          </div>

          <!-- Retry jika ditolak -->
          <button v-if="selected.status === 'rejected'"
            @click="retryPayment(selected)"
            class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl text-sm font-medium">
            🔄 Bayar Ulang
          </button>
        </div>
      </div>
    </div>

    <!-- Image preview fullscreen -->
    <div v-if="previewImg" @click="previewImg = null"
      class="fixed inset-0 bg-black/90 flex items-center justify-center z-[60] p-4 cursor-zoom-out">
      <div class="relative max-w-full max-h-full">
        <img :src="previewImg"
          class="max-w-full max-h-screen rounded-xl object-contain shadow-2xl"
          alt="Bukti Pembayaran"/>
        <button @click.stop="previewImg = null"
          class="absolute top-2 right-2 bg-white/20 hover:bg-white/40 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm backdrop-blur-sm">
          ✕
        </button>
        <p class="text-center text-white/60 text-xs mt-2">Klik di mana saja untuk menutup</p>
      </div>
    </div>

    <PaymentModal v-if="retryBill" :bill="retryBill"
      @close="retryBill = null"
      @success="() => { retryBill = null; selected = null; load() }"/>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import PaymentModal from '@/Components/PaymentModal.vue'
import axios from 'axios'

const payments   = ref([])
const loading    = ref(false)
const selected   = ref(null)
const previewImg = ref(null)
const retryBill  = ref(null)
const imgError   = ref(false)
const filters    = ref({ status: '', year: new Date().getFullYear() })

const monthNames = ['','Januari','Februari','Maret','April','Mei','Juni',
  'Juli','Agustus','September','Oktober','November','Desember']

const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const formatDate = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'
const monthName  = (m) => monthNames[m] ?? m
const methodIcon = (m) => ({ transfer:'🏦', qris:'📱', cash:'💵', midtrans:'💳' })[m] ?? '💳'
const statusIcon = (s) => ({ pending:'⏳', confirmed:'✅', rejected:'❌' })[s] ?? '💳'
const statusBg   = (s) => ({ pending:'bg-yellow-50', confirmed:'bg-green-50', rejected:'bg-red-50' })[s] ?? 'bg-gray-50'
const statusClass = (s) => ({ pending:'bg-yellow-100 text-yellow-700', confirmed:'bg-green-100 text-green-700', rejected:'bg-red-100 text-red-700' })[s] ?? ''
const statusLabel = (s) => ({ pending:'Pending', confirmed:'Dikonfirmasi', rejected:'Ditolak' })[s] ?? s

const totalConfirmed = computed(() =>
  payments.value.filter(p => p.status === 'confirmed')
    .reduce((s, p) => s + Number(p.amount), 0)
)
const pendingCount = computed(() =>
  payments.value.filter(p => p.status === 'pending').length
)

const load = async () => {
  loading.value = true
  try {
    const params = {}
    if (filters.value.status) params.status = filters.value.status
    if (filters.value.year)   params.year   = filters.value.year
    const { data } = await axios.get('/api/payments', { params })
    payments.value = data.data ?? []
  } finally { loading.value = false }
}

const openDetail = (p) => {
  imgError.value = false
  selected.value = p
}

const downloadReceipt = (payment) => {
  const token = localStorage.getItem('vbtpay_token')
  const url   = `/receipts/${payment.id}/download`
  // Buka di tab baru dengan token di header tidak bisa langsung
  // Gunakan anchor dengan query token
  window.open(`${url}?token=${token}`, '_blank')
}

const previewReceipt = (payment) => {
  const token = localStorage.getItem('vbtpay_token')
  window.open(`/receipts/${payment.id}/preview?token=${token}`, '_blank')
}

const retryPayment = async (payment) => {
  try {
    const { data } = await axios.get(`/api/bills/${payment.bill_id}`)
    retryBill.value = data
    selected.value  = null
  } catch {}
}

onMounted(load)
</script>