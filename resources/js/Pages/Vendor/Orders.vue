<template>
  <AppLayout title="Kelola Pesanan">
    <div class="space-y-4">

      <!-- Alert kalau belum ada vendor profile -->
      <div v-if="!vendorId && !loadingVendor"
        class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 flex items-start gap-3">
        <span class="text-2xl flex-shrink-0">⚠️</span>
        <div>
          <p class="font-medium text-yellow-800">Profil vendor belum lengkap</p>
          <p class="text-sm text-yellow-700 mt-0.5">
            Akun Anda belum terhubung ke data vendor. Hubungi pengurus untuk menghubungkan akun.
          </p>
          <button @click="window.location.href='/vendor/profile'"
            class="mt-2 text-xs text-yellow-700 border border-yellow-300 px-3 py-1.5 rounded-lg hover:bg-yellow-100">
            Lengkapi Profil →
          </button>
        </div>
      </div>

      <!-- Stats -->
      <div v-if="vendorId" class="grid grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-yellow-500">{{ countByStatus('pending') }}</p>
          <p class="text-xs text-gray-500 mt-1">Menunggu</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-blue-600">{{ countByStatus('accepted') + countByStatus('in_progress') }}</p>
          <p class="text-xs text-gray-500 mt-1">Dikerjakan</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ countByStatus('completed') }}</p>
          <p class="text-xs text-gray-500 mt-1">Selesai</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-gray-700">{{ allOrders.length }}</p>
          <p class="text-xs text-gray-500 mt-1">Total</p>
        </div>
      </div>

      <!-- Filter tabs -->
      <div v-if="vendorId" class="bg-white rounded-xl border overflow-hidden">
        <div class="flex border-b overflow-x-auto">
          <button v-for="tab in tabs" :key="tab.value"
            @click="activeTab = tab.value"
            :class="activeTab === tab.value
              ? 'border-b-2 border-purple-600 text-purple-600 bg-purple-50'
              : 'text-gray-500 hover:text-gray-700'"
            class="flex-shrink-0 px-4 py-3 text-sm font-medium transition-colors flex items-center gap-1.5">
            {{ tab.icon }} {{ tab.label }}
            <span v-if="tab.value === 'pending' && countByStatus('pending') > 0"
              class="bg-red-500 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center">
              {{ countByStatus('pending') }}
            </span>
          </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="p-8 text-center">
          <div class="inline-block w-6 h-6 border-2 border-purple-600 border-t-transparent rounded-full animate-spin mb-2"/>
          <p class="text-gray-400 text-sm">Memuat pesanan...</p>
        </div>

        <!-- Empty -->
        <div v-else-if="filteredOrders.length === 0" class="p-10 text-center">
          <p class="text-4xl mb-2">📭</p>
          <p class="text-gray-500 text-sm font-medium">
            Tidak ada pesanan {{ activeTab !== 'all' ? tabLabel(activeTab) : '' }}
          </p>
          <p class="text-xs text-gray-400 mt-1">
            {{ activeTab === 'pending' ? 'Pesanan baru dari warga akan muncul di sini' : '' }}
          </p>
        </div>

        <!-- List -->
        <div v-else class="divide-y">
          <div v-for="o in filteredOrders" :key="o.id" class="p-4">
            <div class="flex items-start gap-4">
              <!-- Avatar warga -->
              <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center flex-shrink-0">
                <span class="text-purple-700 font-bold">
                  {{ o.user?.name?.charAt(0)?.toUpperCase() ?? '?' }}
                </span>
              </div>

              <!-- Info -->
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <p class="font-semibold text-gray-800">{{ o.user?.name ?? 'Warga' }}</p>
                    <p class="text-xs text-gray-500">
                      Blok {{ o.user?.block_number ?? '-' }} / {{ o.user?.house_number ?? '-' }}
                    </p>
                    <p class="text-xs text-gray-400">
                      📞 {{ o.user?.phone ?? '-' }}
                    </p>
                  </div>
                  <span :class="orderStatusClass(o.status)"
                    class="text-xs px-2 py-1 rounded-full flex-shrink-0 font-medium capitalize">
                    {{ orderStatusLabel(o.status) }}
                  </span>
                </div>

                <!-- Deskripsi pesanan -->
                <div class="mt-2 p-3 bg-gray-50 rounded-xl">
                  <p class="text-sm text-gray-700 leading-relaxed">{{ o.description }}</p>
                </div>

                <!-- Meta info -->
                <div class="flex flex-wrap gap-3 mt-2 text-xs text-gray-400">
                  <span>📅 Dipesan: {{ formatDateTime(o.created_at) }}</span>
                  <span v-if="o.schedule_at" class="text-blue-600 font-medium">
                    🕐 Jadwal: {{ formatDateTime(o.schedule_at) }}
                  </span>
                </div>

                <p v-if="o.notes" class="text-xs text-gray-500 mt-1 italic">
                  💬 "{{ o.notes }}"
                </p>

                <!-- Actions -->
                <div class="flex gap-2 mt-3 flex-wrap">
                  <template v-if="o.status === 'pending'">
                    <button @click="updateStatus(o, 'accepted')"
                      :disabled="processing === o.id"
                      class="bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white text-xs px-4 py-2 rounded-lg flex items-center gap-1 transition-colors">
                      ✓ Terima Pesanan
                    </button>
                    <button @click="openReject(o)"
                      :disabled="processing === o.id"
                      class="border border-red-200 text-red-600 text-xs px-4 py-2 rounded-lg hover:bg-red-50 transition-colors">
                      ✕ Tolak
                    </button>
                  </template>

                  <template v-else-if="o.status === 'accepted'">
                    <button @click="updateStatus(o, 'in_progress')"
                      :disabled="processing === o.id"
                      class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs px-4 py-2 rounded-lg flex items-center gap-1 transition-colors">
                      🔧 Mulai Kerjakan
                    </button>
                  </template>

                  <template v-else-if="o.status === 'in_progress'">
                    <button @click="openComplete(o)"
                      :disabled="processing === o.id"
                      class="bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white text-xs px-4 py-2 rounded-lg flex items-center gap-1 transition-colors">
                      ✅ Tandai Selesai
                    </button>
                  </template>

                  <!-- Kontak warga -->
                  <a v-if="o.user?.phone" :href="`tel:${o.user?.phone}`"
                    class="border border-gray-200 text-gray-600 text-xs px-3 py-2 rounded-lg hover:bg-gray-50 flex items-center gap-1">
                    📞 Hubungi
                  </a>
                  <a v-if="o.user?.whatsapp_number"
                    :href="`https://wa.me/62${o.user?.whatsapp_number?.replace(/^0/,'')}`"
                    target="_blank"
                    class="border border-green-200 text-green-700 text-xs px-3 py-2 rounded-lg hover:bg-green-50 flex items-center gap-1">
                    💬 WA
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Refresh bar -->
        <div class="p-3 border-t flex justify-between items-center bg-gray-50">
          <p class="text-xs text-gray-400">
            {{ allOrders.length }} total pesanan · {{ lastRefresh }}
          </p>
          <button @click="load" :disabled="loading"
            class="text-xs text-purple-600 hover:underline disabled:opacity-50">
            🔄 Refresh
          </button>
        </div>
      </div>

    </div>

    <!-- Reject Modal -->
    <div v-if="rejectTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="font-semibold text-gray-800 mb-1">Tolak Pesanan</h3>
        <p class="text-sm text-gray-500 mb-3">{{ rejectTarget.user?.name }}</p>
        <label class="block text-sm font-medium text-gray-700 mb-1">Alasan Penolakan</label>
        <textarea v-model="rejectNotes" rows="3"
          placeholder="Jelaskan alasan penolakan..."
          class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-red-500 focus:outline-none"/>
        <div class="flex gap-2 mt-4">
          <button @click="rejectTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm">Batal</button>
          <button @click="doReject"
            class="flex-1 bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-xl text-sm font-medium">
            Tolak
          </button>
        </div>
      </div>
    </div>

    <!-- Complete Modal -->
    <div v-if="completeTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="font-semibold text-gray-800 mb-1">Tandai Pesanan Selesai</h3>
        <p class="text-sm text-gray-500 mb-3">{{ completeTarget.user?.name }}</p>
        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan Penyelesaian</label>
        <textarea v-model="completeNotes" rows="3"
          placeholder="Ringkasan pekerjaan yang sudah dilakukan..."
          class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-green-500 focus:outline-none"/>
        <div class="flex gap-2 mt-4">
          <button @click="completeTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm">Batal</button>
          <button @click="doComplete"
            class="flex-1 bg-green-600 hover:bg-green-700 text-white py-2.5 rounded-xl text-sm font-medium">
            Selesaikan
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

