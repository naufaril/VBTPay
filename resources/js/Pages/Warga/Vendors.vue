<template>
  <AppLayout title="Layanan Vendor">
    <div class="space-y-4">

      <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl p-5 text-white">
        <p class="text-blue-100 text-sm">Butuh bantuan?</p>
        <p class="text-lg font-bold mt-0.5">Pesan Layanan Vendor</p>
        <p class="text-blue-200 text-sm mt-1">
          Tersedia {{ vendors.length }} vendor aktif
        </p>
      </div>

      <!-- Kategori filter -->
      <div class="flex gap-2 flex-wrap">
        <button v-for="cat in allCategories" :key="cat.value"
          @click="filterCat = cat.value"
          :class="filterCat === cat.value
            ? 'bg-blue-600 text-white border-blue-600'
            : 'bg-white text-gray-600 border-gray-200 hover:border-gray-300'"
          class="border px-3 py-1.5 rounded-full text-sm font-medium transition-all">
          {{ cat.icon }} {{ cat.label }}
        </button>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="bg-white rounded-xl border p-8 text-center text-gray-400 text-sm">
        Memuat vendor...
      </div>

      <!-- Empty -->
      <div v-else-if="filteredVendors.length === 0"
        class="bg-white rounded-xl border p-10 text-center">
        <p class="text-4xl mb-2">🛠️</p>
        <p class="text-gray-400 text-sm">Tidak ada vendor tersedia</p>
      </div>

      <!-- Vendor Grid -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="v in filteredVendors" :key="v.id"
          class="bg-white rounded-xl border overflow-hidden hover:shadow-md transition-all">
          <div class="p-4">
            <div class="flex items-start justify-between mb-3">
              <div class="flex items-center gap-3">
                <div :class="catBg(v.category)"
                  class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl flex-shrink-0">
                  {{ catIcon(v.category) }}
                </div>
                <div>
                  <p class="font-semibold text-gray-800">{{ v.name }}</p>
                  <p class="text-xs text-gray-500 capitalize">{{ v.category }}</p>
                </div>
              </div>
              <span class="bg-green-100 text-green-700 text-xs px-2 py-1 rounded-full">
                Aktif
              </span>
            </div>

            <p class="text-sm text-gray-500 mb-3 line-clamp-2">
              {{ v.description ?? 'Layanan profesional untuk kebutuhan Anda' }}
            </p>

            <div class="flex items-center justify-between text-xs text-gray-400 mb-3">
              <span v-if="v.phone">📞 {{ v.phone }}</span>
              <span v-else class="text-gray-300">Hubungi via app</span>
            </div>

            <button @click="openOrder(v)"
              class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl text-sm font-medium transition-colors">
              Pesan Sekarang
            </button>
          </div>
        </div>
      </div>

      <!-- Riwayat Pesanan -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
          <h2 class="font-semibold text-gray-800">Riwayat Pesanan Saya</h2>
          <button @click="loadOrders"
            class="text-xs text-blue-600 hover:underline">
            🔄 Refresh
          </button>
        </div>

        <div v-if="loadingOrders" class="p-6 text-center text-gray-400 text-sm">
          Memuat...
        </div>
        <div v-else-if="myOrders.length === 0" class="p-6 text-center text-gray-400 text-sm">
          <p class="text-3xl mb-2">📦</p>
          Belum ada riwayat pesanan
        </div>
        <div v-else class="divide-y">
          <div v-for="o in myOrders" :key="o.id"
            class="p-4 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg flex-shrink-0"
              :class="catBg(o.vendor?.category)">
              {{ catIcon(o.vendor?.category) }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-800">{{ o.vendor?.name }}</p>
              <p class="text-xs text-gray-500 line-clamp-1 mt-0.5">{{ o.description }}</p>
              <div class="flex items-center gap-2 mt-1">
                <p class="text-xs text-gray-400">{{ formatDate(o.created_at) }}</p>
                <span v-if="o.schedule_at" class="text-xs text-blue-600">
                  · Jadwal: {{ formatDate(o.schedule_at) }}
                </span>
              </div>
              <p v-if="o.notes && o.status !== 'pending'" class="text-xs text-gray-500 mt-1 italic">
                💬 {{ o.notes }}
              </p>
            </div>
            <span :class="orderStatusClass(o.status)"
              class="text-xs px-2 py-1 rounded-full flex-shrink-0 capitalize font-medium">
              {{ orderStatusLabel(o.status) }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Modal -->
    <div v-if="selectedVendor"
      class="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center z-50 p-0 sm:p-4">
      <div class="bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md">
        <div class="p-5 border-b flex items-start justify-between">
          <div>
            <h2 class="font-semibold text-gray-800">Pesan Layanan</h2>
            <p class="text-sm text-gray-500 mt-0.5 flex items-center gap-1">
              <span>{{ catIcon(selectedVendor.category) }}</span>
              {{ selectedVendor.name }}
            </p>
          </div>
          <button @click="selectedVendor = null"
            class="text-gray-400 hover:text-gray-600 text-xl">✕</button>
        </div>

        <div class="p-5 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Deskripsi Kebutuhan <span class="text-red-500">*</span>
            </label>
            <textarea v-model="orderForm.description" rows="4"
              placeholder="Jelaskan kebutuhan Anda secara detail. Contoh: Perbaikan atap bocor di ruang tamu, ukuran sekitar 2x3 meter..."
              class="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm resize-none focus:ring-2 focus:ring-blue-500 focus:outline-none"
              :class="orderError ? 'border-red-400' : ''"/>
            <p v-if="orderError" class="text-red-500 text-xs mt-1">{{ orderError }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Jadwal Pelaksanaan (opsional)
            </label>
            <input v-model="orderForm.schedule_at" type="datetime-local"
              :min="minSchedule"
              class="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Catatan Tambahan (opsional)
            </label>
            <input v-model="orderForm.notes"
              placeholder="Catatan khusus untuk vendor..."
              class="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
          </div>

          <!-- Info vendor -->
          <div v-if="selectedVendor.phone" class="bg-gray-50 rounded-xl p-3 flex items-center gap-2">
            <span class="text-lg">📞</span>
            <div>
              <p class="text-xs text-gray-500">Kontak vendor</p>
              <p class="text-sm font-medium text-gray-800">{{ selectedVendor.phone }}</p>
            </div>
          </div>
        </div>

        <div class="p-5 pt-0 flex gap-3">
          <button @click="selectedVendor = null"
            class="flex-1 border border-gray-200 py-3 rounded-xl text-sm text-gray-600 hover:bg-gray-50">
            Batal
          </button>
          <button @click="submitOrder"
            :disabled="!orderForm.description.trim() || ordering"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-3 rounded-xl text-sm font-semibold transition-colors">
            {{ ordering ? 'Mengirim...' : 'Kirim Pesanan' }}
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast = useToast()
const vendors       = ref([])
const myOrders      = ref([])
const loading       = ref(false)
const loadingOrders = ref(false)
const ordering      = ref(false)
const filterCat     = ref('')
const selectedVendor = ref(null)
const orderError    = ref('')

const orderForm = ref({
  description: '',
  schedule_at: '',
  notes: '',
})

const minSchedule = computed(() => {
  const d = new Date()
  d.setHours(d.getHours() + 1)
  return d.toISOString().slice(0, 16)
})

const allCategories = [
  { value: '', icon: '🔍', label: 'Semua' },
  { value: 'kebersihan', icon: '🧹', label: 'Kebersihan' },
  { value: 'keamanan',   icon: '🔒', label: 'Keamanan' },
  { value: 'taman',      icon: '🌿', label: 'Taman' },
  { value: 'listrik',    icon: '⚡', label: 'Listrik' },
  { value: 'plumbing',   icon: '🔧', label: 'Plumbing' },
  { value: 'lainnya',    icon: '🛠️', label: 'Lainnya' },
]

const catIcon = (c) => ({
  kebersihan:'🧹', keamanan:'🔒', taman:'🌿',
  listrik:'⚡', plumbing:'🔧', lainnya:'🛠️'
})[c] ?? '🛠️'

const catBg = (c) => ({
  kebersihan:'bg-green-100', keamanan:'bg-orange-100', taman:'bg-emerald-100',
  listrik:'bg-yellow-100', plumbing:'bg-blue-100', lainnya:'bg-gray-100'
})[c] ?? 'bg-gray-100'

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

const formatDate = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'

const filteredVendors = computed(() =>
  filterCat.value
    ? vendors.value.filter(v => v.category === filterCat.value)
    : vendors.value
)

// Load vendors
const loadVendors = async () => {
  loading.value = true
  try {
    const { data } = await axios.get('/api/vendors')
    vendors.value = Array.isArray(data) ? data : (data.data ?? [])
  } catch (e) {
    console.error('Gagal load vendors:', e)
    toast.error('Gagal memuat daftar vendor')
  } finally {
    loading.value = false
  }
}

// Load my orders
const loadOrders = async () => {
  loadingOrders.value = true
  try {
    const { data } = await axios.get('/api/vendor-orders/my')
    myOrders.value = data.data ?? []
  } catch (e) {
    console.error('Gagal load orders:', e)
    myOrders.value = []
  } finally {
    loadingOrders.value = false
  }
}

const openOrder = (v) => {
  selectedVendor.value = v
  orderForm.value = { description: '', schedule_at: '', notes: '' }
  orderError.value = ''
}

const submitOrder = async () => {
  orderError.value = ''

  if (!orderForm.value.description.trim()) {
    orderError.value = 'Deskripsi kebutuhan wajib diisi'
    return
  }

  ordering.value = true
  try {
    const payload = {
      vendor_id:   selectedVendor.value.id,
      description: orderForm.value.description.trim(),
    }

    if (orderForm.value.schedule_at) {
      payload.schedule_at = orderForm.value.schedule_at
    }
    if (orderForm.value.notes.trim()) {
      payload.notes = orderForm.value.notes.trim()
    }

    const { data } = await axios.post('/api/vendor-orders', payload)

    toast.success('Pesanan berhasil dikirim! Vendor akan segera merespons.')
    selectedVendor.value = null

    // Tambah ke list lokal
    myOrders.value.unshift(data.order)

    // Refresh list
    await loadOrders()

  } catch (e) {
    const msg = e.response?.data?.message
    const errors = e.response?.data?.errors
    if (errors?.description) {
      orderError.value = errors.description[0]
    } else {
      orderError.value = msg ?? 'Gagal mengirim pesanan'
    }
    console.error('Order error:', e.response?.data)
  } finally {
    ordering.value = false
  }
}

onMounted(async () => {
  await Promise.all([loadVendors(), loadOrders()])
})
</script>