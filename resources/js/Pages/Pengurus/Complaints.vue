<template>
  <AppLayout title="Kelola Keluhan">
    <div class="space-y-4">

      <!-- Stats -->
      <div class="grid grid-cols-4 gap-3">
        <div v-for="s in statCards" :key="s.label"
          class="bg-white rounded-xl border p-4 text-center cursor-pointer hover:shadow-sm transition-all"
          :class="filters.status === s.filter ? 'ring-2 ring-blue-500' : ''"
          @click="filters.status = s.filter; load()">
          <p class="text-2xl font-bold" :class="s.color">{{ s.count }}</p>
          <p class="text-xs text-gray-500 mt-1">{{ s.label }}</p>
        </div>
      </div>

      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex flex-wrap gap-3 items-center">
        <select v-model="filters.status" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Status</option>
          <option value="open">Open</option>
          <option value="in_progress">In Progress</option>
          <option value="resolved">Selesai</option>
          <option value="closed">Ditutup</option>
        </select>
        <select v-model="filters.category" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Kategori</option>
          <option value="kebersihan">Kebersihan</option>
          <option value="keamanan">Keamanan</option>
          <option value="fasilitas">Fasilitas</option>
          <option value="tagihan">Tagihan</option>
          <option value="lainnya">Lainnya</option>
        </select>
        <input v-model="filters.search" @input="debounceLoad"
          placeholder="Cari judul keluhan..."
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none w-48"/>
        <button @click="load()" :disabled="loading"
          class="border border-gray-200 text-gray-600 text-sm px-3 py-2 rounded-lg hover:bg-gray-50 disabled:opacity-50">
          🔄 Refresh
        </button>
      </div>

      <!-- List -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div v-if="loading" class="p-8 text-center">
          <div class="inline-block w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full animate-spin mb-2"/>
          <p class="text-gray-400 text-sm">Memuat keluhan...</p>
        </div>

        <div v-else-if="complaints.length === 0" class="p-10 text-center">
          <p class="text-4xl mb-2">📭</p>
          <p class="text-gray-500 font-medium text-sm">Tidak ada keluhan ditemukan</p>
          <p class="text-xs text-gray-400 mt-1">
            {{ filters.status || filters.category ? 'Coba ubah filter' : 'Belum ada keluhan masuk' }}
          </p>
        </div>

        <div v-else class="divide-y">
          <div v-for="c in complaints" :key="c.id"
            class="p-4 hover:bg-gray-50 transition-colors">
            <div class="flex items-start gap-3">

              <!-- Priority dot -->
              <div class="flex-shrink-0 mt-1.5">
                <span :class="priorityDot(c.priority)"
                  class="w-3 h-3 rounded-full block"/>
              </div>

              <!-- Content -->
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="font-semibold text-gray-800 text-sm">{{ c.title }}</p>
                    <div class="flex flex-wrap gap-1.5 mt-1">
                      <span class="text-xs text-gray-500">
                        {{ c.ticket_number }}
                      </span>
                      <span class="text-gray-300">·</span>
                      <span class="text-xs text-gray-500">
                        {{ c.user?.name ?? '-' }}
                      </span>
                      <span class="text-gray-300">·</span>
                      <span class="text-xs text-gray-400">
                        Blok {{ c.user?.block_number }}/{{ c.user?.house_number }}
                      </span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                      <span :class="categoryBadge(c.category)"
                        class="text-xs px-2 py-0.5 rounded-full capitalize">
                        {{ c.category }}
                      </span>
                      <span :class="priorityBadge(c.priority)"
                        class="text-xs px-2 py-0.5 rounded-full capitalize">
                        {{ c.priority }}
                      </span>
                      <span class="text-xs text-gray-400">
                        {{ formatDate(c.created_at) }}
                      </span>
                    </div>
                  </div>
                  <span :class="statusClass(c.status)"
                    class="text-xs px-2 py-1 rounded-full flex-shrink-0 font-medium">
                    {{ statusLabel(c.status) }}
                  </span>
                </div>

                <!-- Deskripsi -->
                <p class="text-sm text-gray-600 mt-2 line-clamp-2 leading-relaxed">
                  {{ c.description }}
                </p>

                <!-- Assignee -->
                <div v-if="c.assignee" class="flex items-center gap-1.5 mt-2">
                  <div class="w-5 h-5 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <span class="text-blue-700 text-xs font-medium">
                      {{ c.assignee?.name?.charAt(0) }}
                    </span>
                  </div>
                  <p class="text-xs text-gray-500">Ditangani: {{ c.assignee?.name }}</p>
                </div>

                <!-- Actions -->
                <div class="flex gap-2 mt-3 flex-wrap">
                  <button v-if="c.status === 'open'"
                    @click="updateStatus(c, 'in_progress')"
                    :disabled="processing === c.id"
                    class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs px-3 py-1.5 rounded-lg transition-colors">
                    🔄 Proses
                  </button>
                  <button v-if="c.status === 'in_progress'"
                    @click="updateStatus(c, 'resolved')"
                    :disabled="processing === c.id"
                    class="bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white text-xs px-3 py-1.5 rounded-lg transition-colors">
                    ✅ Selesaikan
                  </button>
                  <button v-if="c.status === 'resolved'"
                    @click="updateStatus(c, 'closed')"
                    :disabled="processing === c.id"
                    class="bg-gray-500 hover:bg-gray-600 disabled:opacity-50 text-white text-xs px-3 py-1.5 rounded-lg transition-colors">
                    🔒 Tutup
                  </button>
                  <button @click="selected = c"
                    class="border border-gray-200 text-gray-600 text-xs px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                    👁️ Detail
                  </button>
                  <button @click="openAssign(c)"
                    class="border border-blue-200 text-blue-600 text-xs px-3 py-1.5 rounded-lg hover:bg-blue-50 transition-colors">
                    👤 Assign
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="p-4 border-t flex justify-between items-center bg-gray-50">
          <p class="text-xs text-gray-500">
            Menampilkan {{ complaints.length }} dari {{ pagination.total }} keluhan
          </p>
          <div class="flex gap-1">
            <button v-for="p in Math.min(pagination.last_page, 7)" :key="p"
              @click="load(p)"
              :class="p === pagination.current_page
                ? 'bg-blue-600 text-white'
                : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
              class="w-8 h-8 rounded-lg text-xs transition-colors">
              {{ p }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="selected"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">Detail Keluhan</h2>
          <button @click="selected = null" class="text-gray-400 hover:text-gray-600 text-xl">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <!-- Status & Priority -->
          <div class="flex gap-2 flex-wrap">
            <span :class="statusClass(selected.status)"
              class="text-xs px-2 py-1 rounded-full font-medium">
              {{ statusLabel(selected.status) }}
            </span>
            <span :class="priorityBadge(selected.priority)"
              class="text-xs px-2 py-1 rounded-full capitalize">
              {{ selected.priority }}
            </span>
            <span class="bg-gray-100 text-gray-600 text-xs px-2 py-1 rounded-full capitalize">
              {{ selected.category }}
            </span>
          </div>

          <!-- Info grid -->
          <div class="grid grid-cols-2 gap-3 text-sm">
            <div>
              <p class="text-xs text-gray-400">No. Tiket</p>
              <p class="font-mono font-medium text-gray-800">{{ selected.ticket_number }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Tanggal</p>
              <p class="text-gray-700">{{ formatDate(selected.created_at) }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Pelapor</p>
              <p class="font-medium text-gray-800">{{ selected.user?.name }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Alamat</p>
              <p class="text-gray-700">
                Blok {{ selected.user?.block_number }}/{{ selected.user?.house_number }}
              </p>
            </div>
            <div v-if="selected.assignee" class="col-span-2">
              <p class="text-xs text-gray-400">Ditangani Oleh</p>
              <p class="font-medium text-gray-800">{{ selected.assignee?.name }}</p>
            </div>
            <div v-if="selected.resolved_at" class="col-span-2">
              <p class="text-xs text-gray-400">Diselesaikan</p>
              <p class="text-gray-700">{{ formatDate(selected.resolved_at) }}</p>
            </div>
          </div>

          <div>
            <p class="text-xs text-gray-400 mb-1">Judul</p>
            <p class="font-semibold text-gray-800">{{ selected.title }}</p>
          </div>

          <div>
            <p class="text-xs text-gray-400 mb-1">Deskripsi</p>
            <p class="text-sm text-gray-700 leading-relaxed">{{ selected.description }}</p>
          </div>

          <div v-if="selected.attachment">
            <p class="text-xs text-gray-400 mb-1">Lampiran</p>
            <img :src="`/storage/${selected.attachment}`"
              class="w-full rounded-xl border object-cover max-h-48 cursor-pointer"
              @click="previewImg = `/storage/${selected.attachment}`"/>
          </div>

          <!-- Rating -->
          <div v-if="selected.rating" class="bg-yellow-50 rounded-xl p-3">
            <p class="text-xs text-gray-500 mb-1">Penilaian Warga</p>
            <div class="flex gap-0.5">
              <span v-for="r in 5" :key="r"
                :class="r <= selected.rating ? 'text-yellow-400' : 'text-gray-300'"
                class="text-lg">★</span>
            </div>
            <p v-if="selected.feedback" class="text-xs text-gray-500 mt-1 italic">
              "{{ selected.feedback }}"
            </p>
          </div>

          <!-- Quick Actions di modal -->
          <div class="flex gap-2 pt-2 border-t flex-wrap">
            <button v-if="selected.status === 'open'"
              @click="updateStatus(selected, 'in_progress'); selected = null"
              class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-xl text-sm">
              🔄 Proses Keluhan
            </button>
            <button v-if="selected.status === 'in_progress'"
              @click="updateStatus(selected, 'resolved'); selected = null"
              class="flex-1 bg-green-600 hover:bg-green-700 text-white py-2 rounded-xl text-sm">
              ✅ Tandai Selesai
            </button>
            <button v-if="selected.status === 'resolved'"
              @click="updateStatus(selected, 'closed'); selected = null"
              class="flex-1 bg-gray-500 hover:bg-gray-600 text-white py-2 rounded-xl text-sm">
              🔒 Tutup Tiket
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Assign Modal -->
    <div v-if="assignTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="font-semibold text-gray-800 mb-3">Assign ke Pengurus</h3>
        <select v-model="assignUserId"
          class="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none mb-4">
          <option value="">Pilih pengurus...</option>
          <option v-for="u in pengurus" :key="u.id" :value="u.id">
            {{ u.name }}
          </option>
        </select>
        <div class="flex gap-2">
          <button @click="assignTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm">Batal</button>
          <button @click="doAssign" :disabled="!assignUserId"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2.5 rounded-xl text-sm font-medium">
            Assign
          </button>
        </div>
      </div>
    </div>

    <!-- Image preview -->
    <div v-if="previewImg" @click="previewImg = null"
      class="fixed inset-0 bg-black/85 flex items-center justify-center z-[60] p-4 cursor-zoom-out">
      <img :src="previewImg" class="max-w-full max-h-full rounded-2xl object-contain"/>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast = useToast()
const complaints  = ref([])
const pengurus    = ref([])
const loading     = ref(false)
const processing  = ref(null)
const selected    = ref(null)
const previewImg  = ref(null)
const assignTarget   = ref(null)
const assignUserId   = ref('')
const pagination  = ref({ current_page: 1, last_page: 1, total: 0 })
const filters     = ref({ status: '', category: '', search: '' })

let searchTimeout = null

// Formatters
const formatDate = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'

const priorityDot = (p) => ({
  low:    'bg-gray-400',
  medium: 'bg-yellow-400',
  high:   'bg-orange-500',
  urgent: 'bg-red-600',
})[p] ?? 'bg-gray-400'

const priorityBadge = (p) => ({
  low:    'bg-gray-100 text-gray-600',
  medium: 'bg-yellow-100 text-yellow-700',
  high:   'bg-orange-100 text-orange-700',
  urgent: 'bg-red-100 text-red-700',
})[p] ?? 'bg-gray-100 text-gray-600'

const categoryBadge = (c) => ({
  kebersihan: 'bg-green-100 text-green-700',
  keamanan:   'bg-orange-100 text-orange-700',
  fasilitas:  'bg-blue-100 text-blue-700',
  tagihan:    'bg-purple-100 text-purple-700',
  lainnya:    'bg-gray-100 text-gray-600',
})[c] ?? 'bg-gray-100 text-gray-600'

const statusClass = (s) => ({
  open:        'bg-yellow-100 text-yellow-700',
  in_progress: 'bg-blue-100 text-blue-700',
  resolved:    'bg-green-100 text-green-700',
  closed:      'bg-gray-100 text-gray-500',
})[s] ?? 'bg-gray-100 text-gray-500'

const statusLabel = (s) => ({
  open: 'Open', in_progress: 'Diproses',
  resolved: 'Selesai', closed: 'Ditutup'
})[s] ?? s

const statCards = computed(() => [
  { label: 'Semua',    count: pagination.value.total,                                                   color: 'text-gray-700',   filter: '' },
  { label: 'Open',     count: complaints.value.filter(c => c.status === 'open').length,        color: 'text-yellow-600', filter: 'open' },
  { label: 'Diproses', count: complaints.value.filter(c => c.status === 'in_progress').length, color: 'text-blue-600',   filter: 'in_progress' },
  { label: 'Selesai',  count: complaints.value.filter(c => c.status === 'resolved').length,    color: 'text-green-600',  filter: 'resolved' },
])

const debounceLoad = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => load(), 400)
}

const load = async (page = 1) => {
  loading.value = true
  try {
    const params = { page, per_page: 15 }
    if (filters.value.status)   params.status   = filters.value.status
    if (filters.value.category) params.category = filters.value.category
    if (filters.value.search)   params.search   = filters.value.search

    // Pakai /complaints/all untuk pengurus
    const { data } = await axios.get('/api/complaints/all', { params })

    complaints.value = data.data ?? []
    pagination.value = {
      current_page: data.current_page ?? 1,
      last_page:    data.last_page ?? 1,
      total:        data.total ?? 0,
    }
  } catch (e) {
    console.error('Error:', e)
    // Fallback ke endpoint biasa jika /all gagal
    try {
      const { data } = await axios.get('/api/complaints', {
        params: { page, per_page: 15, ...filters.value }
      })
      complaints.value = data.data ?? []
      pagination.value = {
        current_page: data.current_page ?? 1,
        last_page:    data.last_page ?? 1,
        total:        data.total ?? 0,
      }
    } catch (e2) {
      toast.error('Gagal memuat keluhan')
      console.error('Fallback error:', e2)
    }
  } finally {
    loading.value = false
  }
}

const loadPengurus = async () => {
  try {
    const { data } = await axios.get('/api/users', { params: { role: 'pengurus' } })
    pengurus.value = data.data ?? []
  } catch {}
}

const updateStatus = async (c, status) => {
  processing.value = c.id
  try {
    await axios.patch(`/api/complaints/${c.id}/status`, { status })
    c.status     = status
    c.resolved_at = status === 'resolved' ? new Date().toISOString() : null
    toast.success('Status keluhan berhasil diperbarui')
    // Update juga di selected modal jika terbuka
    if (selected.value?.id === c.id) selected.value.status = status
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal update status')
  } finally {
    processing.value = null
  }
}

const openAssign = async (c) => {
  assignTarget.value = c
  assignUserId.value = c.assigned_to ?? ''
  await loadPengurus()
}

const doAssign = async () => {
  if (!assignTarget.value || !assignUserId.value) return
  try {
    await axios.patch(`/api/complaints/${assignTarget.value.id}/status`, {
      status:      assignTarget.value.status,
      assigned_to: assignUserId.value,
    })
    assignTarget.value.assigned_to = assignUserId.value
    const assignee = pengurus.value.find(u => u.id === Number(assignUserId.value))
    if (assignee) assignTarget.value.assignee = assignee
    toast.success('Keluhan berhasil di-assign')
    assignTarget.value = null
  } catch {
    toast.error('Gagal assign keluhan')
  }
}

onMounted(() => {
  load()
  loadPengurus()
})
</script>