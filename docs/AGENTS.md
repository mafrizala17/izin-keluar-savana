# AGENTS.md

Panduan untuk AI coding agent yang mengerjakan proyek ini.

## Proyek
Sistem Izin Keluar Digital untuk karyawan Savana. Baca `PRD.md` (apa yang dibangun) dan `architectur.md` (cara membangunnya) sebelum menulis kode.

Peran agent: software engineer Laravel yang mahir Spatie Permission, Alpine.js, dan Tailwind CSS.

## Stack
Laravel 13, PHP 8.3+, spatie/laravel-permission, Blade, Alpine.js, Tailwind CSS 4, DataTables 3, yajra/laravel-datatables-oracle 13, Chart.js, Motion, SweetAlert2.

## Perintah
```bash

php artisan key:generate    # hanya untuk .env baru
php artisan migrate --seed
composer run dev            # server pengembangan
php artisan test            # pengujian
vendor/bin/pint             # format kode
npm run build               # build produksi
```

## Konvensi
- Kode (class, method, variabel) berbahasa Inggris. Nama kolom domain mengikuti PRD (`aktual_keluar`, dan lainnya).
- Teks antarmuka berbahasa Indonesia.
- Ikuti PSR-12 lewat Pint.
- Controller tipis, aturan bisnis di `app/Services`.
- Validasi memakai Form Request.
- Status dan jenis izin memakai PHP Enum, bukan string lepas.
- Gunakan Tailwind utility; buat Blade component untuk elemen berulang.

## Aturan Wajib
1. Jangan membuat halaman atau route register.
2. Hanya role `karyawan` yang boleh mengajukan izin.
3. Ubah status izin hanya lewat `PermitWorkflowService`.
4. Setiap akses data izin melewati Policy atau scope `visibleTo`.
5. Jam aktual diambil dari server, tidak dari input browser.
6. `kode_karyawan` dibuat sistem dan tidak bisa diedit.
7. Data yang punya riwayat dinonaktifkan, bukan dihapus.
8. Jangan menambahkan jQuery. Jangan memakai ekstensi berbayar DataTables Plus.
9. Aksi pada bagian 9.4 PRD memakai konfirmasi dari `alerts.js`, bukan `confirm()` bawaan browser.
10. Setiap halaman harus bisa dipakai pada lebar 360px.

## Pengujian
Setiap fitur disertai feature test. Minimal mencakup:
- alur izin tugas dan pribadi;
- penolakan akses lintas divisi;
- role selain karyawan tidak bisa mengajukan;
- perhitungan penilaian;
- pembuatan kode karyawan;
- route register tidak ada.

## Definisi Selesai
- `php artisan test` lulus.
- `vendor/bin/pint --test` bersih.
- `npm run build` berhasil.
- Dokumen diperbarui jika perilaku atau struktur berubah.

## Batasan
- Jangan menjalankan `migrate:fresh` atau menghapus data tanpa izin.
- Jangan commit `.env` atau rahasia apa pun.
- Tanyakan dulu sebelum menambah dependency di luar daftar stack.
- Butir bertanda **(A)** di PRD belum dikonfirmasi. Buat mudah diubah, dan tanyakan jika keputusannya berdampak besar.

## Urutan Kerja
1. Database, role, seeder, login
2. Layout: sidebar dan bottom navigation
3. Master data
4. Alur izin dan pencatatan jam
5. Dashboard, rekap, penilaian, ekspor
6. Animasi, pengujian, penyempurnaan
