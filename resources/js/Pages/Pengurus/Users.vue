<template>
  <AppLayout title="Kelola Pengguna">
    <div class="space-y-4">

      <!-- Filter & Search -->
      <div class="bg-white rounded-xl border p-4 flex flex-wrap gap-3 items-center">
        <input v-model="search" @input="debounceLoad"
          placeholder="Cari nama atau email..."
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none w-52"/>
        <select v-model="filterRole" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Role</option>
          <option value="warga">Warga</option>
          <option value="pengurus">Pengurus</option>
          <option value="bendahara">Bendahara</option>
          <option value="satpam">Satpam</option>
          <option value="vendor">Vendor</option>
        </select>
        <div class="ml-auto flex gap-2">
          <button @click="exportCSV"
            class="border border-gray-200 text-gray-600 text-sm px-4 py-2 rounded-lg hover:bg-gray-50">
            📥 Export
          </button>
          <button @click="openAdd"
            class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg">
            + Tambah User
          </button>
        </div>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-5 gap-3">
        <div v-for="r in roleStats" :key="r.role"
          class="bg-white rounded-xl border p-3 text-center cursor-pointer hover:shadow-sm transition-all"
          :class="filterRole === r.role ? 'ring-2 ring-blue-500' : ''"
          @click="filterRole = r.role; load()">
          <p class="text-xl font-bold" :class="r.color">{{ r.count }}</p>
          <p class="text-xs text-gray-500 mt-0.5 capitalize">{{ r.role || 'Semua' }}</p>
        </div>
      </div>

      <!-- Tabel -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">Memuat...</div>
        <div v-else-if="users.length === 0" class="p-10 text-center">
          <p class="text-4xl mb-2">👥</p>
          <p class="text-gray-400 text-sm">Tidak ada pengguna ditemukan</p>
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Pengguna</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Kontak</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Alamat</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Role</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Status</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="u in users" :key="u.id" class="hover:bg-gray-50 transition-colors">
                <td class="p-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0"
                      :class="roleColor(u.roles?.[0]?.name)">
                      <span class="font-semibold text-sm">{{ u.name?.charAt(0)?.toUpperCase() }}</span>
                    </div>
                    <div>
                      <p class="font-medium text-gray-800">{{ u.name }}</p>
                      <p class="text-xs text-gray-400">{{ u.email }}</p>
                    </div>
                  </div>
                </td>
                <td class="p-4">
                  <p class="text-xs text-gray-600">{{ u.phone ?? '-' }}</p>
                  <p class="text-xs text-gray-400">WA: {{ u.whatsapp_number ?? '-' }}</p>
                </td>
                <td class="p-4">
                  <p class="text-xs text-gray-600">
                    {{ u.block_number && u.house_number
                      ? `Blok ${u.block_number} / No. ${u.house_number}`
                      : '-' }}
                  </p>
                </td>
                <td class="p-4">
                  <span :class="roleBadge(u.roles?.[0]?.name)"
                    class="text-xs px-2 py-1 rounded-full capitalize font-medium">
                    {{ u.roles?.[0]?.name ?? '-' }}
                  </span>
                </td>
                <td class="p-4">
                  <button @click="toggleActive(u)"
                    :class="u.is_active
                      ? 'bg-green-100 text-green-700 hover:bg-green-200'
                      : 'bg-red-100 text-red-700 hover:bg-red-200'"
                    class="text-xs px-2 py-1 rounded-full transition-colors">
                    {{ u.is_active ? '● Aktif' : '○ Nonaktif' }}
                  </button>
                </td>
                <td class="p-4">
                  <div class="flex gap-2">
                    <button @click="openEdit(u)"
                      class="text-blue-600 hover:text-blue-800 text-xs font-medium">
                      Edit
                    </button>
                    <button @click="confirmDelete(u)"
                      class="text-red-400 hover:text-red-600 text-xs">
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="p-4 border-t flex justify-between items-center">
          <p class="text-xs text-gray-500">
            {{ users.length }} dari {{ pagination.total }} pengguna
          </p>
          <div class="flex gap-1">
            <button v-for="p in Math.min(pagination.last_page, 7)" :key="p"
              @click="load(p)"
              :class="p === pagination.current_page
                ? 'bg-blue-600 text-white'
                : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
              class="w-8 h-8 rounded-lg text-xs transition-colors">
              {{ p }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="showModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">
            {{ editingUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}
          </h2>
          <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-xl">✕</button>
        </div>
        <div class="p-5 space-y-4">

          <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Nama Lengkap *
              </label>
              <input v-model="form.name" placeholder="Nama lengkap..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                :class="errors.name ? 'border-red-400' : ''"/>
              <p v-if="errors.name" class="text-red-500 text-xs mt-1">{{ errors.name }}</p>
            </div>

            <div class="col-span-2">
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Email *
              </label>
              <input v-model="form.email" type="email" placeholder="email@example.com"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                :class="errors.email ? 'border-red-400' : ''"/>
              <p v-if="errors.email" class="text-red-500 text-xs mt-1">{{ errors.email }}</p>
            </div>

            <div class="col-span-2">
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Password {{ editingUser ? '(kosongkan jika tidak diubah)' : '*' }}
              </label>
              <input v-model="form.password" type="password"
                :placeholder="editingUser ? 'Kosongkan jika tidak diubah' : 'Min. 6 karakter'"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                :class="errors.password ? 'border-red-400' : ''"/>
              <p v-if="errors.password" class="text-red-500 text-xs mt-1">{{ errors.password }}</p>
            </div>

            <div class="col-span-2">
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Role *
              </label>
              <div class="grid grid-cols-3 gap-2">
                <button v-for="r in roleOptions" :key="r.value"
                  type="button"
                  @click="form.role = r.value"
                  :class="form.role === r.value
                    ? 'border-blue-500 bg-blue-50 text-blue-700 ring-1 ring-blue-500'
                    : 'border-gray-200 text-gray-600 hover:border-gray-300'"
                  class="border-2 rounded-xl p-2.5 text-xs font-medium transition-all text-center">
                  <span class="text-lg block mb-0.5">{{ r.icon }}</span>
                  {{ r.label }}
                </button>
              </div>
              <p v-if="errors.role" class="text-red-500 text-xs mt-1">{{ errors.role }}</p>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                No. HP
              </label>
              <input v-model="form.phone" placeholder="08xx..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                WhatsApp
              </label>
              <input v-model="form.whatsapp_number" placeholder="08xx..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Blok
              </label>
              <input v-model="form.block_number" placeholder="A, B, C..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                No. Rumah
              </label>
              <input v-model="form.house_number" placeholder="01, 02..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>
          </div>

          <div v-if="errors.general"
            class="bg-red-50 border border-red-200 text-red-700 text-sm p-3 rounded-xl">
            {{ errors.general }}
          </div>
        </div>

        <div class="p-5 pt-0 flex gap-3">
          <button @click="closeModal"
            class="flex-1 border border-gray-200 py-3 rounded-xl text-sm text-gray-600 hover:bg-gray-50">
            Batal
          </button>
          <button @click="saveUser" :disabled="saving"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-3 rounded-xl text-sm font-semibold">
            {{ saving ? 'Menyimpan...' : (editingUser ? 'Simpan Perubahan' : 'Tambah Pengguna') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Delete Confirm -->
    <div v-if="deleteTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 text-center">
        <p class="text-4xl mb-3">⚠️</p>
        <h3 class="font-bold text-gray-800 mb-1">Hapus Pengguna?</h3>
        <p class="text-sm text-gray-500 mb-4">
          <strong>{{ deleteTarget.name }}</strong> akan dihapus permanen.
        </p>
        <div class="flex gap-3">
          <button @click="deleteTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm">
            Batal
          </button>
          <button @click="deleteUser"
            class="flex-1 bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-xl text-sm font-medium">
            Ya, Hapus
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
const users       = ref([])
const loading     = ref(false)
const saving      = ref(false)
const showModal   = ref(false)
const editingUser = ref(null)
const deleteTarget = ref(null)
const search      = ref('')
const filterRole  = ref('')
const errors      = ref({})
const pagination  = ref({ current_page: 1, last_page: 1, total: 0 })

let searchTimeout = null

const form = ref({
  name: '', email: '', password: '', role: 'warga',
  phone: '', whatsapp_number: '', block_number: '', house_number: '',
})

const roleOptions = [
  { value: 'warga',     icon: '🏠', label: 'Warga' },
  { value: 'pengurus',  icon: '👔', label: 'Pengurus' },
  { value: 'bendahara', icon: '💰', label: 'Bendahara' },
  { value: 'satpam',    icon: '🔒', label: 'Satpam' },
  { value: 'vendor',    icon: '🛠️', label: 'Vendor' },
]

const roleStats = computed(() => {
  const all = [
    { role: '',           color: 'text-gray-700' },
    { role: 'warga',      color: 'text-blue-600' },
    { role: 'pengurus',   color: 'text-purple-600' },
    { role: 'bendahara',  color: 'text-green-600' },
    { role: 'satpam',     color: 'text-orange-600' },
  ]
  return all.map(r => ({
    ...r,
    count: r.role === ''
      ? pagination.value.total
      : users.value.filter(u => u.roles?.[0]?.name === r.role).length,
  }))
})

const roleColor = (r) => ({
  warga:     'bg-blue-100 text-blue-700',
  pengurus:  'bg-purple-100 text-purple-700',
  bendahara: 'bg-green-100 text-green-700',
  satpam:    'bg-orange-100 text-orange-700',
  vendor:    'bg-gray-100 text-gray-700',
})[r] ?? 'bg-gray-100 text-gray-600'

const roleBadge = (r) => ({
  warga:     'bg-blue-100 text-blue-700',
  pengurus:  'bg-purple-100 text-purple-700',
  bendahara: 'bg-green-100 text-green-700',
  satpam:    'bg-orange-100 text-orange-700',
  vendor:    'bg-gray-100 text-gray-700',
})[r] ?? 'bg-gray-100 text-gray-600'

const debounceLoad = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => load(), 400)
}

const load = async (page = 1) => {
  loading.value = true
  try {
    const params = { page, per_page: 15 }
    if (search.value)     params.search = search.value
    if (filterRole.value) params.role   = filterRole.value

    const { data } = await axios.get('/api/users', { params })
    users.value = data.data ?? []
    pagination.value = {
      current_page: data.current_page ?? 1,
      last_page:    data.last_page ?? 1,
      total:        data.total ?? 0,
    }
  } catch (e) {
    toast.error('Gagal memuat data pengguna')
    console.error(e)
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  editingUser.value = null
  form.value = {
    name: '', email: '', password: '', role: 'warga',
    phone: '', whatsapp_number: '', block_number: '', house_number: '',
  }
  errors.value  = {}
  showModal.value = true
}

const openEdit = (u) => {
  editingUser.value = u
  form.value = {
    name:            u.name,
    email:           u.email,
    password:        '',
    role:            u.roles?.[0]?.name ?? 'warga',
    phone:           u.phone ?? '',
    whatsapp_number: u.whatsapp_number ?? '',
    block_number:    u.block_number ?? '',
    house_number:    u.house_number ?? '',
  }
  errors.value  = {}
  showModal.value = true
}

const closeModal = () => {
  showModal.value   = false
  editingUser.value = null
  errors.value      = {}
}

const saveUser = async () => {
  errors.value = {}

  // Validasi frontend
  if (!form.value.name)  { errors.value.name  = 'Nama wajib diisi'; return }
  if (!form.value.email) { errors.value.email = 'Email wajib diisi'; return }
  if (!editingUser.value && !form.value.password) {
    errors.value.password = 'Password wajib diisi untuk pengguna baru'
    return
  }
  if (!form.value.role)  { errors.value.role  = 'Pilih role'; return }

  saving.value = true
  try {
    const payload = { ...form.value }
    if (!payload.password) delete payload.password

    if (editingUser.value) {
      await axios.put(`/api/users/${editingUser.value.id}`, payload)
      toast.success('Pengguna berhasil diperbarui')
    } else {
      await axios.post('/api/users', payload)
      toast.success('Pengguna berhasil ditambahkan')
    }

    closeModal()
    load()
  } catch (e) {
    const errs = e.response?.data?.errors ?? {}
    if (Object.keys(errs).length > 0) {
      errors.value = {
        name:     errs.name?.[0],
        email:    errs.email?.[0],
        password: errs.password?.[0],
        role:     errs.role?.[0],
        general:  null,
      }
    } else {
      errors.value.general = e.response?.data?.message ?? 'Gagal menyimpan'
    }
  } finally {
    saving.value = false
  }
}

const toggleActive = async (u) => {
  try {
    await axios.put(`/api/users/${u.id}`, { is_active: !u.is_active })
    u.is_active = !u.is_active
    toast.success(u.is_active ? 'User diaktifkan' : 'User dinonaktifkan')
  } catch { toast.error('Gagal update status') }
}

const confirmDelete = (u) => { deleteTarget.value = u }

const deleteUser = async () => {
  try {
    await axios.delete(`/api/users/${deleteTarget.value.id}`)
    toast.success('Pengguna berhasil dihapus')
    deleteTarget.value = null
    load()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal menghapus')
  }
}

const exportCSV = () => {
  const headers = ['Nama','Email','Role','Blok','No. Rumah','HP','Status']
  const rows = users.value.map(u => [
    u.name, u.email,
    u.roles?.[0]?.name ?? '-',
    u.block_number ?? '-',
    u.house_number ?? '-',
    u.phone ?? '-',
    u.is_active ? 'Aktif' : 'Nonaktif',
  ])
  const csv = [headers, ...rows].map(r => r.join(',')).join('\n')
  const blob = new Blob([csv], { type: 'text/csv' })
  const url  = URL.createObjectURL(blob)
  const a    = document.createElement('a')
  a.href     = url
  a.download = `pengguna-vbtpay-${new Date().toLocaleDateString('id-ID')}.csv`
  a.click()
  URL.revokeObjectURL(url)
}

onMounted(load)
</script>