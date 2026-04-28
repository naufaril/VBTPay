<template>
  <AppLayout title="Validasi Pembayaran">
    <div class="space-y-4">
      <!-- Stats bar -->
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-yellow-500">{{ stats.pending }}</p>
          <p class="text-xs text-gray-500 mt-1">Menunggu Validasi</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ stats.confirmed_today }}</p>
          <p class="text-xs text-gray-500 mt-1">Dikonfirmasi Hari Ini</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-lg font-bold text-blue-600">{{ formatCurrency(stats.total_today) }}</p>
          <p class="text-xs text-gray-500 mt-1">Terkumpul Hari Ini</p>
        </div>
      </div>

      <!-- Filter tabs -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="flex border-b">
          <button v-for="tab in tabList" :key="tab.value"
            @click="activeTab = tab.value"
            :class="activeTab === tab.value
              ? 'border-b-2 border-blue-600 text-blue-600 bg-blue-50'
              : 'text-gray-500 hover:text-gray-700'"
            class="flex-1 px-4 py-3 text-sm font-medium transition-colors flex items-center justify-center gap-1.5">
            {{ tab.label }}
            <span v-if="countByStatus(tab.value) > 0"
              class="bg-red-500 text-white text-xs w-5 h-5 rounded-full inline-flex items-center justify-center">
              {{ countByStatus(tab.value) }}
            </span>
          </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="p-8 text-center">
          <div class="inline-block w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full animate-spin mb-2"/>
          <p class="text-gray-400 text-sm">Memuat data pembayaran...</p>
        </div>

        <!-- Empty -->
        <div v-else-if="filteredPayments.length === 0" class="p-10 text-center">
          <p class="text-4xl mb-2">
            {{ activeTab === 'pending' ? '✅' : '📭' }}
          </p>
          <p class="text-gray-500 font-medium text-sm">
            {{ activeTab === 'pending'
              ? 'Semua pembayaran sudah divalidasi'
              : `Tidak ada pembayaran ${activeTab}` }}
          </p>
          <p v-if="activeTab === 'pending' && allPayments.length === 0"
            class="text-xs text-gray-400 mt-1">
            Belum ada warga yang mengirim pembayaran
          </p>
        </div>

        <!-- List -->
        <div v-else class="divide-y">
          <div v-for="p in filteredPayments" :key="p.id" class="p-4">
            <div class="flex gap-3">
              <!-- Bukti -->
              <div class="flex-shrink-0">
                <img v-if="p.proof_image"
                  :src="`/storage/${p.proof_image}`"
                  @click="previewImg = `/storage/${p.proof_image}`"
                  @error="(e) => e.target.style.display='none'"
                  class="w-16 h-16 rounded-xl object-cover cursor-pointer hover:opacity-80 border shadow-sm"/>
                <div v-else
                  class="w-16 h-16 bg-gray-100 rounded-xl flex items-center justify-center text-2xl">
                  {{ methodIcon(p.method) }}
                </div>
              </div>

              <!-- Info -->
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="font-semibold text-gray-800">{{ p.user?.name ?? 'Tidak diketahui' }}</p>
                    <p class="text-xs text-gray-500">
                      Blok {{ p.user?.block_number ?? '-' }} / {{ p.user?.house_number ?? '-' }}
                    </p>
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                      <span class="bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded-full capitalize">
                        {{ p.bill?.type ?? '-' }}
                      </span>
                      <span class="bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded-full">
                        {{ monthName(p.bill?.billing_month) }} {{ p.bill?.billing_year }}
                      </span>
                      <span class="bg-blue-50 text-blue-700 text-xs px-2 py-0.5 rounded-full capitalize">
                        {{ p.method }}
                      </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">{{ formatDateTime(p.paid_at) }}</p>
                    <p v-if="p.notes" class="text-xs text-gray-500 mt-0.5 italic">
                      "{{ p.notes }}"
                    </p>
                  </div>
                  <div class="text-right flex-shrink-0">
                    <p class="text-lg font-bold text-gray-900">{{ formatCurrency(p.amount) }}</p>
                    <span :class="statusClass(p.status)"
                      class="text-xs px-2 py-0.5 rounded-full inline-block mt-0.5">
                      {{ statusLabel(p.status) }}
                    </span>
                  </div>
                </div>

                <!-- Actions -->
                <div v-if="p.status === 'pending'" class="flex gap-2 mt-3">
                  <button @click="confirm(p)" :disabled="processing === p.id"
                    class="bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white text-xs px-4 py-2 rounded-lg transition-colors flex items-center gap-1">
                    <span v-if="processing === p.id" class="animate-spin">⏳</span>
                    <span v-else>✓</span>
                    Konfirmasi
                  </button>
                  <button @click="openReject(p)" :disabled="processing === p.id"
                    class="border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs px-4 py-2 rounded-lg transition-colors flex items-center gap-1">
                    ✕ Tolak
                  </button>
                  <button @click="previewImg = `/storage/${p.proof_image}`"
                    v-if="p.proof_image"
                    class="border border-gray-200 text-gray-600 text-xs px-3 py-2 rounded-lg hover:bg-gray-50">
                    🔍 Lihat Bukti
                  </button>
                </div>

                <div v-else-if="p.status === 'confirmed'" class="mt-2 flex items-center gap-3">
                  <p class="text-xs text-green-600">
                    ✓ Dikonfirmasi oleh {{ p.validator?.name ?? 'Bendahara' }}
                    · {{ formatDateTime(p.validated_at) }}
                  </p>
                  <button @click="downloadReceipt(p)"
                    class="text-xs border border-green-200 text-green-700 px-2 py-1 rounded-lg hover:bg-green-50">
                    🧾 Kwitansi
                  </button>
                </div>

                <div v-else-if="p.status === 'rejected'" class="mt-2">
                  <p class="text-xs text-red-500">
                    ✕ Ditolak · {{ p.notes ?? 'Tanpa keterangan' }}
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Refresh button -->
        <div class="p-3 border-t flex justify-between items-center bg-gray-50">
          <p class="text-xs text-gray-400">
            {{ allPayments.length }} total · terakhir diperbarui {{ lastRefresh }}
          </p>
          <button @click="load()" :disabled="loading"
            class="text-xs text-blue-600 hover:underline disabled:opacity-50 flex items-center gap-1">
            🔄 Refresh
          </button>
        </div>
      </div>
    </div>

    <!-- Preview gambar -->
    <div v-if="previewImg" @click="previewImg = null"
      class="fixed inset-0 bg-black/85 flex items-center justify-center z-50 p-4 cursor-zoom-out">
      <img :src="previewImg"
        class="max-w-full max-h-full rounded-2xl object-contain shadow-2xl"/>
      <button @click.stop="previewImg = null"
        class="absolute top-4 right-4 text-white bg-black/50 rounded-full w-8 h-8 flex items-center justify-center">✕</button>
    </div>

    <!-- Reject modal -->
    <div v-if="rejectTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="font-semibold text-gray-800 mb-1">Tolak Pembayaran</h3>
        <p class="text-sm text-gray-500 mb-3">
          {{ rejectTarget.user?.name }} — {{ formatCurrency(rejectTarget.amount) }}
        </p>
        <label class="block text-sm font-medium text-gray-700 mb-1">Alasan Penolakan</label>
        <textarea v-model="rejectNotes" rows="3"
          placeholder="Jelaskan alasan (bukti tidak jelas, nominal tidak sesuai, dll)..."
          class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-red-500 focus:outline-none"/>
        <div class="flex gap-2 mt-4">
          <button @click="rejectTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm text-gray-600 hover:bg-gray-50">
            Batal
          </button>
          <button @click="reject"
            class="flex-1 bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-xl text-sm font-medium">
            Tolak Pembayaran
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast        = useToast()
const allPayments  = ref([])
const loading      = ref(false)
const processing   = ref(null)
const previewImg   = ref(null)
const rejectTarget = ref(null)
const rejectNotes  = ref('')
const activeTab    = ref('pending')
const lastRefresh  = ref('-')
const stats = ref({ pending: 0, confirmed_today: 0, total_today: 0 })
let autoRefreshInterval = null

