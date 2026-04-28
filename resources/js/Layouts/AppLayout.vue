<template>
  <div class="min-h-screen bg-gray-50 flex">
    <!-- Sidebar -->
    <aside
      :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
      class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-200 flex flex-col transition-transform duration-300 lg:translate-x-0 lg:static lg:inset-auto">

      <!-- Logo -->
      <div class="h-16 flex items-center px-6 border-b border-gray-100 flex-shrink-0">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
            <span class="text-white font-bold text-sm">V</span>
          </div>
          <div>
            <p class="font-bold text-gray-800">VBTPay</p>
            <p class="text-xs text-gray-400">Villa Bukit Tidar</p>
          </div>
        </div>
      </div>

      <!-- Nav -->
      <nav class="flex-1 p-3 space-y-0.5 overflow-y-auto">
        <Link v-for="item in navItems" :key="item.href" :href="item.href"
          :class="isActive(item.href)
            ? 'bg-blue-50 text-blue-700 font-medium'
            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-800'"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors">
          <span class="w-5 text-center">{{ item.icon }}</span>
          {{ item.label }}
        </Link>
      </nav>

      <!-- User -->
      <div class="p-3 border-t border-gray-100 flex-shrink-0">
        <div class="flex items-center gap-3 px-2 py-2">
          <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
            <span class="text-blue-700 font-semibold text-sm">{{ userInitial }}</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-800 truncate">{{ authStore.user?.name }}</p>
            <p class="text-xs text-gray-400 capitalize">{{ authStore.userRole }}</p>
          </div>
          <button @click="logout" title="Logout"
            class="text-gray-400 hover:text-red-500 transition-colors text-sm px-1">
            ⏏
          </button>
        </div>
      </div>
    </aside>

    <!-- Mobile overlay -->
    <div v-if="sidebarOpen" @click="sidebarOpen = false"
      class="fixed inset-0 bg-black/30 z-40 lg:hidden"/>

    <!-- Main content -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Topbar -->
      <header class="h-16 bg-white border-b border-gray-200 flex items-center px-4 lg:px-6 gap-4 sticky top-0 z-30 flex-shrink-0">
        <button @click="sidebarOpen = !sidebarOpen"
          class="lg:hidden text-gray-500 hover:text-gray-700 text-xl w-8 h-8 flex items-center justify-center">
          ☰
        </button>
        <h1 class="font-semibold text-gray-800 flex-1 text-sm lg:text-base">{{ title }}</h1>

        <!-- Notif bell -->
        <div class="relative">
          <button @click="showNotif = !showNotif"
            class="w-9 h-9 flex items-center justify-center text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors relative">
            🔔
            <span v-if="unreadCount > 0"
              class="absolute top-1 right-1 bg-red-500 text-white text-xs w-4 h-4 rounded-full flex items-center justify-center leading-none">
              {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
          </button>

          <!-- Dropdown -->
          <div v-if="showNotif"
            class="absolute right-0 top-11 w-80 bg-white border border-gray-200 rounded-xl shadow-lg z-50 overflow-hidden">
            <div class="p-3 border-b flex justify-between items-center">
              <span class="font-medium text-sm text-gray-700">Notifikasi</span>
              <button @click="markAllRead" class="text-xs text-blue-600 hover:underline">
                Tandai semua dibaca
              </button>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y">
              <div v-if="notifications.length === 0"
                class="p-6 text-center text-gray-400 text-sm">
                Tidak ada notifikasi
              </div>
              <div v-for="notif in notifications" :key="notif.id"
                :class="notif.read_at ? 'bg-white' : 'bg-blue-50'"
                class="p-3 hover:bg-gray-50 cursor-pointer transition-colors"
                @click="readNotif(notif)">
                <p class="text-sm font-medium text-gray-800 capitalize">
                  {{ (notif.data?.type ?? 'notifikasi').replace(/_/g, ' ') }}
                </p>
                <p class="text-xs text-gray-500 mt-0.5">
                  {{ notif.data?.title ?? notif.data?.from ?? '' }}
                </p>
                <p class="text-xs text-gray-400 mt-1">{{ timeAgo(notif.created_at) }}</p>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Page content -->
      <main class="flex-1 p-4 lg:p-6 overflow-auto">
        <slot/>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { useAuthStore } from '@/stores/auth'
import axios from 'axios'

defineProps({ title: { type: String, default: 'Dashboard' } })

const authStore = useAuthStore()
const page = usePage()
const sidebarOpen = ref(false)
const showNotif = ref(false)
const notifications = ref([])
const unreadCount = ref(0)

const userInitial = computed(() =>
  authStore.user?.name?.charAt(0)?.toUpperCase() ?? '?'
)

const navMap = {
  warga: [
    { href: '/dashboard', icon: '🏠', label: 'Dashboard' },
    { href: '/bills',     icon: '📄', label: 'Tagihan Saya' },
    { href: '/payments',  icon: '💳', label: 'Riwayat Bayar' },
    { href: '/complaints',icon: '📢', label: 'Keluhan' },
    { href: '/vendors',   icon: '🛠️', label: 'Layanan Vendor' },
  ],
  pengurus: [
    { href: '/dashboard',       icon: '🏠', label: 'Dashboard' },
    { href: '/admin/bills',     icon: '📄', label: 'Kelola Tagihan' },
    { href: '/admin/complaints',icon: '📢', label: 'Kelola Keluhan' },
    { href: '/admin/users',     icon: '👥', label: 'Kelola Pengguna' },
    { href: '/admin/vendors',   icon: '🛠️', label: 'Kelola Vendor' },
    { href: '/admin/pricing',   icon: '💰', label: 'Dynamic Pricing' },
    { href: '/admin/reports',   icon: '📊', label: 'Laporan' },
    { href: '/emergency',       icon: '🚨', label: 'Monitor Darurat' },
  ],
  bendahara: [
    { href: '/dashboard',          icon: '🏠', label: 'Dashboard' },
    { href: '/bendahara/payments', icon: '✅', label: 'Validasi Bayar' },
    { href: '/bendahara/reports',  icon: '📊', label: 'Laporan Keuangan' },
    { href: '/admin/bills',        icon: '📄', label: 'Kelola Tagihan' },
  ],
  satpam: [
    { href: '/dashboard',       icon: '🏠', label: 'Dashboard' },
    { href: '/satpam/emergency',icon: '🚨', label: 'Monitor Darurat' },
  ],
  vendor: [
  { href: '/vendor/dashboard', icon: '🏠', label: 'Dashboard' },
  { href: '/vendor/orders',    icon: '📦', label: 'Kelola Pesanan' },
  { href: '/vendor/profile',   icon: '👤', label: 'Profil Usaha' },
],
}

const navItems = computed(() => navMap[authStore.userRole] ?? navMap.warga)
const isActive = (href) => page.url === href || (href !== '/dashboard' && page.url.startsWith(href))

const logout = async () => {
  await authStore.logout()
  router.visit('/login')
}

const timeAgo = (d) => {
  const diff = Math.floor((Date.now() - new Date(d)) / 1000)
  if (diff < 60) return 'Baru saja'
  if (diff < 3600) return Math.floor(diff / 60) + ' menit lalu'
  if (diff < 86400) return Math.floor(diff / 3600) + ' jam lalu'
  return Math.floor(diff / 86400) + ' hari lalu'
}

const loadNotifications = async () => {
  try {
    const { data } = await axios.get('/api/notifications')
    notifications.value = data.data ?? []
    unreadCount.value = notifications.value.filter(n => !n.read_at).length
  } catch {}
}

const markAllRead = async () => {
  try {
    await axios.patch('/api/notifications/read-all')
    notifications.value = notifications.value.map(n => ({ ...n, read_at: new Date().toISOString() }))
    unreadCount.value = 0
  } catch {}
}

const readNotif = async (notif) => {
  if (!notif.read_at) {
    try {
      await axios.patch(`/api/notifications/${notif.id}/read`)
      notif.read_at = new Date().toISOString()
      unreadCount.value = Math.max(0, unreadCount.value - 1)
    } catch {}
  }
  showNotif.value = false
}

const closeNotifOnOutside = (e) => {
  if (!e.target.closest('.relative')) showNotif.value = false
}

onMounted(() => {
  loadNotifications()
  document.addEventListener('click', closeNotifOnOutside)
})
onBeforeUnmount(() => {
  document.removeEventListener('click', closeNotifOnOutside)
})
</script>