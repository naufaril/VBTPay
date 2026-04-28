<template>
  <AppLayout title="Monitor Darurat">
    <div class="space-y-5">

      <!-- Status Bar -->
      <div :class="active.length > 0 ? 'bg-red-600' : 'bg-green-600'"
        class="rounded-2xl p-5 text-white transition-colors duration-500">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-4">
            <div :class="active.length > 0 ? 'bg-red-500' : 'bg-green-500'"
              class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl">
              {{ active.length > 0 ? '🚨' : '✅' }}
            </div>
            <div>
              <p class="font-bold text-lg">
                {{ active.length > 0 ? `${active.length} Darurat Aktif!` : 'Semua Aman' }}
              </p>
              <p class="text-sm opacity-75">
                {{ formatDateTime(new Date()) }}
              </p>
            </div>
          </div>
          <div class="text-right">
            <p class="text-3xl font-bold">{{ todayCount }}</p>
            <p class="text-xs opacity-75">kejadian hari ini</p>
          </div>
        </div>

        <!-- Live indicator -->
        <div v-if="active.length > 0" class="mt-3 flex items-center gap-2">
          <span class="w-2 h-2 bg-white rounded-full animate-pulse"/>
          <span class="text-sm opacity-90">Memantau secara real-time</span>
        </div>
      </div>

      <!-- KPI -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-red-600">{{ active.length }}</p>
          <p class="text-xs text-gray-500 mt-1">Aktif Sekarang</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-blue-600">{{ respondedToday }}</p>
          <p class="text-xs text-gray-500 mt-1">Direspons Hari Ini</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ resolvedToday }}</p>
          <p class="text-xs text-gray-500 mt-1">Diselesaikan Hari Ini</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-gray-700">{{ avgResponseTime }}</p>
          <p class="text-xs text-gray-500 mt-1">Rata-rata Respons</p>
        </div>
      </div>

      <!-- Darurat Aktif -->
      <div v-if="active.length > 0" class="space-y-3">
        <h2 class="font-semibold text-gray-800 flex items-center gap-2">
          <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse"/>
          Darurat Aktif
        </h2>
        <div v-for="e in active" :key="e.id"
          class="bg-red-50 border-2 border-red-200 rounded-2xl overflow-hidden">
          <!-- Header -->
          <div class="bg-red-600 p-4 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
              <span class="text-2xl">{{ eIcon(e.type) }}</span>
              <div>
                <p class="font-bold uppercase">{{ e.type }}</p>
                <p class="text-red-100 text-xs">{{ timeAgo(e.created_at) }}</p>
              </div>
            </div>
            <span :class="activeStatusClass(e.status)"
              class="text-xs px-3 py-1 rounded-full font-medium">
              {{ statusLabel(e.status) }}
            </span>
          </div>

          <!-- Content -->
          <div class="p-4 space-y-3">
            <!-- Pelapor -->
            <div class="flex items-center gap-3 bg-white rounded-xl p-3">
              <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                <span class="text-red-700 font-bold">{{ e.user?.name?.charAt(0) }}</span>
              </div>
              <div class="flex-1">
                <p class="font-semibold text-gray-800">{{ e.user?.name }}</p>
                <p class="text-xs text-gray-500">
                  Blok {{ e.user?.block_number }} / No. {{ e.user?.house_number }}
                </p>
                <p class="text-xs text-gray-400">{{ e.user?.phone }}</p>
              </div>
              <a v-if="e.user?.phone" :href="`tel:${e.user?.phone}`"
                class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-2 rounded-lg flex items-center gap-1">
                📞 Hubungi
              </a>
            </div>

            <!-- Lokasi -->
            <div class="bg-white rounded-xl p-3">
              <p class="text-xs text-gray-400 mb-1">Lokasi</p>
              <p class="text-sm font-medium text-gray-800">{{ e.location_desc ?? 'Tidak diketahui' }}</p>
              <a v-if="e.latitude && e.longitude"
                :href="`https://maps.google.com/?q=${e.latitude},${e.longitude}`"
                target="_blank"
                class="text-xs text-blue-600 hover:underline mt-1 inline-flex items-center gap-1">
                📍 Buka di Google Maps
              </a>
            </div>

            <!-- Deskripsi -->
            <div v-if="e.description" class="bg-white rounded-xl p-3">
              <p class="text-xs text-gray-400 mb-1">Keterangan</p>
              <p class="text-sm text-gray-700">{{ e.description }}</p>
            </div>

            <!-- Timeline -->
            <div class="bg-white rounded-xl p-3">
              <p class="text-xs text-gray-400 mb-2">Timeline</p>
              <div class="space-y-2">
                <div class="flex items-center gap-2 text-xs">
                  <span class="w-4 h-4 bg-red-500 rounded-full flex items-center justify-center text-white flex-shrink-0" style="font-size:8px">1</span>
                  <span class="text-gray-600">Laporan masuk: {{ formatDateTime(e.created_at) }}</span>
                </div>
                <div v-if="e.responded_at" class="flex items-center gap-2 text-xs">
                  <span class="w-4 h-4 bg-blue-500 rounded-full flex items-center justify-center text-white flex-shrink-0" style="font-size:8px">2</span>
                  <span class="text-gray-600">Direspons: {{ formatDateTime(e.responded_at) }}</span>
                </div>
                <div v-if="e.resolved_at" class="flex items-center gap-2 text-xs">
                  <span class="w-4 h-4 bg-green-500 rounded-full flex items-center justify-center text-white flex-shrink-0" style="font-size:8px">3</span>
                  <span class="text-gray-600">Diselesaikan: {{ formatDateTime(e.resolved_at) }}</span>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-2">
              <button v-if="['triggered','notified'].includes(e.status)"
                @click="respond(e)"
                :disabled="processing === e.id"
                class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2.5 rounded-xl text-sm font-medium transition-colors flex items-center justify-center gap-2">
                🚔 Saya Merespons
              </button>
              <button v-if="e.status === 'responded'"
                @click="openResolve(e)"
                :disabled="processing === e.id"
                class="flex-1 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white py-2.5 rounded-xl text-sm font-medium transition-colors flex items-center justify-center gap-2">
                ✅ Tandai Selesai
              </button>
              <button @click="selectedDetail = e"
                class="border border-gray-200 text-gray-600 px-4 py-2.5 rounded-xl text-sm hover:bg-gray-50 transition-colors">
                Detail
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Filter & Riwayat -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b flex flex-wrap gap-3 items-center justify-between">
          <h2 class="font-semibold text-gray-800">Riwayat Darurat</h2>
          <div class="flex gap-2">
            <select v-model="filterType" @change="filterHistory()"
              class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
              <option value="">Semua Jenis</option>
              <option value="medical">Medis</option>
              <option value="fire">Kebakaran</option>
              <option value="security">Keamanan</option>
              <option value="accident">Kecelakaan</option>
              <option value="other">Lainnya</option>
            </select>
            <select v-model="filterStatus" @change="filterHistory()"
              class="border border-gray-300 rounded-lg px-3 py-1.5 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
              <option value="">Semua Status</option>
              <option value="triggered">Triggered</option>
              <option value="responded">Responded</option>
              <option value="resolved">Resolved</option>
            </select>
          </div>
        </div>

        <div v-if="filteredHistory.length === 0" class="p-8 text-center text-gray-400 text-sm">
          Belum ada riwayat darurat
        </div>
        <div v-else class="divide-y">
          <div v-for="e in filteredHistory" :key="e.id"
            class="p-4 flex items-start gap-4 hover:bg-gray-50 cursor-pointer transition-colors"
            @click="selectedDetail = e">
            <div :class="typeColor(e.type)"
              class="w-10 h-10 rounded-xl flex items-center justify-center text-lg flex-shrink-0">
              {{ eIcon(e.type) }}
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-medium text-gray-800 text-sm capitalize">{{ e.type }}</p>
                  <p class="text-xs text-gray-500">{{ e.user?.name }} · Blok {{ e.user?.block_number }}/{{ e.user?.house_number }}</p>
                  <p class="text-xs text-gray-400 mt-0.5">{{ e.location_desc }}</p>
                </div>
                <span :class="statusClass(e.status)"
                  class="text-xs px-2 py-1 rounded-full flex-shrink-0">
                  {{ statusLabel(e.status) }}
                </span>
              </div>
              <div class="flex items-center gap-4 mt-2 text-xs text-gray-400">
                <span>{{ formatDateTime(e.created_at) }}</span>
                <span v-if="e.responded_at" class="text-blue-500">
                  Respons: {{ responseTime(e.created_at, e.responded_at) }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Statistik Mingguan -->
      <div class="bg-white rounded-xl border p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Statistik 7 Hari Terakhir</h2>
        <div class="flex items-end gap-2 h-24">
          <div v-for="day in weeklyStats" :key="day.date"
            class="flex-1 flex flex-col items-center gap-1">
            <p class="text-xs text-gray-500">{{ day.count }}</p>
            <div class="w-full bg-gray-100 rounded-t-lg relative" style="height: 60px">
              <div class="absolute bottom-0 w-full rounded-t-lg transition-all duration-700"
                :class="day.count > 0 ? 'bg-red-400' : 'bg-gray-200'"
                :style="`height: ${maxWeekly > 0 ? (day.count/maxWeekly)*100 : 5}%`"/>
            </div>
            <p class="text-xs text-gray-400">{{ day.label }}</p>
          </div>
        </div>
      </div>

    </div>

    <!-- Detail Modal -->
    <div v-if="selectedDetail"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">Detail Darurat</h2>
          <button @click="selectedDetail = null" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <div class="flex items-center gap-3">
            <span class="text-4xl">{{ eIcon(selectedDetail.type) }}</span>
            <div>
              <p class="font-bold text-gray-800 uppercase text-lg">{{ selectedDetail.type }}</p>
              <span :class="statusClass(selectedDetail.status)"
                class="text-xs px-2 py-1 rounded-full">
                {{ statusLabel(selectedDetail.status) }}
              </span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3 text-sm">
            <div>
              <p class="text-xs text-gray-400">Pelapor</p>
              <p class="font-medium text-gray-800">{{ selectedDetail.user?.name }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Blok/No</p>
              <p class="font-medium text-gray-800">{{ selectedDetail.user?.block_number }}/{{ selectedDetail.user?.house_number }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">No. HP</p>
              <p class="font-medium text-gray-800">{{ selectedDetail.user?.phone ?? '-' }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Waktu Laporan</p>
              <p class="font-medium text-gray-800">{{ formatDateTime(selectedDetail.created_at) }}</p>
            </div>
            <div class="col-span-2">
              <p class="text-xs text-gray-400">Lokasi</p>
              <p class="font-medium text-gray-800">{{ selectedDetail.location_desc ?? '-' }}</p>
            </div>
            <div v-if="selectedDetail.description" class="col-span-2">
              <p class="text-xs text-gray-400">Keterangan</p>
              <p class="text-gray-700">{{ selectedDetail.description }}</p>
            </div>
            <div v-if="selectedDetail.handler">
              <p class="text-xs text-gray-400">Ditangani Oleh</p>
              <p class="font-medium text-gray-800">{{ selectedDetail.handler?.name }}</p>
            </div>
            <div v-if="selectedDetail.responded_at">
              <p class="text-xs text-gray-400">Waktu Respons</p>
              <p class="font-medium text-gray-800">{{ responseTime(selectedDetail.created_at, selectedDetail.responded_at) }}</p>
            </div>
          </div>

          <a v-if="selectedDetail.latitude && selectedDetail.longitude"
            :href="`https://maps.google.com/?q=${selectedDetail.latitude},${selectedDetail.longitude}`"
            target="_blank"
            class="block w-full border border-blue-200 text-blue-600 py-2.5 rounded-xl text-sm text-center hover:bg-blue-50 transition-colors">
            📍 Buka Lokasi di Google Maps
          </a>
        </div>
      </div>
    </div>

    <!-- Resolve Modal -->
    <div v-if="resolveTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="font-semibold text-gray-800 mb-1">Tandai Sebagai Selesai</h3>
        <p class="text-sm text-gray-500 mb-3">
          {{ resolveTarget.user?.name }} — {{ resolveTarget.type }}
        </p>
        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan Penyelesaian</label>
        <textarea v-model="resolveNotes" rows="3"
          placeholder="Jelaskan tindakan yang sudah diambil..."
          class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-green-500 focus:outline-none"/>
        <div class="flex gap-2 mt-4">
          <button @click="resolveTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm">Batal</button>
          <button @click="resolve"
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
import { useEmergencyStore } from '@/stores/emergency'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast = useToast()
const emergencyStore = useEmergencyStore()
const all            = ref([])
const loading        = ref(false)
const processing     = ref(null)
const selectedDetail = ref(null)
const resolveTarget  = ref(null)
const resolveNotes   = ref('')
const filterType     = ref('')
const filterStatus   = ref('')
let refreshInterval  = null

// Computed
const active = computed(() =>
  all.value.filter(e => !['resolved'].includes(e.status))
)

const history = computed(() =>
  all.value.filter(e => e.status === 'resolved')
)

const filteredHistory = computed(() => {
  return history.value.filter(e => {
    if (filterType.value && e.type !== filterType.value) return false
    if (filterStatus.value && e.status !== filterStatus.value) return false
    return true
  })
})

const todayCount = computed(() =>
  all.value.filter(e =>
    new Date(e.created_at).toDateString() === new Date().toDateString()
  ).length
)

const respondedToday = computed(() =>
  all.value.filter(e =>
    e.responded_at &&
    new Date(e.responded_at).toDateString() === new Date().toDateString()
  ).length
)

const resolvedToday = computed(() =>
  all.value.filter(e =>
    e.status === 'resolved' &&
    e.resolved_at &&
    new Date(e.resolved_at).toDateString() === new Date().toDateString()
  ).length
)

const avgResponseTime = computed(() => {
  const withResponse = all.value.filter(e => e.responded_at)
  if (!withResponse.length) return '-'
  const avg = withResponse.reduce((sum, e) => {
    return sum + (new Date(e.responded_at) - new Date(e.created_at))
  }, 0) / withResponse.length
  const mins = Math.round(avg / 60000)
  return mins < 60 ? `${mins}m` : `${Math.round(mins/60)}j`
})

const weeklyStats = computed(() => {
  const days = []
  const dayLabels = ['Min','Sen','Sel','Rab','Kam','Jum','Sab']
  for (let i = 6; i >= 0; i--) {
    const d = new Date()
    d.setDate(d.getDate() - i)
    const dateStr = d.toDateString()
    const count = all.value.filter(e =>
      new Date(e.created_at).toDateString() === dateStr
    ).length
    days.push({ date: dateStr, label: dayLabels[d.getDay()], count })
  }
  return days
})

const maxWeekly = computed(() =>
  Math.max(...weeklyStats.value.map(d => d.count), 1)
)

// Formatters
const formatDateTime = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'
const timeAgo = (d) => {
  const s = Math.floor((Date.now() - new Date(d)) / 1000)
  if (s < 60) return s + ' detik lalu'
  if (s < 3600) return Math.floor(s / 60) + ' menit lalu'
  return Math.floor(s / 3600) + ' jam lalu'
}
const responseTime = (start, end) => {
  const mins = Math.round((new Date(end) - new Date(start)) / 60000)
  return mins < 60 ? `${mins} menit` : `${Math.round(mins/60)} jam`
}

const eIcon = (t) => ({ medical:'🏥', fire:'🔥', security:'🔒', accident:'⚠️', other:'❓' })[t] ?? '🚨'
const typeColor = (t) => ({ medical:'bg-red-50', fire:'bg-orange-50', security:'bg-blue-50', accident:'bg-yellow-50', other:'bg-gray-50' })[t] ?? 'bg-gray-50'
const statusClass = (s) => ({
  triggered: 'bg-red-100 text-red-700',
  notified:  'bg-orange-100 text-orange-700',
  responded: 'bg-blue-100 text-blue-700',
  resolved:  'bg-green-100 text-green-700',
})[s] ?? 'bg-gray-100 text-gray-600'
const activeStatusClass = (s) => ({
  triggered: 'bg-red-800 text-red-100',
  notified:  'bg-orange-800 text-orange-100',
  responded: 'bg-blue-800 text-blue-100',
})[s] ?? 'bg-gray-800 text-gray-100'
const statusLabel = (s) => ({
  triggered: 'Baru Masuk',
  notified:  'Diberitahu',
  responded: 'Direspons',
  resolved:  'Selesai',
})[s] ?? s

const filterHistory = () => {} // reaktif via computed

// API calls
const load = async () => {
  loading.value = true
  try {
    const { data } = await axios.get('/api/emergency')
    all.value = data.data ?? []
  } catch (e) {
    console.error(e)
  } finally { loading.value = false }
}

const respond = async (e) => {
  processing.value = e.id
  try {
    await axios.patch(`/api/emergency/${e.id}/respond`)
    e.status = 'responded'
    e.responded_at = new Date().toISOString()
    toast.info('Anda menandai darurat ini sebagai direspons')
  } catch { toast.error('Gagal merespons') }
  finally { processing.value = null }
}

const openResolve = (e) => {
  resolveTarget.value = e
  resolveNotes.value  = ''
}

const resolve = async () => {
  if (!resolveTarget.value) return
  processing.value = resolveTarget.value.id
  try {
    await axios.patch(`/api/emergency/${resolveTarget.value.id}/resolve`)
    resolveTarget.value.status = 'resolved'
    resolveTarget.value.resolved_at = new Date().toISOString()
    resolveTarget.value = null
    toast.success('Kedaruratan berhasil diselesaikan')
  } catch { toast.error('Gagal menyelesaikan') }
  finally { processing.value = null }
}

onMounted(() => {
  load()
  emergencyStore.listenForEmergencies()
  // Auto refresh tiap 30 detik
  refreshInterval = setInterval(load, 30000)
})

onUnmounted(() => {
  if (refreshInterval) clearInterval(refreshInterval)
})
</script>