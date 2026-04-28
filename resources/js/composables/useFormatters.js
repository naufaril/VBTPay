export const useCurrency = () => ({
  formatCurrency: (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID'),
})

export const useDate = () => ({
  formatDate: (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-',
  formatDateTime: (d) => d ? new Date(d).toLocaleString('id-ID') : '-',
  monthName: (m) => ['','Januari','Februari','Maret','April','Mei','Juni',
    'Juli','Agustus','September','Oktober','November','Desember'][m] ?? m,
  timeAgo: (d) => {
    const diff = Math.floor((Date.now() - new Date(d)) / 1000)
    if (diff < 60) return 'Baru saja'
    if (diff < 3600) return Math.floor(diff / 60) + ' menit lalu'
    if (diff < 86400) return Math.floor(diff / 3600) + ' jam lalu'
    return Math.floor(diff / 86400) + ' hari lalu'
  },
})