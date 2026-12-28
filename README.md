# Sistem Penjadwalan Dinas Ruangan — RSUD Kramat Jati

Aplikasi Laravel untuk mengelola jadwal dinas ruangan, kuota shift, rekap jam kerja, audit konflik, data pegawai, dan hak akses admin/viewer.

## Stack

- Laravel 13
- Tailwind CSS dan Vite
- MySQL atau SQLite
- PhpSpreadsheet untuk export Excel
- Carbon untuk tanggal dan format laporan

## Fitur Utama

- Jadwal dinas Harian, Per Orang, dan tabel bulanan
- Shift Pagi, Siang, Malam, Lepas, Libur, Cuti, dan S/M
- Penanda pegawai PJ berwarna oranye
- Generator jadwal, kunci sel, audit konflik, rekap jam, dan print A4 Landscape
- Tampilan mobile, bottom navigation, dan bottom sheet edit shift
- Manajemen pegawai, pengaturan ruangan, dan akun

## Instalasi Lokal dengan Laragon

1. Letakkan project pada folder Laragon, misalnya `C:\laragon\www\jadwal-ruangan-rsud`.
2. Jalankan:

```bash
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

3. Sesuaikan konfigurasi database dan `APP_URL` di `.env`.
4. Buka `http://127.0.0.1:8000`.

## Kredensial Demo

Seeder menyediakan akun demo yang hanya boleh digunakan untuk pengujian lokal. Sesuaikan atau ubah kredensial tersebut sebelum aplikasi dipakai secara produksi.