const monthNames     = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']
const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const formatDateTime = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'
const monthName      = (m) => monthNames[m] ?? m
const methodIcon     = (m) => ({ transfer:'🏦', qris:'📱', cash:'💵', midtrans:'💳' })[m] ?? '💳'
const statusClass    = (s) => ({ pending:'bg-yellow-100 text-yellow-700', confirmed:'bg-green-100 text-green-700', rejected:'bg-red-100 text-red-700' })[s] ?? ''
const statusLabel    = (s) => ({ pending:'Pending', confirmed:'Dikonfirmasi', rejected:'Ditolak' })[s] ?? s

const tabList = [
  { value: 'pending',   label: 'Pending' },
  { value: 'confirmed', label: 'Dikonfirmasi' },
  { value: 'rejected',  label: 'Ditolak' },
]

const filteredPayments = computed(() =>
  allPayments.value.filter(p => p.status === activeTab.value)
)

const countByStatus = (status) =>
  status === 'pending'
    ? allPayments.value.filter(p => p.status === 'pending').length
    : 0

const load = async () => {
  loading.value = true
  try {
    // Ambil semua payment tanpa filter status
    const { data } = await axios.get('/api/payments', {
      params: { per_page: 200 }
    })

    const list = data.data ?? data ?? []
    allPayments.value = list

    // Hitung stats
    const today = new Date().toDateString()

    stats.value.pending = list.filter(p => p.status === 'pending').length

    const todayConfirmed = list.filter(p =>
      p.status === 'confirmed' &&
      p.validated_at &&
      new Date(p.validated_at).toDateString() === today
    )
    stats.value.confirmed_today = todayConfirmed.length
    stats.value.total_today     = todayConfirmed.reduce((sum, p) => sum + Number(p.amount ?? 0), 0)

    lastRefresh.value = new Date().toLocaleTimeString('id-ID')

  } catch (e) {
    console.error('Error load payments:', e)
    toast.error('Gagal memuat data pembayaran')
  } finally {
    loading.value = false
  }
}

