# Gelang - Platform Tiket Konser

<div align="center">

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-3-9553E9?style=for-the-badge&logo=inertia&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?style=for-the-badge&logo=react&logoColor=black)
![TypeScript](https://img.shields.io/badge/TypeScript-7-3178C6?style=for-the-badge&logo=typescript&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)

*Platform tiket konser dengan banyak penyelenggara: pilih kursi, bayar dengan QRIS langsung ke panitia, lalu masuk venue dengan e-ticket ber-QR.*

[🚀 Quick Start](#-quick-start) • [✨ Fitur](#-fitur) • [🏗️ Arsitektur](#-arsitektur) • [📦 Roadmap](#-roadmap)

</div>

> 🚧 **Masih dikembangkan.** Katalog, detail konser, dan autentikasi sudah ditulis. Pembelian tiket belum bisa dipakai.

<!-- Buka komentar ini setelah screenshot disimpan di docs/screenshots/
## 📸 Screenshots

| Home | Detail Konser |
|---|---|
| ![Home](docs/screenshots/home.png) | ![Detail](docs/screenshots/detail.png) |
-->

---

## 📋 Daftar Isi

- [Tentang Proyek](#-tentang-proyek)
- [Prasyarat](#-prasyarat)
- [Quick Start](#-quick-start)
- [Tech Stack](#-tech-stack)
- [Arsitektur](#-arsitektur)
- [Fitur](#-fitur)
- [Route](#-route)
- [Data Demo](#-data-demo)
- [Script](#-script)
- [Roadmap](#-roadmap)
- [Masalah Umum](#-masalah-umum)

---

## 🎯 Tentang Proyek

Tiap penyelenggara mengelola konsernya sendiri dan menerima pembayaran lewat akun Midtrans miliknya. **Platform tidak menyimpan uang.** Refund dilakukan panitia di luar sistem, lalu dicatat agar tiketnya hangus.

### 🌟 Target Utama

- **🎫 Kursi tidak dobel**: satu kursi hanya bisa terjual sekali
- **🔒 Data terpisah**: penyelenggara tidak bisa melihat data penyelenggara lain
- **⚡ Checkout cepat**: kurang dari 3 menit
- **📩 E-ticket**: terkirim kurang dari 1 menit setelah pembayaran terkonfirmasi
- **📱 Mobile-first**: validasi QR di gate kurang dari 1 detik

### 👥 Peran

| Peran | Akses |
|---|---|
| Tamu | Melihat konser dan detailnya |
| Pembeli | Membeli dan melihat tiket (email harus terverifikasi) |
| Admin penyelenggara | Konser, denah, pesanan, refund, laporan, petugas, kunci Midtrans |
| Petugas gate | Menukar tiket konser yang ditugaskan |
| Super admin | Menyetujui dan menonaktifkan penyelenggara |

---

## 🔧 Prasyarat

| Software | Versi |
|---|---|
| PHP | 8.3+ |
| Composer | 2 |
| Node.js | 20.19+ atau 22.12+ |
| MySQL | 8 |
| Git | versi terbaru |

---

## 🚀 Quick Start

### 1. Clone dan install

```powershell
git clone <url-repo> gelang
cd gelang
composer install
npm install
```

### 2. Siapkan environment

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
```

### 3. Siapkan database

```powershell
php artisan migrate
php artisan db:seed --class=GelangSeeder
php artisan storage:link
```

### 4. Jalankan (dua terminal)

```powershell
php artisan serve
```

```powershell
npm run dev
```

Buka `http://127.0.0.1:8000`.

---

## 🛠️ Tech Stack

| Kategori | Teknologi | Kegunaan |
|---|---|---|
| Backend | Laravel 13 | Routing, ORM, auth, queue |
| Penghubung | Inertia.js 3 | React tanpa REST API terpisah |
| Frontend | React 19 + TypeScript | UI |
| Styling | Tailwind CSS 4 | Utility-first CSS |
| Build | Vite 7 | Dev server dan build |
| Database | MySQL 8 | Data utama |
| Testing | PHPUnit 12 | Tes fitur |
| Pembayaran | Midtrans QRIS | *Direncanakan* |
| Cache dan queue | Redis | *Direncanakan* (sekarang pakai database) |

---

## 🏗️ Arsitektur

### Alur Request

```
React (halaman Inertia)
    ↓
Route → Middleware → FormRequest → Controller → Action → Model
    ↓
MySQL
```

`FormRequest` dan `Action` adalah pola yang akan dipakai mulai checkout. Controller yang sekarang masih memvalidasi langsung.

### Struktur Folder

```
app/
├── Enums/                 Status konser, order, kursi, dst.
├── Http/Controllers/      Concert, ConcertDetail, Auth
├── Http/Middleware/       Data bersama untuk Inertia
└── Models/                Organizer, Venue, Concert, Order, Ticket, dst.
database/
├── migrations/
└── seeders/GelangSeeder.php
resources/js/
├── components/            ConcertCard, AuthCard
├── layouts/               PublicLayout
├── pages/                 Home, ConcertShow, auth/
└── types/models.ts
```

### Skema Database

```
Organizer ──┬── Venue
            ├── User (admin, gate)
            └── Concert ──┬── TicketCategory ── Seat
                          ├── GateAssignment
                          └── Order ──┬── OrderItem ── Ticket
                                      └── Refund
```

### Aturan Penting

- Stok dan kursi diubah di dalam `DB::transaction()` dengan `lockForUpdate`.
- Query panel penyelenggara selalu dibatasi `organizer_id` dan dijaga Policy.
- Server key Midtrans disimpan terenkripsi dan tidak dikirim ke browser.
- Harga dihitung di server.
- Maksimal 4 tiket per akun per konser, ditahan 15 menit.
- Waktu disimpan UTC, ditampilkan sesuai zona venue.

---

## ✨ Fitur

✅ kode sudah ada  ⏳ belum dikerjakan

| ID | Fitur | Status |
|---|---|---|
| F01 | Register, login, verifikasi email, reset password | ✅ |
| F02 | Pendaftaran dan persetujuan penyelenggara | ⏳ |
| F03 | Katalog: cari, filter, urutkan, pagination | ✅ |
| F04 | Detail konser, peta, kontak panitia | ✅ |
| F05 | Kelola konser | ⏳ |
| F06 | Denah kursi (maks. 26 baris x 20 kursi) | ⏳ |
| F07 | Pilih tiket | ⏳ |
| F08 | Reservasi 15 menit | ⏳ |
| F09 | Data penonton | ⏳ |
| F10 | Pembayaran QRIS | ⏳ |
| F11 | Tiket kamu | ⏳ |
| F12 | Penukaran di gate | ⏳ |
| F13 | Pesanan panitia dan refund | ⏳ |
| F14 | Petugas gate | ⏳ |
| F15 | Ringkasan dan ekspor CSV | ⏳ |

---

## 🧭 Route

| Method | URL | Keterangan | Akses |
|---|---|---|---|
| GET | `/` | Katalog | Publik |
| GET | `/concerts/{slug}` | Detail konser | Publik |
| GET, POST | `/register` | Daftar | Tamu |
| GET, POST | `/login` | Masuk | Tamu |
| GET, POST | `/forgot-password` | Minta link reset | Tamu |
| GET | `/reset-password/{token}` | Form password baru | Tamu |
| POST | `/reset-password` | Simpan password baru | Tamu |
| GET | `/email/verify` | Pemberitahuan verifikasi | Login |
| GET | `/email/verify/{id}/{hash}` | Verifikasi email | Login |
| POST | `/email/verification-notification` | Kirim ulang | Login |
| POST | `/logout` | Keluar | Login |

---

## 👤 Data Demo

`GelangSeeder` membuat satu penyelenggara (**Kolektif Nada Jakarta**) dan lima konser. Seeder **tidak** membuat akun, jadi daftar sendiri lewat `/register`. Link verifikasi ada di `storage/logs/laravel.log`.

---

## 📜 Script

| Perintah | Kegunaan |
|---|---|
| `php artisan serve` | Server backend |
| `npm run dev` | Server Vite |
| `npm run build` | Build produksi |
| `php artisan test` | Menjalankan tes |
| `php artisan migrate:fresh` | Hapus **semua data** dan migrasi ulang |

---

## 📦 Roadmap

- [ ] Tahap 1: Peran, penyelenggara, isolasi data
- [ ] Tahap 2: Konser, kategori, katalog (katalog dan detail sudah ada)
- [ ] Tahap 3: Denah dan pemilihan kursi
- [ ] Tahap 4: Checkout, QRIS, webhook
- [ ] Tahap 5: E-ticket dan penukaran
- [ ] Tahap 6: Pembatalan dan pencatatan refund
- [ ] Tahap 7: Uji konkurensi, uji beban, rilis

---

## 📞 Masalah Umum

| Masalah | Solusi |
|---|---|
| Perubahan `.env` tidak terbaca | `php artisan config:clear` |
| Poster tidak muncul | `php artisan storage:link` |
| Halaman kosong atau tanpa style | Pastikan `npm run dev` berjalan |
| `composer run dev` gagal di Windows | Script itu memakai Pail yang butuh `pcntl`; jalankan dua terminal seperti di Quick Start |

---

<div align="center">

[⬆ Kembali ke atas](#gelang---platform-tiket-konser)

</div>