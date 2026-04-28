<template>
  <AppLayout title="Keluhan Saya">
    <div class="space-y-4">
      <!-- Header -->
      <div class="flex justify-between items-center">
        <div>
          <p class="text-sm text-gray-500">Sampaikan keluhan Anda kepada pengurus</p>
        </div>
        <button @click="showAdd = true"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
          + Buat Keluhan
        </button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-4 gap-3">
        <div v-for="s in statusStats" :key="s.key"
          class="bg-white rounded-xl border p-4 text-center cursor-pointer transition-all hover:shadow-sm"
          :class="filterStatus === s.key ? 'ring-2 ring-blue-500' : ''"
          @click="filterStatus = s.key; load()">
          <p class="text-xl font-bold" :class="s.color">{{ s.count }}</p>
          <p class="text-xs text-gray-500 mt-1">{{ s.label }}</p>
        </div>
      </div>

      <!-- List -->
      <div class="space-y-3">
        <div v-if="loading" class="bg-white rounded-xl border p-8 text-center text-gray-400 text-sm">
          Memuat keluhan...
        </div>
        <div v-else-if="complaints.length === 0"
          class="bg-white rounded-xl border p-10 text-center">
          <p class="text-4xl mb-2">📭</p>
          <p class="text-gray-400 text-sm">Belum ada keluhan</p>
          <button @click="showAdd = true"
            class="mt-3 text-blue-600 text-sm hover:underline">
            Buat keluhan pertama →
          </button>
        </div>
        <div v-else v-for="c in complaints" :key="c.id"
          class="bg-white rounded-xl border p-4 hover:shadow-sm transition-all cursor-pointer"
          @click="selected = c">
          <div class="flex items-start gap-3">
            <div :class="categoryColor(c.category)"
              class="w-10 h-10 rounded-xl flex items-center justify-center text-lg flex-shrink-0">
              {{ categoryIcon(c.category) }}
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-medium text-gray-800 text-sm">{{ c.title }}</p>
                  <p class="text-xs text-gray-400 mt-0.5">
                    {{ c.ticket_number }} · {{ formatDate(c.created_at) }}
                  </p>
                </div>
                <div class="flex flex-col items-end gap-1 flex-shrink-0">
                  <span :class="statusClass(c.status)"
                    class="text-xs px-2 py-0.5 rounded-full">
                    {{ statusLabel(c.status) }}
                  </span>
                  <span :class="priorityClass(c.priority)"
                    class="text-xs px-2 py-0.5 rounded-full">
                    {{ c.priority }}
                  </span>
                </div>
              </div>
              <p class="text-sm text-gray-500 mt-2 line-clamp-2">{{ c.description }}</p>

              <!-- Progress bar -->
              <div class="flex items-center gap-2 mt-3">
                <div class="flex-1 flex gap-1">
                  <div v-for="(step, i) in progressSteps" :key="i"
                    :class="stepDone(c.status, i) ? step.color : 'bg-gray-200'"
                    class="flex-1 h-1.5 rounded-full transition-all"/>
                </div>
                <p class="text-xs text-gray-400 flex-shrink-0">
                  {{ progressLabel(c.status) }}
                </p>
              </div>

              <!-- Assigned to -->
              <div v-if="c.assignee" class="mt-2 flex items-center gap-1.5">
                <div class="w-5 h-5 bg-blue-100 rounded-full flex items-center justify-center">
                  <span class="text-blue-700 text-xs">{{ c.assignee?.name?.charAt(0) }}</span>
                </div>
                <p class="text-xs text-gray-400">Ditangani: {{ c.assignee?.name }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add Modal -->
    <div v-if="showAdd"
      class="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center z-50 p-0 sm:p-4">
      <div class="bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-lg max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">Buat Keluhan Baru</h2>
          <button @click="showAdd = false; resetForm()"
            class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Judul Keluhan</label>
            <input v-model="form.title" placeholder="Singkat dan jelas..."
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
              :class="formErrors.title ? 'border-red-400' : ''"/>
            <p v-if="formErrors.title" class="text-red-500 text-xs mt-1">{{ formErrors.title }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
            <div class="grid grid-cols-3 gap-2">
              <button v-for="cat in categories" :key="cat.value"
                @click="form.category = cat.value"
                :class="form.category === cat.value
                  ? 'border-blue-500 bg-blue-50 text-blue-700 ring-1 ring-blue-500'
                  : 'border-gray-200 text-gray-600 hover:border-gray-300'"
                class="border-2 rounded-xl p-2.5 text-sm font-medium transition-all flex flex-col items-center gap-1">
                <span class="text-xl">{{ cat.icon }}</span>
                <span class="text-xs">{{ cat.label }}</span>
              </button>
            </div>
            <p v-if="formErrors.category" class="text-red-500 text-xs mt-1">{{ formErrors.category }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Lengkap</label>
            <textarea v-model="form.description" rows="4"
              placeholder="Jelaskan keluhan Anda secara detail..."
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm resize-none focus:ring-2 focus:ring-blue-500 focus:outline-none"
              :class="formErrors.description ? 'border-red-400' : ''"/>
            <p v-if="formErrors.description" class="text-red-500 text-xs mt-1">{{ formErrors.description }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Lampiran (opsional)
            </label>
            <div @click="$refs.fileInput.click()"
              class="border-2 border-dashed border-gray-300 rounded-xl p-4 text-center cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition-all">
              <div v-if="attachPreview">
                <img :src="attachPreview" class="max-h-32 mx-auto rounded-lg object-cover"/>
                <p class="text-xs text-gray-400 mt-2">Klik untuk ganti</p>
              </div>
              <div v-else>
                <p class="text-2xl mb-1">📎</p>
                <p class="text-sm text-gray-500">Upload foto/bukti keluhan</p>
                <p class="text-xs text-gray-400">Maks 5MB</p>
              </div>
            </div>
            <input ref="fileInput" type="file" accept="image/*,application/pdf"
              class="hidden" @change="onAttach"/>
          </div>
        </div>
        <div class="p-5 pt-0 flex gap-3">
          <button @click="showAdd = false; resetForm()"
            class="flex-1 border border-gray-200 py-3 rounded-xl text-sm text-gray-600">
            Batal
          </button>
          <button @click="submit" :disabled="submitting"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-3 rounded-xl text-sm font-semibold">
            {{ submitting ? 'Mengirim...' : 'Kirim Keluhan' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="selected"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">Detail Keluhan</h2>
          <button @click="selected = null" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <!-- Status progress -->
          <div class="bg-gray-50 rounded-xl p-4">
            <div class="flex justify-between items-center mb-3">
              <p class="text-sm font-medium text-gray-700">Status Penanganan</p>
              <span :class="statusClass(selected.status)"
                class="text-xs px-2 py-1 rounded-full font-medium">
                {{ statusLabel(selected.status) }}
              </span>
            </div>
            <div class="flex gap-1 mb-2">
              <div v-for="(step, i) in progressSteps" :key="i"
                :class="stepDone(selected.status, i) ? step.color : 'bg-gray-200'"
                class="flex-1 h-2 rounded-full transition-all"/>
            </div>
            <div class="flex justify-between text-xs text-gray-400 mt-1">
              <span>Dikirim</span>
              <span>Diproses</span>
              <span>Selesai</span>
              <span>Ditutup</span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <p class="text-xs text-gray-400">No. Tiket</p>
              <p class="font-mono text-sm text-gray-700">{{ selected.ticket_number }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Kategori</p>
              <p class="text-sm text-gray-700 capitalize">{{ selected.category }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Prioritas</p>
              <span :class="priorityClass(selected.priority)"
                class="text-xs px-2 py-0.5 rounded-full capitalize">
                {{ selected.priority }}
              </span>
            </div>
            <div>
              <p class="text-xs text-gray-400">Tanggal Dibuat</p>
              <p class="text-sm text-gray-700">{{ formatDate(selected.created_at) }}</p>
            </div>
          </div>

          <div>
            <p class="text-xs text-gray-400 mb-1">Judul</p>
            <p class="text-sm font-medium text-gray-800">{{ selected.title }}</p>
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

          <div v-if="selected.assignee">
            <p class="text-xs text-gray-400 mb-1">Ditangani Oleh</p>
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                <span class="text-blue-700 text-sm">{{ selected.assignee?.name?.charAt(0) }}</span>
              </div>
              <p class="text-sm text-gray-700">{{ selected.assignee?.name }}</p>
            </div>
          </div>

          <div v-if="selected.resolved_at">
            <p class="text-xs text-gray-400 mb-1">Diselesaikan Pada</p>
            <p class="text-sm text-gray-700">{{ formatDate(selected.resolved_at) }}</p>
          </div>

          <!-- Rating -->
          <div v-if="selected.status === 'resolved' && !selected.rating"
            class="bg-blue-50 rounded-xl p-4">
            <p class="text-sm font-medium text-gray-700 mb-2">Beri Penilaian</p>
            <div class="flex gap-2 mb-3">
              <button v-for="r in 5" :key="r"
                @click="rating = r"
                :class="r <= rating ? 'text-yellow-400' : 'text-gray-300'"
                class="text-2xl transition-all hover:scale-110">
                ★
              </button>
            </div>
            <textarea v-model="feedback" rows="2" placeholder="Komentar (opsional)..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-blue-500 focus:outline-none mb-2"/>
            <button @click="submitRating" :disabled="!rating"
              class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2 rounded-lg text-sm font-medium">
              Kirim Penilaian
            </button>
          </div>

          <div v-if="selected.rating" class="bg-green-50 rounded-xl p-3">
            <p class="text-xs text-gray-500 mb-1">Penilaian Anda</p>
            <div class="flex gap-0.5">
              <span v-for="r in 5" :key="r"
                :class="r <= selected.rating ? 'text-yellow-400' : 'text-gray-300'"
                class="text-lg">★</span>
            </div>
            <p v-if="selected.feedback" class="text-xs text-gray-500 mt-1 italic">
              "{{ selected.feedback }}"
            </p>
          </div>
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
const loading     = ref(false)
const submitting  = ref(false)
const showAdd     = ref(false)
const selected    = ref(null)
const previewImg  = ref(null)
const filterStatus = ref('')
const rating      = ref(0)
const feedback    = ref('')
const attachPreview = ref(null)
const formErrors  = ref({})

const form = ref({ title: '', category: '', description: '', attachment: null })

const categories = [
  { value: 'kebersihan', icon: '🧹', label: 'Kebersihan' },
  { value: 'keamanan',   icon: '🔒', label: 'Keamanan' },
  { value: 'fasilitas',  icon: '🏗️', label: 'Fasilitas' },
  { value: 'tagihan',    icon: '💰', label: 'Tagihan' },
  { value: 'lainnya',    icon: '📝', label: 'Lainnya' },
]

const progressSteps = [
  { color: 'bg-blue-500' },
  { color: 'bg-yellow-500' },
  { color: 'bg-green-500' },
  { color: 'bg-gray-500' },
]

const stepDone = (status, idx) => {
  const order = { open: 1, in_progress: 2, resolved: 3, closed: 4 }
  return (order[status] ?? 0) > idx
}

const progressLabel = (s) => ({
  open: 'Menunggu ditangani',
  in_progress: 'Sedang diproses',
  resolved: 'Telah diselesaikan',
  closed: 'Ditutup',
})[s] ?? s

const statusStats = computed(() => [
  { key: '', label: 'Semua', count: complaints.value.length, color: 'text-gray-700' },
  { key: 'open', label: 'Open', count: complaints.value.filter(c => c.status === 'open').length, color: 'text-yellow-600' },
  { key: 'in_progress', label: 'Diproses', count: complaints.value.filter(c => c.status === 'in_progress').length, color: 'text-blue-600' },
  { key: 'resolved', label: 'Selesai', count: complaints.value.filter(c => c.status === 'resolved').length, color: 'text-green-600' },
])

const formatDate = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'
const categoryIcon  = (c) => ({ kebersihan:'🧹', keamanan:'🔒', fasilitas:'🏗️', tagihan:'💰', lainnya:'📝' })[c] ?? '📝'
const categoryColor = (c) => ({ kebersihan:'bg-green-50', keamanan:'bg-orange-50', fasilitas:'bg-blue-50', tagihan:'bg-purple-50', lainnya:'bg-gray-50' })[c] ?? 'bg-gray-50'
const statusClass   = (s) => ({ open:'bg-yellow-100 text-yellow-700', in_progress:'bg-blue-100 text-blue-700', resolved:'bg-green-100 text-green-700', closed:'bg-gray-100 text-gray-500' })[s] ?? ''
const statusLabel   = (s) => ({ open:'Open', in_progress:'Diproses', resolved:'Selesai', closed:'Ditutup' })[s] ?? s
const priorityClass = (p) => ({ low:'bg-gray-100 text-gray-600', medium:'bg-yellow-100 text-yellow-700', high:'bg-orange-100 text-orange-700', urgent:'bg-red-100 text-red-700' })[p] ?? ''

const load = async () => {
  loading.value = true
  try {
    const params = filterStatus.value ? { status: filterStatus.value } : {}
    const { data } = await axios.get('/api/complaints', { params })
    complaints.value = data.data ?? data
  } finally { loading.value = false }
}

const onAttach = (e) => {
  const file = e.target.files[0]
  if (!file) return
  form.value.attachment = file
  if (file.type.startsWith('image/')) {
    attachPreview.value = URL.createObjectURL(file)
  } else {
    attachPreview.value = null
  }
}

const resetForm = () => {
  form.value = { title: '', category: '', description: '', attachment: null }
  attachPreview.value = null
  formErrors.value = {}
}

const submit = async () => {
  formErrors.value = {}
  if (!form.value.title) { formErrors.value.title = 'Judul wajib diisi'; return }
  if (!form.value.category) { formErrors.value.category = 'Pilih kategori'; return }
  if (!form.value.description) { formErrors.value.description = 'Deskripsi wajib diisi'; return }

  submitting.value = true
  try {
    const fd = new FormData()
    fd.append('title', form.value.title)
    fd.append('category', form.value.category)
    fd.append('description', form.value.description)
    if (form.value.attachment) fd.append('attachment', form.value.attachment)
    const { data } = await axios.post('/api/complaints', fd, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    toast.success(`Keluhan berhasil dibuat! No. tiket: ${data.ticket_number}`)
    showAdd.value = false
    resetForm()
    load()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal mengirim keluhan')
  } finally { submitting.value = false }
}

const submitRating = async () => {
  try {
    await axios.patch(`/api/complaints/${selected.value.id}/rate`, {
      rating: rating.value, feedback: feedback.value
    })
    selected.value.rating   = rating.value
    selected.value.feedback = feedback.value
    toast.success('Terima kasih atas penilaian Anda!')
  } catch { toast.error('Gagal mengirim penilaian') }
}

onMounted(load)
</script>