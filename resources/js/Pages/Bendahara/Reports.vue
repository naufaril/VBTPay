<template>
  <AppLayout title="Laporan Keuangan">
    <div class="space-y-5">
      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex flex-wrap gap-3 items-center">
        <div class="flex items-center gap-2">
          <label class="text-sm text-gray-600 font-medium">Tahun:</label>
          <select v-model="year" @change="load()"
            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
            <option v-for="y in [2024,2025,2026]" :key="y" :value="y">{{ y }}</option>
          </select>
        </div>
        <button @click="exportCSV"
          class="ml-auto bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-lg flex items-center gap-2">
          📥 Export CSV
        </button>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Tagihan</p>
          <p class="text-lg font-bold text-gray-800 mt-1">{{ formatCurrency(summary.total_billed) }}</p>
          <p class="text-xs text-gray-400 mt-0.5">seluruh tahun {{ year }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Terkumpul</p>
          <p class="text-lg font-bold text-green-600 mt-1">{{ formatCurrency(summary.total_collected) }}</p>
          <p class="text-xs text-gray-400 mt-0.5">{{ collectionPct }}% tingkat koleksi</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Belum Terkumpul</p>
          <p class="text-lg font-bold text-red-500 mt-1">{{ formatCurrency(summary.total_outstanding) }}</p>
          <p class="text-xs text-gray-400 mt-0.5">{{ summary.overdue_count }} tagihan terlambat</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Warga</p>
          <p class="text-lg font-bold text-blue-600 mt-1">{{ summary.total_warga }}</p>
          <p class="text-xs text-gray-400 mt-0.5">warga aktif</p>
        </div>
      </div>

      <!-- Progress per jenis -->
      <div class="bg-white rounded-xl border p-5">
        <h2 class="font-semibold text-gray-800 mb-4">Realisasi per Jenis Tagihan</h2>
        <div class="space-y-4">
          <div v-for="type in typeBreakdown" :key="type.key">
            <div class="flex justify-between items-center mb-1.5">
              <div class="flex items-center gap-2">
                <span>{{ type.icon }}</span>
                <span class="text-sm font-medium text-gray-700 capitalize">{{ type.key }}</span>
              </div>
              <div class="text-right">
                <span class="text-sm font-bold text-gray-800">{{ formatCurrency(type.collected) }}</span>
                <span class="text-xs text-gray-400 ml-1">/ {{ formatCurrency(type.total) }}</span>
              </div>
            </div>
            <div class="bg-gray-100 rounded-full h-2.5">
              <div :class="type.color" class="h-2.5 rounded-full transition-all duration-700"
                :style="`width: ${type.pct}%`"/>
            </div>
            <p class="text-xs text-gray-400 mt-0.5 text-right">{{ type.pct }}%</p>
          </div>
        </div>
      </div>

      <!-- Tabel detail bulanan -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b">
          <h2 class="font-semibold text-gray-800">Rekap Bulanan {{ year }}</h2>
        </div>
        <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">Memuat...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase tracking-wide">Bulan</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Tagihan</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase tracking-wide">Terkumpul</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase tracking-wide">Belum</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase tracking-wide">Jumlah</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase tracking-wide">%</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="row in monthly" :key="row.billing_month"
                class="hover:bg-gray-50 transition-colors">
                <td class="p-4 font-medium text-gray-800">{{ monthName(row.billing_month) }}</td>
                <td class="p-4 text-right text-gray-600">{{ formatCurrency(row.total_billed) }}</td>
                <td class="p-4 text-right font-medium text-green-600">{{ formatCurrency(row.total_collected) }}</td>
                <td class="p-4 text-right text-red-500">
                  {{ formatCurrency(Number(row.total_billed) - Number(row.total_collected)) }}
                </td>
                <td class="p-4 text-right text-gray-600">{{ row.total_bills }} tagihan</td>
                <td class="p-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <div class="w-20 bg-gray-100 rounded-full h-1.5">
                      <div class="bg-green-500 h-1.5 rounded-full"
                        :style="`width: ${row.total_billed > 0 ? Math.round((row.total_collected/row.total_billed)*100) : 0}%`"/>
                    </div>
                    <span class="text-xs text-gray-600 w-8 text-right font-medium">
                      {{ row.total_billed > 0 ? Math.round((Number(row.total_collected)/Number(row.total_billed))*100) : 0 }}%
                    </span>
                  </div>
                </td>
              </tr>
              <tr v-if="monthly.length === 0">
                <td colspan="6" class="p-8 text-center text-gray-400">Belum ada data untuk tahun {{ year }}</td>
              </tr>
            </tbody>
            <!-- Total row -->
            <tfoot v-if="monthly.length > 0" class="bg-gray-50 border-t-2 border-gray-200">
              <tr>
                <td class="p-4 font-bold text-gray-800">TOTAL</td>
                <td class="p-4 text-right font-bold text-gray-800">{{ formatCurrency(summary.total_billed) }}</td>
                <td class="p-4 text-right font-bold text-green-600">{{ formatCurrency(summary.total_collected) }}</td>
                <td class="p-4 text-right font-bold text-red-500">{{ formatCurrency(Number(summary.total_billed) - Number(summary.total_collected)) }}</td>
                <td class="p-4 text-right font-bold text-gray-700">{{ totalBills }} tagihan</td>
                <td class="p-4 text-right font-bold text-blue-600">{{ collectionPct }}%</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'

const year    = ref(new Date().getFullYear())
const loading = ref(false)
const summary = ref({ total_billed: 0, total_collected: 0, total_outstanding: 0, overdue_count: 0, total_warga: 0 })
const monthly = ref([])

const monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']
const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const monthName = (m) => monthNames[m] ?? m

const collectionPct = computed(() =>
  summary.value.total_billed > 0
    ? Math.round((summary.value.total_collected / summary.value.total_billed) * 100)
    : 0
)

const totalBills = computed(() => monthly.value.reduce((s, r) => s + Number(r.total_bills ?? 0), 0))

const typeBreakdown = computed(() => {
  const types = [
    { key: 'air',        icon: '💧', color: 'bg-blue-500' },
    { key: 'kebersihan', icon: '🧹', color: 'bg-green-500' },
    { key: 'keamanan',   icon: '🔒', color: 'bg-orange-500' },
  ]
  return types.map(t => {
    const total     = Number(summary.value[`${t.key}_total`] ?? 0)
    const collected = Number(summary.value[`${t.key}_collected`] ?? 0)
    return { ...t, total, collected, pct: total > 0 ? Math.round((collected / total) * 100) : 0 }
  })
})

const load = async () => {
  loading.value = true
  try {
    const { data } = await axios.get('/api/reports/collection', { params: { year: year.value } })
    summary.value = data.summary ?? {}
    monthly.value = data.monthly ?? []
  } finally { loading.value = false }
}

const exportCSV = () => {
  const headers = ['Bulan','Total Tagihan','Terkumpul','Belum Terkumpul','Jumlah Tagihan','Persentase']
  const rows = monthly.value.map(r => [
    monthName(r.billing_month),
    r.total_billed,
    r.total_collected,
    Number(r.total_billed) - Number(r.total_collected),
    r.total_bills,
    r.total_billed > 0 ? Math.round((r.total_collected / r.total_billed) * 100) + '%' : '0%',
  ])
  const csv = [headers, ...rows].map(r => r.join(',')).join('\n')
  const blob = new Blob([csv], { type: 'text/csv' })
  const url  = URL.createObjectURL(blob)
  const a    = document.createElement('a')
  a.href     = url
  a.download = `laporan-vbtpay-${year.value}.csv`
  a.click()
  URL.revokeObjectURL(url)
}

onMounted(load)
</script>