const toast          = useToast()
const allOrders      = ref([])
const loading        = ref(false)
const loadingVendor  = ref(true)
const processing     = ref(null)
const activeTab      = ref('pending')
const vendorId       = ref(null)
const lastRefresh    = ref('-')
const rejectTarget   = ref(null)
const rejectNotes    = ref('')
const completeTarget = ref(null)
const completeNotes  = ref('')
let refreshInterval  = null

const tabs = [
  { value: 'all',         icon: '📋', label: 'Semua' },
  { value: 'pending',     icon: '⏳', label: 'Pending' },
  { value: 'accepted',    icon: '✓',  label: 'Diterima' },
  { value: 'in_progress', icon: '🔧', label: 'Dikerjakan' },
  { value: 'completed',   icon: '✅', label: 'Selesai' },
  { value: 'cancelled',   icon: '✕',  label: 'Dibatalkan' },
]

const tabLabel     = (v) => tabs.find(t => t.value === v)?.label ?? v
const countByStatus = (s) => allOrders.value.filter(o => o.status === s).length

const filteredOrders = computed(() =>
  activeTab.value === 'all'
    ? allOrders.value
    : allOrders.value.filter(o => o.status === activeTab.value)
)

const formatDateTime = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'

const orderStatusClass = (s) => ({
  pending:     'bg-yellow-100 text-yellow-700',
  accepted:    'bg-blue-100 text-blue-700',
  in_progress: 'bg-orange-100 text-orange-700',
  completed:   'bg-green-100 text-green-700',
  cancelled:   'bg-red-100 text-red-700',
})[s] ?? 'bg-gray-100 text-gray-600'

