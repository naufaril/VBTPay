<template>
  <AppLayout title="Dynamic Pricing">
    <div class="space-y-4">
      <div class="flex justify-between items-center">
        <p class="text-sm text-gray-500">Kelola aturan harga tagihan bulanan</p>
        <button @click="showAdd = true"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg">
          + Tambah Aturan
        </button>
      </div>

      <div class="grid gap-4">
        <div v-for="rule in rules" :key="rule.id"
          class="bg-white rounded-xl border p-5">
          <div class="flex items-start justify-between">
            <div>
              <div class="flex items-center gap-2 mb-1">
                <span :class="typeColor(rule.bill_type)"
                  class="text-xs px-2 py-0.5 rounded-full font-medium capitalize">
                  {{ rule.bill_type }}
                </span>
                <span :class="rule.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'"
                  class="text-xs px-2 py-0.5 rounded-full">
                  {{ rule.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>
              <h3 class="font-semibold text-gray-800">{{ rule.name }}</h3>
              <p class="text-sm text-gray-500 mt-0.5">{{ rule.description }}</p>
            </div>
            <div class="text-right flex-shrink-0">
              <p class="text-xl font-bold text-blue-600">{{ formatCurrency(rule.base_price) }}</p>
              <p class="text-xs text-gray-400">per bulan</p>
            </div>
          </div>
          <div class="mt-3 pt-3 border-t grid grid-cols-3 gap-3 text-xs text-gray-500">
            <div>
              <p class="text-gray-400">Tipe Aturan</p>
              <p class="font-medium text-gray-700 capitalize">{{ rule.rule_type }}</p>
            </div>
            <div>
              <p class="text-gray-400">Berlaku Dari</p>
              <p class="font-medium text-gray-700">{{ formatDate(rule.effective_from) }}</p>
            </div>
            <div>
              <p class="text-gray-400">Berlaku Sampai</p>
              <p class="font-medium text-gray-700">{{ rule.effective_until ? formatDate(rule.effective_until) : 'Tidak terbatas' }}</p>
            </div>
          </div>
          <div class="flex gap-2 mt-3">
            <button @click="generateBills(rule.bill_type)"
              class="bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs px-3 py-1.5 rounded-lg border border-blue-200">
              Generate Tagihan Bulan Ini
            </button>
            <button @click="toggleRule(rule)"
              :class="rule.is_active ? 'text-red-600 border-red-200 hover:bg-red-50' : 'text-green-600 border-green-200 hover:bg-green-50'"
              class="text-xs px-3 py-1.5 rounded-lg border">
              {{ rule.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
          </div>
        </div>
        <div v-if="rules.length === 0" class="bg-white rounded-xl border p-10 text-center text-gray-400 text-sm">
          Belum ada aturan harga
        </div>
      </div>
    </div>

    <!-- Add Modal -->
    <div v-if="showAdd" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
        <div class="p-5 border-b flex justify-between items-center">
          <h2 class="font-semibold text-gray-800">Tambah Aturan Harga</h2>
          <button @click="showAdd = false" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <div class="p-5 space-y-3">
          <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Nama Aturan</label>
            <input v-model="form.name" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Jenis Tagihan</label>
              <select v-model="form.bill_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                <option value="air">Air</option>
                <option value="kebersihan">Kebersihan</option>
                <option value="keamanan">Keamanan</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Tipe Aturan</label>
              <select v-model="form.rule_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                <option value="fixed">Fixed</option>
                <option value="percentage">Persentase</option>
                <option value="tiered">Berjenjang</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Harga Dasar (Rp)</label>
              <input v-model="form.base_price" type="number" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1">Berlaku Dari</label>
              <input v-model="form.effective_from" type="date" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Deskripsi</label>
            <textarea v-model="form.description" rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-blue-500 focus:outline-none"/>
          </div>
        </div>
        <div class="p-5 pt-0 flex gap-3">
          <button @click="showAdd = false" class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm text-gray-600">Batal</button>
          <button @click="saveRule" :disabled="saving"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2.5 rounded-xl text-sm font-medium">
            {{ saving ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const toast = useToast()
const rules   = ref([])
const showAdd = ref(false)
const saving  = ref(false)
const form = ref({ name: '', bill_type: 'air', rule_type: 'fixed', base_price: '', effective_from: new Date().toISOString().split('T')[0], description: '' })

const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const typeColor = (t) => ({ air: 'bg-blue-100 text-blue-700', kebersihan: 'bg-green-100 text-green-700', keamanan: 'bg-orange-100 text-orange-700' })[t] ?? ''

const load = async () => {
  try {
    const { data } = await axios.get('/api/pricing-rules')
    rules.value = data
  } catch {}
}

const saveRule = async () => {
  saving.value = true
  try {
    await axios.post('/api/pricing-rules', form.value)
    toast.success('Aturan harga berhasil ditambahkan')
    showAdd.value = false
    load()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal menyimpan')
  } finally { saving.value = false }
}

const toggleRule = async (rule) => {
  try {
    await axios.put(`/api/pricing-rules/${rule.id}`, { is_active: !rule.is_active })
    rule.is_active = !rule.is_active
    toast.success('Status aturan diperbarui')
  } catch { toast.error('Gagal update') }
}

const generateBills = async (type) => {
  const month = new Date().getMonth() + 1
  const year  = new Date().getFullYear()
  try {
    const { data } = await axios.post('/api/bills/generate', { month, year })
    toast.success(data.message)
  } catch (e) { toast.error(e.response?.data?.message ?? 'Gagal generate tagihan') }
}

onMounted(load)
</script>