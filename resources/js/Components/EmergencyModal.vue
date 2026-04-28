<template>
  <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
      <div class="bg-red-600 text-white p-5 rounded-t-2xl">
        <h2 class="text-xl font-bold">🚨 Laporkan Keadaan Darurat</h2>
        <p class="text-sm text-red-100 mt-1">Satpam dan pengurus akan segera dihubungi</p>
      </div>
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Darurat</label>
          <select v-model="form.type" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500">
            <option value="medical">🏥 Medis</option>
            <option value="fire">🔥 Kebakaran</option>
            <option value="security">🔒 Keamanan</option>
            <option value="accident">⚠️ Kecelakaan</option>
            <option value="other">❓ Lainnya</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan (opsional)</label>
          <textarea v-model="form.description" rows="3"
            class="w-full border rounded-lg px-3 py-2 text-sm resize-none focus:ring-2 focus:ring-red-500"
            placeholder="Jelaskan situasi darurat..."></textarea>
        </div>
        <div v-if="locationLoading" class="text-sm text-gray-500 flex items-center gap-2">
          <span class="animate-spin">⏳</span> Mendapatkan lokasi...
        </div>
        <div v-else-if="form.latitude" class="text-sm text-green-600">
          ✓ Lokasi berhasil didapat
        </div>
      </div>
      <div class="p-5 pt-0 flex gap-3">
        <button @click="$emit('close')" class="flex-1 border border-gray-300 text-gray-700 py-2 rounded-lg text-sm hover:bg-gray-50">
          Batal
        </button>
        <button @click="submit" :disabled="loading"
          class="flex-1 bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white py-2 rounded-lg text-sm font-medium">
          {{ loading ? 'Mengirim...' : 'Kirim Darurat!' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useEmergencyStore } from '@/stores/emergency'

const emit = defineEmits(['close'])
const emergencyStore = useEmergencyStore()
const loading = ref(false)
const locationLoading = ref(true)
const form = ref({ type: 'other', description: '', latitude: null, longitude: null })

onMounted(() => {
  navigator.geolocation?.getCurrentPosition(
    (pos) => {
      form.value.latitude = pos.coords.latitude
      form.value.longitude = pos.coords.longitude
      locationLoading.value = false
    },
    () => { locationLoading.value = false }
  )
})

const submit = async () => {
  loading.value = true
  await emergencyStore.trigger(form.value)
  loading.value = false
  emit('close')
}
</script>