const orderStatusLabel = (s) => ({
  pending:     'Menunggu',
  accepted:    'Diterima',
  in_progress: 'Dikerjakan',
  completed:   'Selesai',
  cancelled:   'Dibatalkan',
})[s] ?? s

// Load vendor profile dulu untuk dapat vendor_id
const loadProfile = async () => {
  loadingVendor.value = true
  try {
    const { data } = await axios.get('/api/vendor/profile')
    vendorId.value = data.id ?? null
  } catch (e) {
    console.error('Gagal load vendor profile:', e)
    vendorId.value = null
  } finally {
    loadingVendor.value = false
  }
}

const load = async () => {
  if (!vendorId.value) return
  loading.value = true
  try {
    const { data } = await axios.get('/api/vendor-orders/my-vendor')
    allOrders.value = data.data ?? []
    lastRefresh.value = new Date().toLocaleTimeString('id-ID')
  } catch (e) {
    console.error('Gagal load orders:', e)
    toast.error('Gagal memuat pesanan')
  } finally {
    loading.value = false
  }
}

const updateStatus = async (order, status) => {
  processing.value = order.id
  try {
    await axios.patch(`/api/vendor-orders/${order.id}/status`, { status })
    order.status = status
    toast.success(`Pesanan berhasil ${orderStatusLabel(status).toLowerCase()}`)
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal update status')
  } finally {
    processing.value = null
  }
}

const openReject = (o) => { rejectTarget.value = o; rejectNotes.value = '' }
const doReject = async () => {
  if (!rejectTarget.value) return
  processing.value = rejectTarget.value.id
  try {
    await axios.patch(`/api/vendor-orders/${rejectTarget.value.id}/status`, {
      status: 'cancelled',
      notes:  rejectNotes.value,
    })
    rejectTarget.value.status = 'cancelled'
    rejectTarget.value.notes  = rejectNotes.value
    rejectTarget.value = null
    toast.warning('Pesanan ditolak')
  } catch { toast.error('Gagal menolak pesanan') }
  finally { processing.value = null }
}

const openComplete = (o) => { completeTarget.value = o; completeNotes.value = '' }
const doComplete = async () => {
  if (!completeTarget.value) return
  processing.value = completeTarget.value.id
  try {
    await axios.patch(`/api/vendor-orders/${completeTarget.value.id}/status`, {
      status: 'completed',
      notes:  completeNotes.value,
    })
    completeTarget.value.status = 'completed'
    completeTarget.value = null
    toast.success('Pesanan ditandai selesai!')
  } catch { toast.error('Gagal menyelesaikan pesanan') }
  finally { processing.value = null }
}

onMounted(async () => {
  await loadProfile()
  await load()
  // Auto refresh tiap 30 detik
  refreshInterval = setInterval(load, 30000)
})

onUnmounted(() => {
  if (refreshInterval) clearInterval(refreshInterval)
})
</script>