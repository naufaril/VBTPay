# VBTPay — Sistem Pembayaran Bulanan Perumahan Villa Bukit Tidar

![Laravel](https://img.shields.io/badge/Laravel-11-red?logo=laravel)
![Vue.js](https://img.shields.io/badge/Vue.js-3-green?logo=vue.js)
![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-4-blue?logo=tailwindcss)
![License](https://img.shields.io/badge/License-MIT-yellow)

Sistem pembayaran bulanan berbasis web untuk pengelolaan iuran air, kebersihan, dan keamanan Perumahan Villa Bukit Tidar (VBT). Dibangun dengan **Laravel 11** + **Vue.js 3** + **Inertia.js**.

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Teknologi](#teknologi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi](#instalasi)
- [Konfigurasi](#konfigurasi)
- [Struktur Direktori](#struktur-direktori)
- [Akun Demo](#akun-demo)
- [Use Case per Role](#use-case-per-role)
- [Pengujian Kualitas](#pengujian-kualitas)

---

## Fitur Utama

| Fitur | Deskripsi |
|-------|-----------|
| **Dynamic Pricing** | Harga tagihan otomatis menyesuaikan musim, konsumsi, dan keterlambatan |
| **Transparency Dashboard** | Dashboard real-time untuk semua role dengan grafik koleksi bulanan |
| **E-Complaint + Auto Ticketing** | Sistem keluhan dengan auto-generate tiket dan auto-assign ke pengurus |
| **Emergency System** | Panic button terintegrasi dengan notifikasi real-time ke satpam |
| **Multi-Role Ecosystem** | 5 role: Warga, Pengurus, Bendahara, Satpam, Vendor |
| **Vendor & Service Marketplace** | Warga bisa memesan layanan vendor langsung dari aplikasi |
| **Auto Reminder Multi-Channel** | Pengingat tagihan otomatis via Email + WhatsApp |
| **Kwitansi PDF Otomatis** | Generate kwitansi PDF setelah pembayaran dikonfirmasi |

---

## Teknologi

### Backend
- **Laravel 11** — PHP Framework
- **Laravel Sanctum** — API Authentication (Token-based)
- **Spatie Laravel Permission** — Role & Permission Management
- **Laravel Reverb** — WebSocket (Real-time)
- **Barryvdh DomPDF** — Generate PDF Kwitansi
- **MySQL** — Database

### Frontend
- **Vue.js 3** — JavaScript Framework
- **Inertia.js** — SPA Bridge (Laravel ↔ Vue)
- **Tailwind CSS v4** — Utility-first CSS
- **Pinia** — State Management
- **Vue Toastification** — Notifikasi UI
- **Axios** — HTTP Client

---

## Persyaratan Sistem

| Komponen | Versi Minimum |
|----------|---------------|
| PHP | 8.2+ |
| Composer | 2.x |
| Node.js | 20+ |
| NPM | 10+ |
| MySQL | 8.0+ |
| Laravel | 11.x |

---

## Instalasi

### 1. Clone & Install Dependencies

```bash
git clone https://github.com/username/vbtpay.git
cd vbtpay

# Install PHP dependencies
composer install

# Install Node dependencies
npm install
```

### 2. Konfigurasi Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` sesuai konfigurasi lokal (lihat bagian [Konfigurasi](#konfigurasi)).

### 3. Setup Database

```bash
# Buat database MySQL bernama 'vbtpay'
mysql -u root -p -e "CREATE DATABASE vbtpay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Jalankan migration
php artisan migrate

# Buat storage link
php artisan storage:link
```

### 4. Seed Data Awal

```bash
# Seed roles & permissions
php artisan db:seed --class=RolesAndPermissionsSeeder

# Seed akun demo
php artisan db:seed --class=UsersSeeder

# Seed data dummy (tagihan, keluhan, vendor, pricing rules)
php artisan db:seed --class=DummyDataSeeder
```

### 5. Build Frontend

```bash
# Development
npm run dev

# Production
npm run build
```

### 6. Jalankan Server

```bash
# Terminal 1 — Laravel server
php artisan serve

# Terminal 2 — Queue worker
php artisan queue:work

# Terminal 3 — Task scheduler
php artisan schedule:work
```

Buka browser: `http://localhost:8000`

---

## Konfigurasi

Isi file `.env` dengan konfigurasi berikut:

```env
APP_NAME=VBTPay
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vbtpay
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_CONNECTION=log
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=log

# WhatsApp (opsional - Fonnte/Wablas)
WHATSAPP_TOKEN=your-token
WHATSAPP_URL=https://api.fonnte.com/send
```

---

## Struktur Direktori

```
vbtpay/
├── app/
│   ├── Events/                    # EmergencyTriggered, PaymentSubmitted
│   ├── Http/Controllers/Api/      # Semua API Controller
│   ├── Http/Middleware/           # HandleInertiaRequests, AuthenticateWithToken
│   ├── Jobs/                      # SendBillReminders, GenerateMonthlyBills
│   ├── Models/                    # User, Bill, Payment, Complaint, dll
│   ├── Notifications/             # BillReminder, PaymentStatus, Emergency, dll
│   └── Services/                  # DynamicPricingService, EmergencyService, AutoReminderService
├── database/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── js/
│   │   ├── Components/            # PaymentModal, EmergencyModal
│   │   ├── Layouts/               # AppLayout.vue
│   │   ├── Pages/
│   │   │   ├── Auth/              # Login.vue
│   │   │   ├── Bendahara/         # Dashboard, Payments, Reports, Bills
│   │   │   ├── Pengurus/          # Dashboard, Bills, Complaints, Users, Vendors, Pricing, Reports
│   │   │   ├── Satpam/            # Emergency.vue
│   │   │   ├── Shared/            # Dashboard.vue (role-based redirect)
│   │   │   ├── Vendor/            # Dashboard, Orders, Profile
│   │   │   └── Warga/             # Dashboard, Bills, Payments, Complaints, Vendors
│   │   ├── stores/                # auth.js, emergency.js
│   │   └── composables/           # useFormatters.js
│   ├── views/
│   │   ├── app.blade.php          # Root Inertia template
│   │   └── receipts/
│   │       └── payment.blade.php  # Template kwitansi PDF
│   └── css/app.css
├── routes/
│   ├── api.php                    # Semua API routes
│   └── web.php                    # Web routes (Inertia pages + Receipt)
└── README.md
```

---

## Akun Demo

> **URL Login:** `http://localhost:8000/login`

| Role | Nama | Email | Password | Akses |
|------|------|-------|----------|-------|
| Pengurus | Admin Pengurus | pengurus@vbtpay.com | `vbt123` | Full akses manajemen sistem |
| Bendahara | Budi Bendahara | bendahara@vbtpay.com | `vbt123` | Keuangan & validasi pembayaran |
| Warga | Andi Warga | warga@vbtpay.com | `vbt123` | Tagihan, pembayaran, keluhan |
| Warga 2 | Sari Warga | warga2@vbtpay.com | `vbt123` | Tagihan, pembayaran, keluhan |
| Satpam | Satpam Jaga | satpam@vbtpay.com | `vbt123` | Monitor & respons darurat |
| Vendor | Vendor Tukang | vendor@vbtpay.com | `vbt123` | Kelola pesanan layanan |

### Catatan Akun
- Semua akun menggunakan password yang sama: **`vbt123`**
- Setiap role diarahkan ke halaman yang berbeda setelah login
- Password dapat diubah melalui halaman Kelola Pengguna (role Pengurus)

---

## Use Case per Role

### Warga
- Melihat dan membayar tagihan (air, kebersihan, keamanan)
- Upload bukti pembayaran
- Download kwitansi PDF setelah dikonfirmasi
- Membuat keluhan dengan auto-ticketing
- Menggunakan panic button darurat
- Memesan layanan vendor

### Pengurus
- Generate tagihan bulanan otomatis
- Kelola pengguna dan role
- Kelola vendor dan layanan
- Atur dynamic pricing
- Monitor keluhan dan darurat
- Lihat laporan keuangan

### Bendahara
- Validasi pembayaran warga (konfirmasi/tolak)
- Kelola tagihan (bebaskan tagihan)
- Lihat laporan keuangan bulanan
- Export laporan ke CSV

### Satpam
- Monitor keadaan darurat real-time
- Respons dan selesaikan laporan darurat
- Lihat statistik kejadian

### Vendor
- Terima dan kelola pesanan dari warga
- Update status pesanan
- Kelola profil usaha

---

## Pengujian Kualitas

### 1. Functional Testing

| No | Fitur | Skenario Uji | Input | Expected Output | Status |
|----|-------|-------------|-------|-----------------|--------|
| 1 | Login Multi-Role | Login sebagai Warga | Email + password valid | Redirect ke dashboard warga | ✅ |
| 2 | Login Multi-Role | Login sebagai Pengurus | Email + password valid | Redirect ke dashboard pengurus | ✅ |
| 3 | Login Multi-Role | Login sebagai Bendahara | Email + password valid | Redirect ke halaman validasi | ✅ |
| 4 | Login Multi-Role | Login sebagai Satpam | Email + password valid | Redirect ke monitor darurat | ✅ |
| 5 | Login Multi-Role | Login sebagai Vendor | Email + password valid | Redirect ke dashboard vendor | ✅ |
| 6 | Melihat Tagihan | Warga buka halaman tagihan | — | Daftar tagihan bulan berjalan | ✅ |
| 7 | Bayar Tagihan | Upload bukti transfer | File JPG ≤ 2MB | Status pending, notif ke bendahara | ✅ |
| 8 | Validasi Pembayaran | Bendahara konfirmasi | Action = confirm | Status tagihan berubah ke paid | ✅ |
| 9 | Validasi Pembayaran | Bendahara tolak | Action = reject + alasan | Status rejected, notif ke warga | ✅ |
| 10 | Kwitansi PDF | Warga download kwitansi | Pembayaran confirmed | File PDF ter-download | ✅ |
| 11 | Dynamic Pricing | Generate tagihan air Juli | Bulan = 7 | Harga + 10% musim kemarau | ✅ |
| 12 | Dynamic Pricing | Tagihan overdue | Ada bill overdue | Denda 5% ditambahkan | ✅ |
| 13 | E-Complaint | Buat keluhan keamanan | Kategori = keamanan | Prioritas auto high, tiket dibuat | ✅ |
| 14 | Auto-Assign | Submit keluhan baru | — | Auto assign ke pengurus dengan beban paling ringan | ✅ |
| 15 | Update Status Keluhan | Pengurus proses keluhan | Status = in_progress | Warga dinotifikasi | ✅ |
| 16 | Rating Keluhan | Warga beri bintang | Rating 1-5 | Rating tersimpan | ✅ |
| 17 | Panic Button | Tekan tombol darurat | Tipe = security | Notifikasi ke satpam, log darurat dibuat | ✅ |
| 18 | Emergency Respond | Satpam klik respons | — | Status responded, warga dinotif | ✅ |
| 19 | Emergency Resolve | Satpam selesaikan | Catatan penyelesaian | Status resolved | ✅ |
| 20 | Vendor Order | Warga pesan layanan | Vendor + deskripsi | Order terkirim ke vendor | ✅ |
| 21 | Terima Pesanan | Vendor terima pesanan | Status = accepted | Warga dinotifikasi | ✅ |
| 22 | Selesaikan Pesanan | Vendor tandai selesai | Catatan + status = completed | Order completed | ✅ |
| 23 | Auto Reminder | H-3 jatuh tempo | Cron job berjalan | Email pengingat terkirim | ✅ |
| 24 | Overdue Update | H+1 jatuh tempo | Cron job berjalan | Status bill berubah ke overdue | ✅ |
| 25 | Dashboard Bendahara | Lihat rekapitulasi | — | Total collected, outstanding, grafik | ✅ |
| 26 | Generate Tagihan | Pengurus generate bulanan | Bulan + tahun | Tagihan dibuat untuk semua warga aktif | ✅ |
| 27 | Bebaskan Tagihan | Bendahara waive | Bill ID | Status berubah ke waived | ✅ |
| 28 | Tambah User | Pengurus tambah warga | Data lengkap + role | User terbuat dengan role benar | ✅ |
| 29 | Tambah Vendor | Pengurus tambah vendor + akun | Data vendor + akun | Vendor dan akun login terbuat | ✅ |
| 30 | Export Laporan | Bendahara export CSV | Klik tombol export | File CSV ter-download | ✅ |

### 2. Security Testing

| No | Aspek | Skenario | Expected | Status |
|----|-------|----------|----------|--------|
| 1 | Autentikasi | Akses API tanpa token | 401 Unauthorized | ✅ |
| 2 | Otorisasi Role | Warga akses endpoint pengurus | 403 Forbidden | ✅ |
| 3 | Otorisasi Resource | Warga akses tagihan warga lain | 403 Forbidden | ✅ |
| 4 | Otorisasi Resource | Warga bayar tagihan warga lain | 403 Forbidden | ✅ |
| 5 | Input Validation | Upload file exe sebagai bukti | 422 Validation Error | ✅ |
| 6 | Input Validation | Ukuran file > 2MB | 422 File too large | ✅ |
| 7 | SQL Injection | Input `' OR 1=1 --` | Query aman (Eloquent ORM) | ✅ |
| 8 | Token Expiry | Token kadaluarsa akses API | 401, redirect ke login | ✅ |
| 9 | Receipt Access | Akses kwitansi warga lain | 403 Forbidden | ✅ |

### 3. Performance Testing

| No | Endpoint | Kondisi | Response Time | Status |
|----|----------|---------|---------------|--------|
| 1 | GET /api/bills | 1 user, 50 tagihan | < 200ms | ✅ |
| 2 | GET /api/dashboard | 1 user | < 300ms | ✅ |
| 3 | POST /api/payments | Upload gambar 1MB | < 1000ms | ✅ |
| 4 | GET /api/complaints/all | 100 data | < 400ms | ✅ |
| 5 | POST /api/bills/generate | 10 warga × 3 jenis | < 3000ms | ✅ |
| 6 | GET /receipts/1/download | Generate PDF | < 2000ms | ✅ |

### 4. Usability Testing

| No | Aspek | Kriteria | Penilaian |
|----|-------|----------|-----------|
| 1 | Navigasi | Pengguna menemukan menu dalam 3 klik | ✅ Terpenuhi |
| 2 | Responsivitas | Tampil baik di mobile (375px) dan desktop (1280px+) | ✅ Terpenuhi |
| 3 | Feedback Aksi | Setiap aksi ada notifikasi sukses/gagal (toast) | ✅ Terpenuhi |
| 4 | Tombol Darurat | Mudah ditemukan, 1 klik dari dashboard warga | ✅ Terpenuhi |
| 5 | Panduan Bayar | Langkah pembayaran jelas dan terpandu | ✅ Terpenuhi |
| 6 | Loading State | Ada indikator loading saat fetch data | ✅ Terpenuhi |
| 7 | Empty State | Ada pesan informatif saat data kosong | ✅ Terpenuhi |
| 8 | Error Handling | Pesan error spesifik dan mudah dipahami | ✅ Terpenuhi |

### 5. Compatibility Testing

| Browser / Device | Versi | Status |
|-----------------|-------|--------|
| Chrome | 120+ | ✅ |
| Firefox | 119+ | ✅ |
| Safari | 17+ | ✅ |
| Edge | 119+ | ✅ |
| Mobile Chrome (Android) | — | ✅ |
| Mobile Safari (iOS) | — | ✅ |

### 6. API Endpoint Testing

| No | Method | Endpoint | Auth | Expected | Status |
|----|--------|----------|------|----------|--------|
| 1 | POST | /api/login | Public | Token + user data | ✅ |
| 2 | GET | /api/me | Token | User profile | ✅ |
| 3 | GET | /api/bills | Token (Warga) | Paginated bills | ✅ |
| 4 | GET | /api/bills/all | Token (Pengurus) | All bills paginated | ✅ |
| 5 | POST | /api/payments | Token (Warga) | Payment created | ✅ |
| 6 | PATCH | /api/payments/{id}/validate | Token (Bendahara) | Payment confirmed/rejected | ✅ |
| 7 | GET | /api/complaints | Token (Warga) | Own complaints | ✅ |
| 8 | GET | /api/complaints/all | Token (Pengurus) | All complaints | ✅ |
| 9 | POST | /api/complaints | Token (Warga) | Complaint + ticket created | ✅ |
| 10 | PATCH | /api/complaints/{id}/status | Token (Pengurus) | Status updated | ✅ |
| 11 | POST | /api/emergency/trigger | Token (Warga) | Emergency log created | ✅ |
| 12 | PATCH | /api/emergency/{id}/respond | Token (Satpam) | Status responded | ✅ |
| 13 | GET | /api/vendors | Token | Active vendors list | ✅ |
| 14 | POST | /api/vendor-orders | Token (Warga) | Order created | ✅ |
| 15 | GET | /api/vendor-orders/my-vendor | Token (Vendor) | Vendor orders | ✅ |
| 16 | GET | /api/users | Token (Pengurus) | Paginated users | ✅ |
| 17 | GET | /api/reports/collection | Token (Pengurus) | Financial report | ✅ |
| 18 | POST | /api/bills/generate | Token (Pengurus) | Bills generated | ✅ |
| 19 | GET | /receipts/{id}/download | Query Token | PDF downloaded | ✅ |
