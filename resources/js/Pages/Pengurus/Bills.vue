<template>
  <AppLayout title="Kelola Tagihan">
    <div class="space-y-4">

      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex flex-wrap gap-3 items-center">
        <select v-model="filters.status" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Status</option>
          <option value="unpaid">Belum Dibayar</option>
          <option value="paid">Sudah Dibayar</option>
          <option value="overdue">Terlambat</option>
          <option value="waived">Dibebaskan</option>
        </select>
        <select v-model="filters.type" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Jenis</option>
          <option value="air">💧 Air</option>
          <option value="kebersihan">🧹 Kebersihan</option>
          <option value="keamanan">🔒 Keamanan</option>
        </select>
        <select v-model="filters.month" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option value="">Semua Bulan</option>
          <option v-for="(m,i) in monthNames.slice(1)" :key="i+1" :value="i+1">{{ m }}</option>
        </select>
        <select v-model="filters.year" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option v-for="y in [2024,2025,2026]" :key="y" :value="y">{{ y }}</option>
        </select>
        <input v-model="filters.search" @input="load()" placeholder="Cari nama warga..."
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none w-44"/>
        <button @click="showGenerate = true"
          class="ml-auto bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg flex items-center gap-2">
          ⚡ Generate Tagihan
        </button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-4 gap-3">
        <div v-for="s in statCards" :key="s.label"
          class="bg-white rounded-xl border p-4 text-center cursor-pointer hover:shadow-sm"
          :class="filters.status === s.filter ? 'ring-2 ring-blue-500' : ''"
          @click="filters.status = s.filter; load()">
          <p class="text-2xl font-bold" :class="s.color">{{ s.value }}</p>
          <p class="text-xs text-gray-500 mt-1">{{ s.label }}</p>
        </div>
      </div>

      <!-- Tabel -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">Memuat...</div>
        <div v-else-if="bills.length === 0" class="p-10 text-center">
          <p class="text-4xl mb-2">📭</p>
          <p class="text-gray-400 text-sm">Tidak ada tagihan ditemukan</p>
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Invoice</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Warga</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Jenis</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Periode</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase">Jumlah</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Jatuh Tempo</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Status</th>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="bill in bills" :key="bill.id" class="hover:bg-gray-50">
                <td class="p-4">
                  <p class="font-mono text-xs text-gray-600">{{ bill.invoice_number }}</p>
                </td>
                <td class="p-4">
                  <p class="font-medium text-gray-800">{{ bill.user?.name }}</p>
                  <p class="text-xs text-gray-400">
                    Blok {{ bill.user?.block_number }}/{{ bill.user?.house_number }}
                  </p>
                </td>
                <td class="p-4">
                  <span :class="typeColor(bill.type)"
                    class="text-xs px-2 py-1 rounded-full capitalize font-medium">
                    {{ typeIcon(bill.type) }} {{ bill.type }}
                  </span>
                </td>
                <td class="p-4 text-gray-600 text-xs">
                  {{ monthName(bill.billing_month) }} {{ bill.billing_year }}
                </td>
                <td class="p-4 text-right font-bold text-gray-900">
                  {{ formatCurrency(bill.final_amount) }}
                </td>
                <td class="p-4">
                  <p :class="bill.status === 'overdue' ? 'text-red-600 font-medium' : 'text-gray-600'"
                    class="text-xs">
                    {{ formatDate(bill.due_date) }}
                  </p>
                </td>
                <td class="p-4">
                  <span :class="statusClass(bill.status)"
                    class="text-xs px-2 py-1 rounded-full">
                    {{ statusLabel(bill.status) }}
                  </span>
                </td>
                <td class="p-4">
                  <div class="flex gap-2">
                    <button @click="viewDetail(bill)"
                      class="text-blue-600 hover:text-blue-800 text-xs font-medium">
                      Detail
                    </button>
                    <button v-if="['unpaid','overdue'].includes(bill.status)"
                      @click="waiveBill(bill)"
                      class="text-gray-400 hover:text-gray-600 text-xs">
                      Bebaskan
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
            {{ bills.length }} dari {{ pagination.total }} tagihan
          </p>
          <div class="flex gap-1">
            <button v-for="p in Math.min(pagination.last_page, 5)" :key="p"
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

    <!-- Generate Modal -->
    <div v-if="showGenerate"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">
        <h3 class="font-semibold text-gray-800 mb-1">Generate Tagihan Bulanan</h3>
        <p class="text-sm text-gray-500 mb-4">
          Buat tagihan air, kebersihan, dan keamanan untuk semua warga aktif.
        </p>
        <div class="grid grid-cols-2 gap-3 mb-4">
          <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Bulan</label>
            <select v-model="genForm.month"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
              <option v-for="(m,i) in monthNames.slice(1)" :key="i+1" :value="i+1">{{ m }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Tahun</label>
            <select v-model="genForm.year"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
              <option v-for="y in [2024,2025,2026]" :key="y" :value="y">{{ y }}</option>
            </select>
          </div>
        </div>
        <div v-if="genResult"
          class="mb-4 p-3 bg-green-50 border border-green-200 rounded-xl text-sm text-green-700">
          {{ genResult }}
        </div>
        <div class="flex gap-3">
          <button @click="showGenerate = false; genResult = ''"
            class="flex-1 border border-gray-200 py-2.5 rounded-xl text-sm text-gray-600">
            Tutup
          </button>
          <button @click="generateBills" :disabled="generating"
            class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2.5 rounded-xl text-sm font-medium">
            {{ generating ? 'Membuat...' : 'Generate' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="selectedBill"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-screen overflow-y-auto">
        <div class="p-5 border-b flex justify-between items-center sticky top-0 bg-white">
          <h2 class="font-semibold text-gray-800">Detail Tagihan</h2>
          <button @click="selectedBill = null" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <div class="p-5 space-y-3">
          <div class="grid grid-cols-2 gap-3 text-sm">
            <div>
              <p class="text-xs text-gray-400">Invoice</p>
              <p class="font-mono text-xs text-gray-700">{{ selectedBill.invoice_number }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Status</p>
              <span :class="statusClass(selectedBill.status)"
                class="text-xs px-2 py-0.5 rounded-full">
                {{ statusLabel(selectedBill.status) }}
              </span>
            </div>
            <div>
              <p class="text-xs text-gray-400">Warga</p>
              <p class="font-medium text-gray-800">{{ selectedBill.user?.name }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Blok/No</p>
              <p class="text-gray-700">{{ selectedBill.user?.block_number }}/{{ selectedBill.user?.house_number }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Jenis</p>
              <p class="capitalize text-gray-700">{{ selectedBill.type }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Periode</p>
              <p class="text-gray-700">{{ monthName(selectedBill.billing_month) }} {{ selectedBill.billing_year }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Jumlah</p>
              <p class="font-bold text-blue-600">{{ formatCurrency(selectedBill.final_amount) }}</p>
            </div>
            <div>
              <p class="text-xs text-gray-400">Jatuh Tempo</p>
              <p class="text-gray-700">{{ formatDate(selectedBill.due_date) }}</p>
            </div>
          </div>

          <div v-if="selectedBill.pricing_breakdown?.length" class="pt-3 border-t">
            <p class="text-xs font-semibold text-gray-600 mb-2">Rincian Harga</p>
            <div class="space-y-1">
              <div v-for="item in selectedBill.pricing_breakdown" :key="item.label"
                class="flex justify-between text-xs text-gray-600">
                <span>{{ item.label }}</span>
                <span class="font-medium">{{ formatCurrency(item.amount) }}</span>
              </div>
            </div>
          </div>

          <div v-if="selectedBill.payment" class="pt-3 border-t">
            <p class="text-xs font-semibold text-gray-600 mb-2">Info Pembayaran</p>
            <div class="grid grid-cols-2 gap-2 text-xs text-gray-600">
              <div>
                <p class="text-gray-400">Metode</p>
                <p class="capitalize">{{ selectedBill.payment.method }}</p>
              </div>
              <div>
                <p class="text-gray-400">Status</p>
                <p class="capitalize">{{ selectedBill.payment.status }}</p>
              </div>
              <div>
                <p class="text-gray-400">Tanggal Bayar</p>
                <p>{{ formatDate(selectedBill.payment.paid_at) }}</p>
              </div>
              <div>
                <p class="text-gray-400">Jumlah Dibayar</p>
                <p class="font-medium">{{ formatCurrency(selectedBill.payment.amount) }}</p>
              </div>
            </div>
          </div>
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
const bills      = ref([])
const loading    = ref(false)
const generating = ref(false)
const showGenerate = ref(false)
const selectedBill = ref(null)
const genResult  = ref('')
const pagination = ref({ current_page: 1, last_page: 1, total: 0 })

const filters = ref({
  status: '', type: '', month: '',
  year: new Date().getFullYear(), search: ''
})
const genForm = ref({
  month: new Date().getMonth() + 1,
  year:  new Date().getFullYear(),
})

const monthNames = ['','Januari','Februari','Maret','April','Mei','Juni',
  'Juli','Agustus','September','Oktober','November','Desember']

const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const formatDate  = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const monthName   = (m) => monthNames[m] ?? m
const typeIcon    = (t) => ({ air:'💧', kebersihan:'🧹', keamanan:'🔒' })[t] ?? '📄'
const typeColor   = (t) => ({ air:'bg-blue-100 text-blue-700', kebersihan:'bg-green-100 text-green-700', keamanan:'bg-orange-100 text-orange-700' })[t] ?? 'bg-gray-100 text-gray-600'
const statusClass = (s) => ({ unpaid:'bg-yellow-100 text-yellow-700', paid:'bg-green-100 text-green-700', overdue:'bg-red-100 text-red-700', waived:'bg-gray-100 text-gray-500' })[s] ?? ''
const statusLabel = (s) => ({ unpaid:'Belum Bayar', paid:'Lunas', overdue:'Terlambat', waived:'Dibebaskan' })[s] ?? s

const statCards = computed(() => [
  { label: 'Total', value: pagination.value.total, color: 'text-gray-700', filter: '' },
  { label: 'Belum Bayar', value: bills.value.filter(b => b.status === 'unpaid').length, color: 'text-yellow-600', filter: 'unpaid' },
  { label: 'Terlambat', value: bills.value.filter(b => b.status === 'overdue').length, color: 'text-red-600', filter: 'overdue' },
  { label: 'Lunas', value: bills.value.filter(b => b.status === 'paid').length, color: 'text-green-600', filter: 'paid' },
])

const load = async (page = 1) => {
  loading.value = true
  try {
    const params = { ...filters.value, page, per_page: 15 }
    Object.keys(params).forEach(k => !params[k] && delete params[k])
    const { data } = await axios.get('/api/bills/all', { params })
    bills.value = data.data ?? []
    pagination.value = {
      current_page: data.current_page ?? 1,
      last_page:    data.last_page ?? 1,
      total:        data.total ?? 0,
    }
  } catch { toast.error('Gagal memuat tagihan') }
  finally { loading.value = false }
}

const generateBills = async () => {
  generating.value = true
  genResult.value  = ''
  try {
    const { data } = await axios.post('/api/bills/generate', genForm.value)
    genResult.value = data.message
    toast.success(data.message)
    load()
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal generate tagihan')
  } finally { generating.value = false }
}

const viewDetail = async (bill) => {
  try {
    const { data } = await axios.get(`/api/bills/${bill.id}`)
    selectedBill.value = data
  } catch { selectedBill.value = bill }
}

const waiveBill = async (bill) => {
  if (!confirm(`Bebaskan tagihan ${bill.invoice_number}?`)) return
  try {
    await axios.patch(`/api/bills/${bill.id}/waive`)
    bill.status = 'waived'
    toast.success('Tagihan berhasil dibebaskan')
  } catch { toast.error('Gagal membebaskan tagihan') }
}

onMounted(load)
</script>