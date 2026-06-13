# 📚 Pustaka — Sistem Informasi Peminjaman Buku Perpustakaan

Aplikasi web perpustakaan berbasis **Laravel 13 + Tailwind CSS** untuk mengelola
peminjaman buku, booking online, denda keterlambatan, dan katalog buku.

Dibuat oleh **Kelompok 3** sebagai proyek Web Framework Development.

---

## ✨ Fitur

**Anggota (member)**
- Landing page dengan katalog buku populer
- Registrasi & login mandiri (email + password)
- Tombol **"Login dengan Google"** (UI sudah ada, lihat catatan di bawah)
- Cari & filter katalog buku (judul / pengarang / ISBN, kategori, "tersedia saja")
- Detail buku + **booking online** → dapat **kode booking** (stok ditahan sementara)
- Riwayat peminjaman pribadi & status denda

**Admin**
- Dashboard ringkasan (buku, anggota, peminjaman, denda)
- CRUD Buku, Kategori, dan Anggota
- **Autofill data buku dari Google Books API** berdasarkan ISBN (External API)
- Konfirmasi peminjaman lewat **scan/input kode booking**
- Konfirmasi pengembalian + **hitung denda otomatis** jika terlambat
- Riwayat transaksi & penandaan denda lunas

**API (REST, untuk aplikasi mobile)**
- `GET /api/books`, `GET /api/books/{id}` — publik
- `GET /api/loans`, `GET /api/user` — butuh token (Sanctum)

---

## 🎨 Color Palette

| Warna | Hex | Pemakaian |
|-------|-----|-----------|
| Burgundy | `#800B38` | Warna utama |
| Maroon gelap | `#541A19` | Teks & aksen |
| Cream | `#F2E2D3` | Sekunder |
| Cream terang | `#FBF7F0` | **Background** |
| Sand | `#DDC3AA` | Pendukung |
| Gold | `#B0824A` | Aksen tambahan |

Font: **Fraunces** (judul) + **Inter** (teks). Tailwind dimuat via CDN — tidak perlu `npm`.

---

## 🚀 Cara Menjalankan

> Butuh **PHP 8.2+** dan **Composer**.

```bash
# 1. Install dependency PHP
composer install

# 2. Siapkan environment
cp .env.example .env
php artisan key:generate

# 3. Database (default SQLite — paling mudah, tanpa setup)
#    File database/database.sqlite sudah disiapkan.
php artisan migrate --seed

# 4. Symlink storage (agar foto sampul yang diunggah tampil)
php artisan storage:link

# 5. Jalankan server
php artisan serve
```

Buka **http://localhost:8000**.

### Pakai MySQL (sesuai proposal)
Ganti bagian DB di `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pustaka
DB_USERNAME=root
DB_PASSWORD=
```
Buat database `pustaka` lalu jalankan `php artisan migrate --seed`.

---

## 🔑 Akun Default (hasil seeder)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@pustaka.test` | `password` |
| Anggota | `sean@pustaka.test` | `password` |
| Anggota | `robert@pustaka.test` | `password` |
| Anggota | `nelson@pustaka.test` | `password` |

---

## 🟡 Catatan: Login dengan Google

Tombol **"Login dengan Google"** sudah tampil di halaman login & register, tetapi
**belum aktif** (sesuai permintaan — kredensial Google belum tersedia). Saat diklik,
muncul pesan bahwa fitur belum aktif.

**Cara mengaktifkan nanti:**
```bash
composer require laravel/socialite
```
Lalu isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` di `.env`
(lihat contoh di `.env.example`), dan lengkapi logika di
`app/Http/Controllers/Auth/GoogleController.php`.

---

## 🔌 API & Token

Endpoint publik tidak butuh token. Untuk endpoint privat, buat token Sanctum.
Jika API belum terpasang, jalankan:
```bash
php artisan install:api
```
Contoh akses publik:
```bash
curl http://localhost:8000/api/books
```

---

## 👥 Pembagian Tugas (Kelompok 3)

| NRP | Nama | Tugas |
|-----|------|-------|
| C14240178 | Daniel Bennet Widjaja | CRUD |
| C14240129 | Robert Leonardo Sanjaya | Implementasi Auth & CRUD |
| C14240092 | Sean Vandana Sanjaya | Implementasi Auth & CRUD |
| C14240041 | Nelson Susanto | Middleware & API |
| C14240119 | Meylfin Yolfianuel Wijaya | Styling (Responsive) & Deployment |

---

## 🗂️ Struktur Penting

```
app/Http/Controllers/   Auth, Member, Admin, Api
app/Services/           GoogleBooksService.php (External API)
app/Http/Middleware/    EnsureRole.php (middleware role)
resources/views/        landing, auth, member, admin, layouts, partials
database/migrations/    users, books, categories, loans, loan_items, fines, bookings
database/seeders/       DatabaseSeeder.php (admin, anggota, kategori, buku)
routes/web.php          rute web
routes/api.php          rute API
config/perpustakaan.php durasi pinjam, denda/hari, masa booking
```
