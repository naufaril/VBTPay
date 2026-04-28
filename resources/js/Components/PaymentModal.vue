<template>
  <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
      <!-- Header -->
      <div class="p-5 border-b flex justify-between items-center">
        <h2 class="font-semibold text-gray-800">Bayar Tagihan</h2>
        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 text-xl">✕</button>
      </div>

      <!-- Bill Detail -->
      <div class="p-5 bg-gray-50 border-b">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-sm text-gray-500 capitalize">Iuran {{ bill.type }}</p>
            <p class="font-medium text-gray-800">{{ monthName(bill.billing_month) }} {{ bill.billing_year }}</p>
          </div>
          <p class="text-xl font-bold text-blue-600">{{ formatCurrency(bill.final_amount) }}</p>
        </div>

        <!-- Pricing breakdown -->
        <div v-if="bill.pricing_breakdown?.length" class="mt-3 space-y-1">
          <div v-for="item in bill.pricing_breakdown" :key="item.label"
            class="flex justify-between text-xs text-gray-500">
            <span>{{ item.label }}</span>
            <span>{{ formatCurrency(item.amount) }}</span>
          </div>
        </div>
      </div>

      <!-- Form -->
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Metode Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button v-for="m in methods" :key="m.value"
              @click="form.method = m.value"
              :class="form.method === m.value
                ? 'border-blue-500 bg-blue-50 text-blue-700'
                : 'border-gray-200 text-gray-600 hover:border-gray-300'"
              class="border-2 rounded-lg p-3 text-sm font-medium text-center transition-all">
              {{ m.icon }} {{ m.label }}
            </button>
          </div>
        </div>

        <div v-if="form.method === 'transfer' || form.method === 'qris'">
          <label class="block text-sm font-medium text-gray-700 mb-1">Upload Bukti Pembayaran</label>
          <div @click="$refs.fileInput.click()"
            class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center cursor-pointer hover:border-blue-400 transition-colors">
            <div v-if="previewUrl">
              <img :src="previewUrl" class="max-h-32 mx-auto rounded-lg object-cover"/>
              <p class="text-xs text-gray-500 mt-2">Klik untuk ganti</p>
            </div>
            <div v-else>
              <p class="text-3xl mb-1">📎</p>
              <p class="text-sm text-gray-500">Klik untuk upload bukti</p>
              <p class="text-xs text-gray-400">JPG, PNG max 2MB</p>
            </div>
          </div>
          <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onFileChange"/>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
          <input v-model="form.notes" type="text" placeholder="No. referensi atau catatan lain..."
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"/>
        </div>
      </div>

      <!-- Footer -->
      <div class="p-5 pt-0 flex gap-3">
        <button @click="$emit('close')"
          class="flex-1 border border-gray-300 text-gray-700 py-2.5 rounded-lg text-sm hover:bg-gray-50">
          Batal
        </button>
        <button @click="submit" :disabled="!form.method || loading"
          class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-2.5 rounded-lg text-sm font-medium transition-colors">
          {{ loading ? 'Mengirim...' : 'Kirim Pembayaran' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { useToast } from 'vue-toastification'

const props = defineProps({ bill: Object })
const emit = defineEmits(['close', 'success'])
const toast = useToast()

const loading = ref(false)
const previewUrl = ref(null)
const form = ref({ method: '', notes: '', proof_image: null })

const methods = [
  { value: 'transfer', icon: '🏦', label: 'Transfer Bank' },
  { value: 'qris', icon: '📱', label: 'QRIS' },
  { value: 'cash', icon: '💵', label: 'Tunai' },
  { value: 'midtrans', icon: '💳', label: 'Midtrans' },
]

const monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
const monthName = (m) => monthNames[m] ?? m
const formatCurrency = (n) => 'Rp ' + Number(n).toLocaleString('id-ID')

const onFileChange = (e) => {
  const file = e.target.files[0]
  if (!file) return
  form.value.proof_image = file
  previewUrl.value = URL.createObjectURL(file)
}

const submit = async () => {
  loading.value = true
  try {
    const fd = new FormData()
    fd.append('bill_id', props.bill.id)
    fd.append('amount', props.bill.final_amount)
    fd.append('method', form.value.method)
    if (form.value.notes) fd.append('notes', form.value.notes)
    if (form.value.proof_image) fd.append('proof_image', form.value.proof_image)

    await axios.post('/api/payments', fd, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    toast.success('Pembayaran berhasil dikirim, menunggu konfirmasi bendahara')
    emit('success')
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Gagal mengirim pembayaran')
  } finally {
    loading.value = false
  }
}
</script>