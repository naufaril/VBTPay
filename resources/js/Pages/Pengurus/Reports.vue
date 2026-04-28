<template>
  <AppLayout title="Laporan Keuangan">
    <div class="space-y-5">
      <!-- Filter -->
      <div class="bg-white rounded-xl border p-4 flex gap-3 items-center">
        <label class="text-sm text-gray-600 font-medium">Tahun:</label>
        <select v-model="year" @change="load()"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
          <option v-for="y in [2024,2025,2026]" :key="y" :value="y">{{ y }}</option>
        </select>
      </div>

      <!-- Summary -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Tagihan</p>
          <p class="text-lg font-bold text-gray-800 mt-1">{{ formatCurrency(summary.total_billed) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Terkumpul</p>
          <p class="text-lg font-bold text-green-600 mt-1">{{ formatCurrency(summary.total_collected) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Belum Terkumpul</p>
          <p class="text-lg font-bold text-red-500 mt-1">{{ formatCurrency(summary.total_outstanding) }}</p>
        </div>
        <div class="bg-white rounded-xl border p-4">
          <p class="text-xs text-gray-500 uppercase tracking-wide">Warga Terlambat</p>
          <p class="text-lg font-bold text-orange-500 mt-1">{{ summary.overdue_count }}</p>
        </div>
      </div>

      <!-- Tabel bulanan -->
      <div class="bg-white rounded-xl border overflow-hidden">
        <div class="p-4 border-b">
          <h2 class="font-semibold text-gray-800">Rekap Per Bulan {{ year }}</h2>
        </div>
        <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">Memuat...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="text-left p-4 text-xs font-semibold text-gray-500 uppercase">Bulan</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase">Total Tagihan</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase">Terkumpul</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase">Belum</th>
                <th class="text-right p-4 text-xs font-semibold text-gray-500 uppercase">%</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="row in monthly" :key="row.billing_month" class="hover:bg-gray-50">
                <td class="p-4 font-medium text-gray-800">{{ monthName(row.billing_month) }}</td>
                <td class="p-4 text-right text-gray-600">{{ formatCurrency(row.total_billed) }}</td>
                <td class="p-4 text-right text-green-600 font-medium">{{ formatCurrency(row.total_collected) }}</td>
                <td class="p-4 text-right text-red-500">{{ formatCurrency(row.total_billed - row.total_collected) }}</td>
                <td class="p-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <div class="w-16 bg-gray-100 rounded-full h-1.5">
                      <div class="bg-green-500 h-1.5 rounded-full"
                        :style="`width: ${row.total_billed > 0 ? Math.round((row.total_collected/row.total_billed)*100) : 0}%`"/>
                    </div>
                    <span class="text-xs text-gray-600 w-8 text-right">
                      {{ row.total_billed > 0 ? Math.round((row.total_collected/row.total_billed)*100) : 0 }}%
                    </span>
                  </div>
                </td>
              </tr>
              <tr v-if="monthly.length === 0">
                <td colspan="5" class="p-8 text-center text-gray-400">Belum ada data</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'

const year    = ref(new Date().getFullYear())
const loading = ref(false)
const summary = ref({ total_billed: 0, total_collected: 0, total_outstanding: 0, overdue_count: 0 })
const monthly = ref([])

const formatCurrency = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')
const monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']
const monthName = (m) => monthNames[m] ?? m

const load = async () => {
  loading.value = true
  try {
    const { data } = await axios.get('/api/reports/collection', { params: { year: year.value } })
    summary.value = data.summary ?? {}
    monthly.value = data.monthly ?? []
  } finally { loading.value = false }
}

onMounted(load)
</script>