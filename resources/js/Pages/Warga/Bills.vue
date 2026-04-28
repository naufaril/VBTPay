<template>
  <AppLayout title="Tagihan Saya">
    <div class="space-y-4">
      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex flex-wrap gap-3">
        <select v-model="filters.status" @change="loadBills"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
          <option value="">Semua Status</option>
          <option value="unpaid">Belum Dibayar</option>
          <option value="paid">Sudah Dibayar</option>
          <option value="overdue">Terlambat</option>
        </select>
        <select v-model="filters.year" @change="loadBills"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
          <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>
      </div>

      <!-- List -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div v-if="loading" class="p-8 text-center text-gray-400">Memuat tagihan...</div>

        <div v-else-if="bills.length === 0" class="p-8 text-center text-gray-400">
          <p class="text-4xl mb-3">📭</p>
          <p>Tidak ada tagihan ditemukan</p>
        </div>

        <div v-else class="divide-y">
          <div v-for="bill in bills" :key="bill.id"
            class="p-4 flex items-center gap-4 hover:bg-gray-50 transition-colors">
            <!-- Icon -->
            <div :class="typeColor(bill.type)"
              class="w-12 h-12 rounded-xl flex items-center justify-center text-xl flex-shrink-0">
              {{ typeIcon(bill.type) }}
            </div>

            <!-- Info -->
            <div class="flex-1 min-w-0">
              <p class="font-medium text-gray-800 capitalize">Iuran {{ bill.type }}</p>
              <p class="text-sm text-gray-500">
                {{ monthName(bill.billing_month) }} {{ bill.billing_year }}
              </p>
              <p class="text-xs text-gray-400 mt-0.5">
                Jatuh tempo: {{ formatDate(bill.due_date) }}
              </p>
            </div>

            <!-- Amount + Status -->
            <div class="text-right flex-shrink-0">
              <p class="font-bold text-gray-900">{{ formatCurrency(bill.final_amount) }}</p>
              <span :class="statusClass(bill.status)"
                class="inline-block text-xs px-2 py-0.5 rounded-full mt-1 capitalize">
                {{ statusLabel(bill.status) }}
              </span>
            </div>

            <!-- Action -->
            <div class="flex-shrink-0">
              <button v-if="bill.status === 'unpaid' || bill.status === 'overdue'"
                @click="openPayment(bill)"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition-colors">
                Bayar
              </button>
              <button v-else-if="bill.status === 'paid'"
                @click="viewReceipt(bill)"
                class="border border-gray-300 text-gray-600 hover:bg-gray-50 text-sm px-4 py-2 rounded-lg transition-colors">
                Kwitansi
              </button>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="p-4 border-t flex justify-center gap-2">
          <button v-for="p in pagination.last_page" :key="p"
            @click="loadBills(p)"
            :class="p === pagination.current_page ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
            class="w-8 h-8 rounded-lg text-sm font-medium transition-colors">
            {{ p }}
          </button>
        </div>
      </div>
    </div>

    <!-- Payment Modal -->
    <PaymentModal v-if="selectedBill" :bill="selectedBill"
      @close="selectedBill = null"
      @success="onPaymentSuccess" />
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import PaymentModal from '@/Components/PaymentModal.vue'
import axios from 'axios'

const bills = ref([])
const loading = ref(false)
const selectedBill = ref(null)
const pagination = ref({ current_page: 1, last_page: 1 })
const filters = ref({ status: '', year: new Date().getFullYear() })
const years = [2024, 2025, 2026]

const monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
const monthName = (m) => monthNames[m] ?? m
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const formatCurrency = (n) => 'Rp ' + Number(n).toLocaleString('id-ID')

const typeIcon = (t) => ({ air: '💧', kebersihan: '🧹', keamanan: '🔒' })[t] ?? '📄'
const typeColor = (t) => ({ air: 'bg-blue-100', kebersihan: 'bg-green-100', keamanan: 'bg-orange-100' })[t] ?? 'bg-gray-100'
const statusClass = (s) => ({
  unpaid: 'bg-yellow-100 text-yellow-700',
  paid: 'bg-green-100 text-green-700',
  overdue: 'bg-red-100 text-red-700',
  waived: 'bg-gray-100 text-gray-600',
})[s] ?? 'bg-gray-100 text-gray-600'
const statusLabel = (s) => ({ unpaid: 'Belum Bayar', paid: 'Lunas', overdue: 'Terlambat', waived: 'Dibebaskan' })[s] ?? s

const loadBills = async (page = 1) => {
  loading.value = true
  try {
    const { data } = await axios.get('/api/bills', {
      params: { ...filters.value, page }
    })
    bills.value = data.data
    pagination.value = { current_page: data.current_page, last_page: data.last_page }
  } finally {
    loading.value = false
  }
}

const openPayment = (bill) => { selectedBill.value = bill }

const viewReceipt = (bill) => {
  window.open(`/api/bills/${bill.id}/receipt`, '_blank')
}

const onPaymentSuccess = () => {
  selectedBill.value = null
  loadBills()
}

onMounted(loadBills)
</script>