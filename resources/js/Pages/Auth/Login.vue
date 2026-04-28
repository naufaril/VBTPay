<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-600 to-blue-800 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-8">
      <div class="text-center mb-8">
        <div class="w-16 h-16 bg-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <span class="text-white font-bold text-3xl">V</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-800">VBTPay</h1>
        <p class="text-gray-400 text-sm mt-1">Villa Bukit Tidar</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wide">
            Email
          </label>
          <input v-model="form.email" type="email"
            placeholder="pengurus@vbtpay.com"
            class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"/>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wide">
            Password
          </label>
          <div class="relative">
            <input v-model="form.password"
              :type="showPass ? 'text' : 'password'"
              placeholder="••••••••"
              class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 pr-12"/>
            <button type="button" @click="showPass = !showPass"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">
              {{ showPass ? '🙈' : '👁️' }}
            </button>
          </div>
        </div>

        <div v-if="errorMsg"
          class="bg-red-50 border border-red-200 text-red-700 text-sm p-3 rounded-xl">
          {{ errorMsg }}
        </div>

        <div v-if="successMsg"
          class="bg-green-50 border border-green-200 text-green-700 text-sm p-3 rounded-xl">
          {{ successMsg }}
        </div>

        <button type="submit" :disabled="loading"
          class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-semibold py-3 rounded-xl text-sm transition-all">
          <span v-if="loading" class="flex items-center justify-center gap-2">
            <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
            </svg>
            {{ loadingMsg }}
          </span>
          <span v-else>Masuk</span>
        </button>
      </form>

      <p class="text-center text-xs text-gray-400 mt-6">
        © {{ new Date().getFullYear() }} Villa Bukit Tidar
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import axios from 'axios'

const authStore  = useAuthStore()
const loading    = ref(false)
const loadingMsg = ref('Memproses...')
const showPass   = ref(false)
const errorMsg   = ref('')
const successMsg = ref('')
const form = ref({ email: '', password: '' })

const roleRedirect = {
  pengurus:  '/dashboard',
  bendahara: '/bendahara/payments',
  satpam:    '/satpam/emergency',
  vendor:    '/vendor/orders',
  warga:     '/dashboard',
}

const submit = async () => {
  if (!form.value.email || !form.value.password) {
    errorMsg.value = 'Email dan password wajib diisi'
    return
  }

  loading.value    = true
  loadingMsg.value = 'Menghubungi server...'
  errorMsg.value   = ''
  successMsg.value = ''

  try {
    const { data } = await axios.post('/api/login', {
      email:    form.value.email.trim(),
      password: form.value.password,
    }, {
      headers: {
        'Accept':       'application/json',
        'Content-Type': 'application/json',
      },
    })

    // Simpan token & user
    loadingMsg.value = 'Login berhasil, menyiapkan...'
    localStorage.setItem('vbtpay_token', data.token)
    localStorage.setItem('vbtpay_user', JSON.stringify(data.user))
    axios.defaults.headers.common['Authorization'] = `Bearer ${data.token}`
    authStore.user = data.user

    const role = data.user?.roles?.[0]?.name ?? 'warga'
    const dest = roleRedirect[role] ?? '/dashboard'

    successMsg.value = `Login berhasil! Mengarahkan ke halaman ${role}...`
    loadingMsg.value = 'Mengalihkan halaman...'

    // Redirect paksa
    setTimeout(() => {
      window.location.href = dest
    }, 800)

  } catch (e) {
    loading.value = false
    const status  = e.response?.status
    const resData = e.response?.data

    if (!e.response) {
      errorMsg.value = 'Tidak dapat terhubung ke server. Pastikan "php artisan serve" berjalan.'
      return
    }

    if (status === 422) {
      const errs = resData?.errors ?? {}
      errorMsg.value = errs.email?.[0] ?? errs.password?.[0] ?? resData?.message ?? 'Data tidak valid'
    } else if (status === 401) {
      errorMsg.value = 'Email atau password salah'
    } else if (status === 403) {
      errorMsg.value = resData?.message ?? 'Akun tidak aktif'
    } else {
      errorMsg.value = resData?.message ?? `Terjadi kesalahan (${status})`
    }
  }
}
</script>