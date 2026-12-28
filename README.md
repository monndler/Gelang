# Gelang - Platform Tiket Konser

<div align="center">

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-3-9553E9?style=for-the-badge&logo=inertia&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?style=for-the-badge&logo=react&logoColor=black)
![TypeScript](https://img.shields.io/badge/TypeScript-7-3178C6?style=for-the-badge&logo=typescript&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)

*Platform tiket konser dengan banyak penyelenggara: pilih kursi, bayar dengan QRIS langsung ke panitia, lalu masuk venue dengan e-ticket ber-QR.*

[🚀 Quick Start](#-quick-start) • [💳 Midtrans](#-setup-midtrans-sandbox) • [✨ Fitur](#-fitur) • [🏗️ Arsitektur](#-arsitektur)

</div>

> 🚧 **Tahap pengembangan.** Semua fitur MVP sudah ditulis. Versi demo sudah online di [gelang.ethiodeploy.app](https://gelang.ethiodeploy.app). Uji konkurensi dan uji beban belum dikerjakan.

---

## 📋 Daftar Isi

- [Tentang Proyek](#-tentang-proyek)
- [Prasyarat](#-prasyarat)
- [Quick Start](#-quick-start)
- [Setup Midtrans Sandbox](#-setup-midtrans-sandbox)
- [Fitur](#-fitur)
- [Arsitektur](#-arsitektur)
- [Halaman](#-halaman)
- [Deployment](#-deployment)
- [Testing](#-testing)
- [Belum Dikerjakan](#-belum-dikerjakan)
- [Masalah Umum](#-masalah-umum)

---

## 🎯 Tentang Proyek

Tiap penyelenggara mengelola konsernya sendiri dan menerima pembayaran lewat akun Midtrans miliknya. **Platform tidak menyimpan uang.** Refund ditransfer panitia di luar sistem, lalu dicatat agar tiketnya hangus.

### 👥 Peran

| Peran | Akses |
|---|---|
| Tamu | Melihat konser dan detailnya |
| Pembeli | Membeli dan melihat tiket (email harus terverifikasi) |
| Admin penyelenggara | Konser, denah, pesanan, refund, laporan, petugas, kunci Midtrans, scan gate |
| Petugas gate | Menukar tiket konser yang ditugaskan |
| Super admin | Menyetujui dan menonaktifkan penyelenggara |

---

## 🔧 Prasyarat

| Software | Versi |
|---|---|
| PHP | 8.3+ (aktifkan `pdo_mysql`, `pdo_sqlite`, `sqlite3`) |
| Composer | 2 |
| Node.js | 20.19+ atau 22.12+ |
| MySQL | 8 |

---

## 🚀 Quick Start

### 1. Clone dan install

```powershell
git clone https://github.com/monndler/Gelang-.git
cd Gelang-
composer install
npm install
```

### 2. Environment

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Ubah di `.env`:

```env
APP_LOCALE=id
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gelang
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
MIDTRANS_PRODUCTION=false
```

### 3. Database

```powershell
php artisan migrate
php artisan db:seed --class=GelangSeeder
php artisan storage:link
npm run build
```

### 4. Jalankan (tiga terminal)

| Perintah | Gunanya |
|---|---|
| `php artisan serve` | Aplikasi di `http://127.0.0.1:8000` |
| `php artisan schedule:work` | Melepas tiket yang lewat 15 menit |
| `php artisan queue:work` | Mengirim email e-ticket dan pembatalan |

Saat mengubah file React atau CSS, jalankan `npm run dev` di terminal keempat.

### 5. Akun pertama

1. Daftar di `/register`. Link verifikasi ada di `storage/logs/laravel.log`.
2. Jadikan super admin:
   ```powershell
   php artisan gelang:super-admin emailkamu@contoh.com
   ```
3. Daftar penyelenggara di `/organizer/register`, lalu setujui di `/admin/organizers`.
4. Buat konser, tambah kategori, **Terbitkan**.

> Konser dari `GelangSeeder` hanya untuk contoh tampilan. Penyelenggaranya tidak punya Server Key, jadi tiketnya tidak bisa dibayar.

---

## 💳 Setup Midtrans Sandbox

1. Buka dashboard Midtrans dan pilih environment **Sandbox**.
2. **Settings → Access Keys → General Credentials → Generate server key**, izin **Core API: Write**. Key hanya tampil sekali.
3. Salin juga **Signature Secret Key**.
4. Isi keduanya di **Penyelenggara → Pengaturan**. Jangan ditulis di kode atau di-commit.
5. Buat QRIS dari aplikasi, salin alamat gambar QR, bayar di `https://simulator.sandbox.midtrans.com`.
6. Klik **Cek status pembayaran**.

**Webhook** tidak bisa menjangkau localhost. Kalau sudah online, isi Payment Notification URL dengan `https://domain-kamu/webhooks/midtrans`.

---

## ✨ Fitur

| ID | Fitur | Keterangan |
|---|---|---|
| F01 | Akun pembeli | Register, login, verifikasi email, reset password |
| F02 | Penyelenggara | Pendaftaran dan persetujuan super admin |
| F03 | Katalog | Cari, filter, urutkan, pagination |
| F04 | Detail konser | Jadwal, peta, kategori, kontak panitia |
| F05 | Kelola konser | Draf, terbit, batal, poster |
| F06 | Denah kursi | Maks. 26 baris x 20 kursi, blokir kursi |
| F07 | Pilih tiket | Berkursi atau berdiri, maks. 4 per akun |
| F08 | Reservasi | Ditahan 15 menit |
| F09 | Data penonton | Nama tiap pemegang tiket |
| F10 | Pembayaran | QRIS Midtrans |
| F11 | Tiket kamu | Akan datang, Selesai, Refund; unduh QR |
| F12 | Penukaran | Scan kamera atau ketik kode |
| F13 | Pesanan panitia | Cari, filter, tandai refund |
| F14 | Petugas | Undang lewat email, tugaskan per konser |
| F15 | Ringkasan | Penjualan, grafik, ekspor CSV |

---

## 🏗️ Arsitektur

```
React (halaman Inertia)
    ↓
Route → Middleware → Controller → Action → Model
    ↓
MySQL            Midtrans (per penyelenggara)
```

### Struktur Folder

```
app/
├── Actions/             Pesanan, pembayaran, tiket, refund, denah
├── Http/Controllers/    Publik, Organizer/, Admin/, Gate/
├── Jobs/ dan Mail/      Email lewat queue
├── Policies/            Isolasi data
└── Services/            MidtransService
resources/js/
├── components/          SeatMap, ConcertCard, AuthCard
├── layouts/             PublicLayout
├── pages/               checkout/, tickets/, organizer/, gate/, admin/, auth/
└── types/models.ts
```

### Aturan Penting

- Stok dan kursi diubah dalam `DB::transaction()` dengan `lockForUpdate`.
- Query panel penyelenggara dibatasi pada penyelenggara milik akun yang login.
- Server Key dan Signature Secret Key disimpan terenkripsi dan tidak dikirim ke browser.
- Harga selalu dihitung di server.
- Waktu disimpan UTC, ditampilkan sesuai zona venue.

---

## 🧭 Halaman

| URL | Isi | Akses |
|---|---|---|
| `/` dan `/concerts/{slug}` | Katalog dan detail | Publik |
| `/concerts/{slug}/tickets` | Pilih tiket | Pembeli |
| `/orders/{kode}` | Data penonton dan bayar | Pemilik pesanan |
| `/tickets` | Tiket kamu | Pembeli |
| `/organizer` | Panel penyelenggara | Admin penyelenggara |
| `/gate` | Penukaran tiket | Petugas dan admin |
| `/admin/organizers` | Persetujuan | Super admin |

---

## 🌐 Deployment

Demo berjalan di EthioDeploy paket gratis: web tidur kalau tidak ada pengunjung, dan file unggahan (poster) hilang setiap deploy ulang.

1. Buat project dari repo GitHub, lalu tambahkan addon **MySQL**.
2. Isi **Env Vars**:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://gelang.ethiodeploy.app
   QUEUE_CONNECTION=sync
   MAIL_MAILER=log
   ```

3. **Start Command** untuk deploy pertama (mengisi data contoh):

   ```bash
   php artisan migrate --force && php artisan db:seed --class=GelangSeeder --force && (php artisan schedule:work &) && ethiodeploy-start
   ```

4. Setelah berhasil, ganti **Start Command** lalu deploy ulang:

   ```bash
   php artisan migrate --force && (php artisan schedule:work &) && ethiodeploy-start
   ```

### Akun super admin di server

Daftar dulu di `/register`, lalu jalankan di SQL editor addon MySQL. Ganti `saya@example.com` dengan email yang didaftarkan:

```sql
UPDATE users SET is_super_admin = 1, email_verified_at = NOW() WHERE email = 'saya@example.com';
```

Logout lalu login lagi.

---

## 🧪 Testing

```powershell
php artisan test
```

Tes memakai SQLite di memori, jadi database `gelang` tidak tersentuh. Tes ini **belum** menguji pembelian bersamaan di MySQL.

---

## 📦 Belum Dikerjakan

- [ ] Uji dua pembeli mengambil kursi yang sama secara bersamaan di MySQL
- [ ] Uji beban 500 pengguna (target halaman konser di bawah 2 detik)
- [ ] Gambar QR di dalam email (sekarang kode tiket dan link)
- [ ] Penyesuaian tampilan HP
- [ ] Redis untuk cache dan queue
- [ ] Deployment produksi: SMTP, queue worker, penyimpanan poster permanen, server yang tidak tidur

---

## 📞 Masalah Umum

| Masalah | Solusi |
|---|---|
| `Vite manifest not found` | `npm run build`, atau biarkan `npm run dev` berjalan |
| Halaman putih | `npm run build`, lalu cek Console browser (F12) |
| `could not find driver` saat tes | Aktifkan `pdo_sqlite` dan `sqlite3` di `php.ini` |
| Email tidak masuk | Di lokal email ditulis ke `storage/logs/laravel.log`; pastikan `queue:work` jalan |
| QRIS gagal dibuat | Cek Server Key Sandbox dan izin Core API, lihat log |
| Perubahan `.env` tidak terbaca | `php artisan config:clear` |

---

<div align="center">

**Dibuat oleh [monndler](https://github.com/monndler)**

[⬆ Kembali ke atas](#gelang---platform-tiket-konser)

</div>