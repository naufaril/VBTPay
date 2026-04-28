<template>
  <AppLayout title="Profil Vendor">
    <div class="space-y-5">

      <!-- Profile Card -->
      <div class="bg-white rounded-2xl border overflow-hidden">
        <div class="bg-gradient-to-r from-purple-600 to-purple-700 p-6 text-white">
          <div class="flex items-center gap-4">
            <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center text-3xl">
              {{ catIcon(vendor.category) }}
            </div>
            <div>
              <p class="text-xl font-bold">{{ vendor.name ?? authStore.user?.name }}</p>
              <p class="text-purple-200 capitalize">{{ vendor.category ?? 'Vendor' }}</p>
              <span :class="vendor.is_active ? 'bg-green-400' : 'bg-red-400'"
                class="text-xs px-2 py-0.5 rounded-full text-white mt-1 inline-block">
                {{ vendor.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>
          </div>
        </div>

        <div class="p-5 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
              Nama Usaha
            </label>
            <input v-model="form.name"
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none"/>
          </div>

          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
              Kategori Layanan
            </label>
            <select v-model="form.category"
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none">
              <option value="kebersihan">🧹 Kebersihan</option>
              <option value="keamanan">🔒 Keamanan</option>
              <option value="taman">🌿 Taman</option>
              <option value="listrik">⚡ Listrik</option>
              <option value="plumbing">🔧 Plumbing</option>
              <option value="lainnya">🛠️ Lainnya</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
              Deskripsi Layanan
            </label>
            <textarea v-model="form.description" rows="3" placeholder="Jelaskan layanan yang Anda tawarkan..."
              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm resize-none focus:ring-2 focus:ring-purple-500 focus:outline-none"/>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
                No. HP
              </label>
              <input v-model="form.phone"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
                WhatsApp
              </label>
              <input v-model="form.whatsapp"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none"/>
            </div>
          </div>

          <button @click="saveProfile" :disabled="saving"
            class="w-full bg-purple-600 hover:bg-purple-700 disabled:opacity-50 text-white py-3 rounded-xl text-sm font-semibold transition-colors">
            {{ saving ? 'Menyimpan...' : 'Simpan Profil' }}
          </button>
        </div>
      </div>

      <!-- Statistik Layanan -->
      <div class="bg-white rounded-xl border p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Statistik Layanan</h2>
        <div class="grid grid-cols-3 gap-4">
          <div class="text-center">
            <p class="text-2xl font-bold text-purple-600">{{ serviceStats.total }}</p>
            <p class="text-xs text-gray-500 mt-1">Total Pesanan</p>
          </div>
          <div class="text-center">
            <p class="text-2xl font-bold text-green-600">{{ serviceStats.completed }}</p>
            <p class="text-xs text-gray-500 mt-1">Diselesaikan</p>
          </div>
          <div class="text-center">
            <p class="text-2xl font-bold text-blue-600">{{ serviceStats.rate }}%</p>
            <p class="text-xs text-gray-500 mt-1">Tingkat Selesai</p>
          </div>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useAuthStore } from '@/stores/auth'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast     = useToast()
const authStore = useAuthStore()
const vendor    = ref({})
const saving    = ref(false)
const form      = ref({ name: '', category: '', description: '', phone: '', whatsapp: '' })
const serviceStats = ref({ total: 0, completed: 0, rate: 0 })

const catIcon = (c) => ({ kebersihan:'🧹', keamanan:'🔒', taman:'🌿', listrik:'⚡', plumbing:'🔧', lainnya:'🛠️' })[c] ?? '🛠️'

const load = async () => {
  try {
    const { data } = await axios.get('/api/vendor/profile')
    vendor.value = data
    form.value = {
      name:        data.name ?? '',
      category:    data.category ?? '',
      description: data.description ?? '',
      phone:       data.phone ?? '',
      whatsapp:    data.whatsapp_number ?? '',
    }
    // Hitung stats dari orders
    const ordersRes = await axios.get('/api/vendor-orders/my-vendor')
    const orders = ordersRes.data.data ?? []
    const completed = orders.filter(o => o.status === 'completed').length
    serviceStats.value = {
      total:     orders.length,
      completed,
      rate:      orders.length > 0 ? Math.round((completed / orders.length) * 100) : 0,
    }
  } catch (e) { console.error(e) }
}

const saveProfile = async () => {
  saving.value = true
  try {
    await axios.put('/api/vendor/profile', form.value)
    toast.success('Profil berhasil disimpan')
    load()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal menyimpan')
  } finally { saving.value = false }
}

onMounted(load)
</script>