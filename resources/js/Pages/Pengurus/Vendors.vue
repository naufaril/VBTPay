<template>
  <AppLayout title="Kelola Vendor">
    <div class="space-y-4">

      <div class="flex justify-between items-center">
        <p class="text-sm text-gray-500">Kelola vendor dan layanan perumahan</p>
        <button @click="openAdd"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg flex items-center gap-2">
          + Tambah Vendor
        </button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-blue-600">{{ vendors.length }}</p>
          <p class="text-xs text-gray-500 mt-1">Total Vendor</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ activeCount }}</p>
          <p class="text-xs text-gray-500 mt-1">Vendor Aktif</p>
        </div>
        <div class="bg-white rounded-xl border p-4 text-center">
          <p class="text-2xl font-bold text-orange-500">{{ totalOrders }}</p>
          <p class="text-xs text-gray-500 mt-1">Total Pesanan</p>
        </div>
      </div>

      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex gap-3 flex-wrap">
        <select v-model="filterCat"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Kategori</option>
          <option value="kebersihan">Kebersihan</option>
          <option value="keamanan">Keamanan</option>
          <option value="taman">Taman</option>
          <option value="listrik">Listrik</option>
          <option value="plumbing">Plumbing</option>
          <option value="lainnya">Lainnya</option>
        </select>
        <select v-model="filterStatus"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Status</option>
          <option value="active">Aktif</option>
          <option value="inactive">Nonaktif</option>
        </select>
      </div>

      <!-- Grid Vendor -->
      <div v-if="loading" class="bg-white rounded-xl border p-8 text-center text-gray-400 text-sm">
        Memuat vendor...
      </div>
      <div v-else-if="filteredVendors.length === 0"
        class="bg-white rounded-xl border p-10 text-center">
        <p class="text-4xl mb-2">🛠️</p>
        <p class="text-gray-400 text-sm">Belum ada vendor terdaftar</p>
      </div>
      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="v in filteredVendors" :key="v.id"
          class="bg-white rounded-xl border overflow-hidden hover:shadow-md transition-all">
          <!-- Header -->
          <div class="p-4 border-b flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
              <div :class="catColor(v.category)"
                class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl flex-shrink-0">
                {{ catIcon(v.category) }}
              </div>
              <div>
                <p class="font-semibold text-gray-800">{{ v.name }}</p>
                <p class="text-xs text-gray-500 capitalize">{{ v.category }}</p>
                <p v-if="v.user" class="text-xs text-blue-600 mt-0.5">
                  👤 {{ v.user?.name ?? 'Akun terhubung' }}
                </p>
                <p v-else class="text-xs text-gray-400 mt-0.5">
                  Belum ada akun
                </p>
              </div>
            </div>
            <span :class="v.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
              class="text-xs px-2 py-1 rounded-full flex-shrink-0">
              {{ v.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>

          <!-- Body -->
          <div class="p-4">
            <p class="text-sm text-gray-500 line-clamp-2 mb-3">
              {{ v.description ?? 'Tidak ada deskripsi' }}
            </p>
            <div class="flex items-center justify-between text-xs text-gray-400 mb-4">
              <span>📞 {{ v.phone ?? '-' }}</span>
              <span>📦 {{ v.orders_count ?? 0 }} pesanan</span>
            </div>

            <!-- Actions -->
            <div class="grid grid-cols-3 gap-2">
              <button @click="openEdit(v)"
                class="border border-gray-200 text-gray-600 py-2 rounded-lg text-xs hover:bg-gray-50 transition-colors">
                ✏️ Edit
              </button>
              <button @click="openLinkAccount(v)"
                :class="v.user ? 'border-blue-200 text-blue-600 hover:bg-blue-50' : 'border-orange-200 text-orange-600 hover:bg-orange-50'"
                class="border py-2 rounded-lg text-xs transition-colors">
                {{ v.user ? '🔗 Ganti Akun' : '🔗 Link Akun' }}
              </button>
              <button @click="toggleVendor(v)"
                :class="v.is_active
                  ? 'border-red-200 text-red-600 hover:bg-red-50'
                  : 'border-green-200 text-green-600 hover:bg-green-50'"
                class="border py-2 rounded-lg text-xs transition-colors">
                {{ v.is_active ? '🔴 Off' : '🟢 On' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Vendor Modal -->
    <div v-if="showModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">
            {{ editingVendor ? 'Edit Vendor' : 'Tambah Vendor Baru' }}
          </h2>
          <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-xl">✕</button>
        </div>
        <div class="p-5 space-y-4">

          <!-- Opsi: vendor existing atau buat baru dengan akun -->
          <div v-if="!editingVendor" class="grid grid-cols-2 gap-3">
            <button @click="createMode = 'vendor_only'"
              :class="createMode === 'vendor_only'
                ? 'border-blue-500 bg-blue-50 text-blue-700 ring-1 ring-blue-500'
                : 'border-gray-200 text-gray-600'"
              class="border-2 rounded-xl p-3 text-sm font-medium transition-all text-center">
              <p class="text-2xl mb-1">🏪</p>
              <p>Vendor Saja</p>
              <p class="text-xs text-gray-400 mt-0.5">Tanpa akun login</p>
            </button>
            <button @click="createMode = 'with_account'"
              :class="createMode === 'with_account'
                ? 'border-blue-500 bg-blue-50 text-blue-700 ring-1 ring-blue-500'
                : 'border-gray-200 text-gray-600'"
              class="border-2 rounded-xl p-3 text-sm font-medium transition-all text-center">
              <p class="text-2xl mb-1">👤</p>
              <p>Vendor + Akun</p>
              <p class="text-xs text-gray-400 mt-0.5">Buat akun login sekaligus</p>
            </button>
          </div>

          <div class="space-y-3">
            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Nama Vendor *
              </label>
              <input v-model="vendorForm.name" placeholder="Nama usaha vendor..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Kategori Layanan *
              </label>
              <div class="grid grid-cols-3 gap-2">
                <button v-for="cat in categories" :key="cat.value"
                  type="button"
                  @click="vendorForm.category = cat.value"
                  :class="vendorForm.category === cat.value
                    ? 'border-blue-500 bg-blue-50 text-blue-700 ring-1 ring-blue-500'
                    : 'border-gray-200 text-gray-600 hover:border-gray-300'"
                  class="border-2 rounded-xl p-2 text-xs font-medium transition-all text-center">
                  <span class="text-lg block mb-0.5">{{ cat.icon }}</span>
                  {{ cat.label }}
                </button>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                Deskripsi Layanan
              </label>
              <textarea v-model="vendorForm.description" rows="2"
                placeholder="Jelaskan layanan yang ditawarkan..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm resize-none focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                  No. HP
                </label>
                <input v-model="vendorForm.phone" placeholder="08xx..."
                  class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">
                  WhatsApp
                </label>
                <input v-model="vendorForm.whatsapp_number" placeholder="08xx..."
                  class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
              </div>
            </div>
          </div>

          <!-- Akun untuk vendor (hanya kalau createMode === 'with_account') -->
          <div v-if="createMode === 'with_account' && !editingVendor"
            class="border-t pt-4 space-y-3">
            <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide">
              Data Akun Login Vendor
            </p>
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Nama Pemilik</label>
              <input v-model="accountForm.name" placeholder="Nama pemilik akun..."
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Email *</label>
              <input v-model="accountForm.email" type="email" placeholder="email@example.com"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Password *</label>
              <input v-model="accountForm.password" type="password" placeholder="Min. 6 karakter"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>
          </div>

          <div v-if="formError"
            class="bg-red-50 border border-red-200 text-red-700 text-sm p-3 rounded-xl">
            {{ formError }}
          </div>
        </div>

        <div class="p-5 pt-0 flex gap-3">
          <button @click="closeModal"
            class="flex-1 border border-gray-200 py-3 rounded-xl text-sm text-gray-600 hover:bg-gray-50">
            Batal
          </button>
          <button @click="saveVendor" :disabled="saving"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-3 rounded-xl text-sm font-semibold">
            {{ saving ? 'Menyimpan...' : (editingVendor ? 'Simpan Perubahan' : 'Tambah Vendor') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Link Account Modal -->
    <div v-if="linkTarget"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="font-semibold text-gray-800 mb-1">Link Akun ke Vendor</h3>
        <p class="text-sm text-gray-500 mb-4">{{ linkTarget.name }}</p>

        <div class="space-y-3">
          <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">
              Pilih Akun Vendor Existing
            </label>
            <select v-model="linkUserId"
              class="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
              <option value="">-- Pilih akun --</option>
              <option v-for="u in vendorUsers" :key="u.id" :value="u.id">
                {{ u.name }} ({{ u.email }})
              </option>
            </select>
          </div>

          <div class="text-center text-xs text-gray-400">— atau —</div>

          <div class="border border-dashed border-gray-300 rounded-xl p-3 space-y-2">
            <p class="text-xs font-medium text-gray-600">Buat Akun Baru</p>
            <input v-model="newAccountForm.name" placeholder="Nama..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            <input v-model="newAccountForm.email" type="email" placeholder="Email..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            <input v-model="newAccountForm.password" type="password" placeholder="Password..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
          </div>
        </div>

        <div class="flex gap-2 mt-4">
          <button @click="linkTarget = null"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm">Batal</button>
          <button @click="doLinkAccount" :disabled="savingLink"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2.5 rounded-xl text-sm font-medium">
            {{ savingLink ? 'Menyimpan...' : 'Link Akun' }}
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
const vendors      = ref([])
const vendorUsers  = ref([])
const loading      = ref(false)
const saving       = ref(false)
const savingLink   = ref(false)
const showModal    = ref(false)
const editingVendor = ref(null)
const linkTarget   = ref(null)
const linkUserId   = ref('')
const filterCat    = ref('')
const filterStatus = ref('')
const createMode   = ref('vendor_only')
const formError    = ref('')

const vendorForm = ref({
  name: '', category: 'kebersihan', description: '',
  phone: '', whatsapp_number: '',
})

const accountForm = ref({
  name: '', email: '', password: '',
})

const newAccountForm = ref({
  name: '', email: '', password: '',
})

const categories = [
  { value: 'kebersihan', icon: '🧹', label: 'Kebersihan' },
  { value: 'keamanan',   icon: '🔒', label: 'Keamanan' },
  { value: 'taman',      icon: '🌿', label: 'Taman' },
  { value: 'listrik',    icon: '⚡', label: 'Listrik' },
  { value: 'plumbing',   icon: '🔧', label: 'Plumbing' },
  { value: 'lainnya',    icon: '🛠️', label: 'Lainnya' },
]

const catIcon  = (c) => ({ kebersihan:'🧹', keamanan:'🔒', taman:'🌿', listrik:'⚡', plumbing:'🔧', lainnya:'🛠️' })[c] ?? '🛠️'
const catColor = (c) => ({ kebersihan:'bg-green-100', keamanan:'bg-orange-100', taman:'bg-emerald-100', listrik:'bg-yellow-100', plumbing:'bg-blue-100', lainnya:'bg-gray-100' })[c] ?? 'bg-gray-100'

const filteredVendors = computed(() =>
  vendors.value.filter(v => {
    if (filterCat.value && v.category !== filterCat.value) return false
    if (filterStatus.value === 'active' && !v.is_active) return false
    if (filterStatus.value === 'inactive' && v.is_active) return false
    return true
  })
)

const activeCount  = computed(() => vendors.value.filter(v => v.is_active).length)
const totalOrders  = computed(() => vendors.value.reduce((s, v) => s + (v.orders_count ?? 0), 0))

const load = async () => {
  loading.value = true
  try {
    const { data } = await axios.get('/api/vendors/all')
    vendors.value = data
  } catch { vendors.value = [] }
  finally { loading.value = false }
}

const loadVendorUsers = async () => {
  try {
    const { data } = await axios.get('/api/users', { params: { role: 'vendor', per_page: 100 } })
    vendorUsers.value = data.data ?? []
  } catch {}
}

const openAdd = () => {
  editingVendor.value = null
  createMode.value    = 'vendor_only'
  vendorForm.value    = { name:'', category:'kebersihan', description:'', phone:'', whatsapp_number:'' }
  accountForm.value   = { name:'', email:'', password:'' }
  formError.value     = ''
  showModal.value     = true
}

const openEdit = (v) => {
  editingVendor.value = v
  vendorForm.value = {
    name:            v.name,
    category:        v.category,
    description:     v.description ?? '',
    phone:           v.phone ?? '',
    whatsapp_number: v.whatsapp_number ?? '',
  }
  formError.value = ''
  showModal.value = true
}

const closeModal = () => {
  showModal.value     = false
  editingVendor.value = null
  formError.value     = ''
}

const saveVendor = async () => {
  if (!vendorForm.value.name) { formError.value = 'Nama vendor wajib diisi'; return }
  if (!vendorForm.value.category) { formError.value = 'Pilih kategori'; return }

  if (createMode.value === 'with_account' && !editingVendor.value) {
    if (!accountForm.value.email)    { formError.value = 'Email akun wajib diisi'; return }
    if (!accountForm.value.password) { formError.value = 'Password akun wajib diisi'; return }
  }

  saving.value = true
  formError.value = ''

  try {
    if (editingVendor.value) {
      // Update vendor
      await axios.put(`/api/vendors/${editingVendor.value.id}`, vendorForm.value)
      toast.success('Vendor berhasil diperbarui')
    } else if (createMode.value === 'with_account') {
      // Buat akun user vendor dulu
      const userRes = await axios.post('/api/users', {
        name:     accountForm.value.name || vendorForm.value.name,
        email:    accountForm.value.email,
        password: accountForm.value.password,
        role:     'vendor',
      })
      const userId = userRes.data.user?.id

      // Buat vendor dan link ke user
      await axios.post('/api/vendors', {
        ...vendorForm.value,
        user_id: userId,
      })
      toast.success('Vendor dan akun berhasil dibuat')
    } else {
      // Buat vendor saja
      await axios.post('/api/vendors', vendorForm.value)
      toast.success('Vendor berhasil ditambahkan')
    }

    closeModal()
    load()
  } catch (e) {
    formError.value = e.response?.data?.message ?? 'Gagal menyimpan vendor'
  } finally {
    saving.value = false
  }
}

const openLinkAccount = async (v) => {
  linkTarget.value   = v
  linkUserId.value   = v.user_id ?? ''
  newAccountForm.value = { name: v.name, email: '', password: '' }
  await loadVendorUsers()
}

const doLinkAccount = async () => {
  savingLink.value = true
  try {
    let userId = linkUserId.value

    // Kalau ada data akun baru, buat dulu
    if (!userId && newAccountForm.value.email && newAccountForm.value.password) {
      const res = await axios.post('/api/users', {
        name:     newAccountForm.value.name || linkTarget.value.name,
        email:    newAccountForm.value.email,
        password: newAccountForm.value.password,
        role:     'vendor',
      })
      userId = res.data.user?.id
    }

    if (!userId) {
      toast.error('Pilih akun atau isi data akun baru')
      return
    }

    // Update vendor dengan user_id
    await axios.put(`/api/vendors/${linkTarget.value.id}`, { user_id: userId })
    toast.success('Akun berhasil dihubungkan ke vendor')
    linkTarget.value = null
    load()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal menghubungkan akun')
  } finally {
    savingLink.value = false
  }
}

const toggleVendor = async (v) => {
  try {
    await axios.put(`/api/vendors/${v.id}`, { is_active: !v.is_active })
    v.is_active = !v.is_active
    toast.success(`Vendor ${v.is_active ? 'diaktifkan' : 'dinonaktifkan'}`)
  } catch { toast.error('Gagal update status') }
}

onMounted(load)
</script>