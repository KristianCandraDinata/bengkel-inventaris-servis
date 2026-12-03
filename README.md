# Website Pengelolaan Inventaris Suku Cadang dan Layanan Servis pada Bengkel Mobil

Project UAS Pemrograman Web, Semester 5, Program Studi Teknik Informatika, Fakultas Teknik, Universitas Tanjungpura.

- **Nama:** Kristian Candra Dinata
- **NIM:** D141241033
- **Repository:** https://github.com/KristianCandraDinata/bengkel-inventaris-servis
- **Aplikasi (demo):** https://bengkel-inventaris-servis.free.je

## Deskripsi
Aplikasi web untuk membantu bengkel mobil mengelola stok suku cadang dan mencatat layanan servis kendaraan pelanggan, termasuk pemakaian suku cadang dan biaya pekerjaan.

## Fitur
- Login dan logout dengan peran admin dan kasir
- Pengelolaan suku cadang (tambah, ubah, hapus, cari) dengan penanda stok menipis
- Pencatatan servis: pelanggan, kendaraan, layanan, dan suku cadang yang dipakai (stok berkurang otomatis)
- Alur status servis: menunggu, dikerjakan, selesai
- Dashboard ringkasan dan laporan stok menipis yang dapat dicetak
- Pengelolaan pengguna oleh admin (tambah, ubah, hapus)

## Tech Stack
- Frontend: HTML, CSS, Bootstrap 5
- Backend: PHP native
- Database: MySQL (akses lewat PDO)
- Server lokal: Laragon
- Hosting: InfinityFree

## Struktur Folder
- `config/` : konfigurasi koneksi database
- `includes/` : layout, autentikasi, dan fungsi bersama
- `pages/` : halaman aplikasi
- `assets/css/` : stylesheet kustom
- `database/` : skema database dan script pembuatan admin
- `index.php` : pengalih ke login atau dashboard

## Lokasi Kode
Sesuai aturan milestone, branch `master` hanya berisi README.md. Kode aplikasi berada di branch masing-masing. Versi terbaru dan lengkap ada di branch **`fix/validasi-hp-dan-sesi`**.

## Cara Menjalankan
1. Clone repository ke folder `www` Laragon, lalu pindah ke branch kode terbaru:
   `git checkout fix/validasi-hp-dan-sesi`
2. Salin `config/database.example.php` menjadi `config/database.php`, lalu isi kredensial MySQL.
3. Impor `database/schema.sql` lewat HeidiSQL atau phpMyAdmin.
4. Buat akun admin: `php database/buat-admin.php "Nama" username password`
5. Buka `http://localhost/bengkel-inventaris-servis/` di browser.

## Peran Pengguna
| Fitur | Admin | Kasir |
|-------|-------|-------|
| Suku cadang, servis, laporan | Ya | Ya |
| Hapus suku cadang | Ya | Tidak |
| Buka kembali servis yang selesai | Ya | Tidak |
| Kelola pengguna | Ya | Tidak |

## Progres Milestone
| Milestone | Status | Keterangan |
|-----------|--------|------------|
| Tahap 1 | Selesai | Setup repository, `.gitignore`, struktur folder, dan konfigurasi database awal |
| Tahap 2 | Selesai | Skema database 9 tabel, koneksi PDO, serta login dan logout |
| Tahap akhir | Selesai | CRUD suku cadang, pencatatan servis, laporan, kelola pengguna, tampilan, dan deploy |

## Aturan Pengerjaan
- Commit mengikuti Conventional Commits.
- Setiap fitur atau perbaikan dikerjakan di branch terpisah.
- Selain README.md, tidak ada push langsung ke `master`.