const confirm = async (p) => {
  processing.value = p.id
  try {
    await axios.patch(`/api/payments/${p.id}/validate`, { action: 'confirm' })
    // Update lokal
    const found = allPayments.value.find(x => x.id === p.id)
    if (found) {
      found.status       = 'confirmed'
      found.validated_at = new Date().toISOString()
    }
    // Update stats
    stats.value.pending = Math.max(0, stats.value.pending - 1)
    stats.value.confirmed_today++
    stats.value.total_today += Number(p.amount ?? 0)
    toast.success('Pembayaran berhasil dikonfirmasi')
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal mengkonfirmasi')
  } finally {
    processing.value = null
  }
}

const openReject = (p) => {
  rejectTarget.value = p
  rejectNotes.value  = ''
}

const reject = async () => {
  if (!rejectTarget.value) return
  const target = rejectTarget.value
  processing.value = target.id
  try {
    await axios.patch(`/api/payments/${target.id}/validate`, {
      action: 'reject',
      notes:  rejectNotes.value,
    })
    // Update lokal
    const found = allPayments.value.find(x => x.id === target.id)
    if (found) {
      found.status = 'rejected'
      found.notes  = rejectNotes.value
    }
    stats.value.pending = Math.max(0, stats.value.pending - 1)
    rejectTarget.value  = null
    toast.warning('Pembayaran ditolak')
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal menolak')
  } finally {
    processing.value = null
  }
}

const downloadReceipt = (payment) => {
  const token = localStorage.getItem('vbtpay_token')
  window.open(`/receipts/${payment.id}/download?token=${token}`, '_blank')
}

onMounted(() => {
  load()
  // Auto refresh tiap 30 detik untuk lihat pembayaran baru
  autoRefreshInterval = setInterval(load, 30000)
})

onUnmounted(() => {
  if (autoRefreshInterval) clearInterval(autoRefreshInterval)
})
</script>