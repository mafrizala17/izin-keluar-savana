# PRD: Sistem Izin Keluar Digital Savana

| | |
|---|---|
| Versi | 1.0 (draf) |
| Tanggal | 13 Desember 2026 |
| Status | Menunggu konfirmasi asumsi (lihat bagian 14) |

Tanda **(A)** berarti asumsi atau usulan yang belum dikonfirmasi.

---

## 1. Latar Belakang
Izin keluar dengan surat kertas sulit direkap, sehingga HRD kesulitan melihat seberapa sering karyawan izin keluar. Sistem ini mendigitalkan pengajuan, persetujuan, pencatatan jam keluar dan kembali, serta rekap dan penilaian.

## 2. Tujuan
1. Karyawan mengajukan izin keluar dari HP atau komputer.
2. Persetujuan tercatat jelas: siapa, kapan, dan catatannya.
3. HRD menilai karyawan berdasarkan data izin yang benar-benar terlaksana.
4. Admin mengelola seluruh master data.

### Ukuran keberhasilan (A)
- Pengajuan izin selesai dalam waktu kurang dari 1 menit.
- Rekap bulanan tersedia tanpa hitung manual.
- Setiap izin terlaksana memiliki jam keluar dan kembali.

## 3. Ruang Lingkup

**Termasuk versi 1:** login, master data, pengajuan dan persetujuan izin, pencatatan jam, dashboard grafik, rekap, penilaian, ekspor Excel/PDF.

**Tidak termasuk versi 1:** register mandiri, notifikasi WhatsApp/email, QR code, lampiran bukti, integrasi absensi atau penggajian.

## 4. Pengguna dan Hak Akses
Setiap user memiliki satu role.

| Fitur | Karyawan | Kepala Divisi | HRD | Admin |
|---|:-:|:-:|:-:|:-:|
| Ajukan dan batalkan izin | Ya | - | - | - |
| Lihat riwayat | Sendiri | Divisinya | Semua | Semua |
| Setujui atau tolak | - | Divisinya | Semua (tahap HRD) | - |
| Catat jam keluar dan kembali (A) | - | - | - | Ya |
| Rekap dan penilaian | Sendiri | Divisinya | Semua | - |
| Atur batas penilaian (A) | - | - | - | Ya |
| Kelola user dan divisi | - | - | - | Ya |

## 5. Jenis Izin

| Jenis | Persetujuan | Mengurangi nilai |
|---|---|---|
| Izin Tugas Keluar | Kepala Divisi (HRD diberi tahu di dalam aplikasi) | Tidak (A) |
| Izin Keluar Pribadi | Kepala Divisi | Ya |

## 6. Alur dan Status

```mermaid
flowchart TD
    A[Karyawan mengajukan] --> B[menunggu_kadiv]
    B -->|ditolak| X[ditolak]
    B -->|disetujui| D[disetujui]
    D -->|Admin catat keluar| E[sedang_keluar]
    E -->|Karyawan konfirmasi kembali| G[menunggu_konfirmasi_kembali]
    G -->|Admin verifikasi kembali| F[selesai]
    E -->|Admin catat kembali| F
```

### Aturan bisnis
- Karyawan boleh membatalkan izin selama belum berstatus `sedang_keluar` (status `dibatalkan`).
- Penolakan wajib disertai alasan.
- Jam rencana kembali harus setelah jam rencana keluar.
- Karyawan tidak boleh punya dua izin aktif pada rentang jam yang sama (A).
- Izin yang tidak diproses atau tidak dipakai sampai tanggalnya lewat menjadi `kedaluwarsa` (A).
- Jika karyawan tidak kembali, Admin menutup izin memakai jam pulang kerja dan menandainya `tidak_kembali` (A).
- Jam aktual diambil dari server (zona waktu Asia/Jakarta).

## 7. Kebutuhan Fungsional

### 7.1 Autentikasi
| ID | Kebutuhan |
|---|---|
| F-01 | Login memakai email atau kode karyawan dan password (A) |
| F-02 | Tidak ada halaman maupun route register |
| F-03 | Percobaan login dibatasi (rate limit) |
| F-04 | User nonaktif tidak bisa login |
| F-05 | Akun dan reset password dikelola Admin; user bisa mengganti password sendiri (A) |

### 7.2 Master Data (Admin)
| ID | Kebutuhan |
|---|---|
| F-06 | Tambah, lihat, ubah, dan nonaktifkan user |
| F-07 | Kode karyawan dibuat otomatis (`SVN-0001`), unik, tidak bisa diubah |
| F-08 | Kelola divisi dan tentukan Kepala Divisinya |
| F-09 | Kelola batas penilaian |
| F-10 | Data yang sudah punya riwayat dinonaktifkan, bukan dihapus |

### 7.3 Izin Keluar
| ID | Kebutuhan |
|---|---|
| F-11 | Form izin: jenis, tanggal, rencana jam keluar dan kembali, tujuan, alasan |
| F-12 | Daftar persetujuan untuk Kepala Divisi dan HRD |
| F-13 | Setujui atau tolak dengan catatan |
| F-14 | Admin mencatat jam keluar dan kembali |
| F-15 | Riwayat dengan filter tanggal, jenis, status, dan divisi |

### 7.4 Dashboard (Chart.js)
| Role | Isi |
|---|---|
| HRD | Tren bulanan, tugas vs pribadi, per divisi, 5 durasi izin pribadi tertinggi |
| Kepala Divisi | Tren divisi, perbandingan anggota, izin menunggu |
| Karyawan | Status izin terakhir, riwayat per bulan, nilai sendiri |
| Admin | Jumlah user per divisi, status akun, izin hari ini |

### 7.5 Rekap dan Ekspor
| ID | Kebutuhan |
|---|---|
| F-16 | Rekap bulanan per karyawan dan divisi |
| F-17 | Ekspor ke Excel dan PDF sesuai filter dan hak akses |

## 8. Penilaian
Hanya **izin pribadi** berstatus `selesai` yang dihitung, dikelompokkan per bulan berdasarkan jam keluar aktual.

| Indikator | Batas awal per bulan (A) |
|---|---|
| Frekuensi | maksimal 3 kali |
| Total durasi | maksimal 360 menit |
| Terlambat kembali (toleransi 15 menit) | maksimal 1 kali |

| Indikator yang terlampaui | Kategori |
|:-:|---|
| 0 | Baik |
| 1 | Perlu Perhatian |
| 2 atau 3 | Perlu Evaluasi |

Kategori adalah bahan pertimbangan HRD, bukan keputusan otomatis.

## 9. Antarmuka

### 9.1 Navigasi
- **Layar 1024px ke atas:** sidebar dengan animasi collapse/expand, posisinya diingat.
- **Di bawah 1024px:** bottom navigation, maksimal 5 item.

| Role | Item bottom navigation |
|---|---|
| Karyawan | Beranda, Ajukan, Riwayat, Profil |
| Kepala Divisi | Beranda, Persetujuan, Riwayat, Rekap, Profil |
| HRD | Beranda, Persetujuan, Riwayat, Rekap, Profil |
| Admin | Beranda, Catat Jam, Master Data, Riwayat, Profil |

### 9.2 Tabel
Semua daftar memakai DataTables 3 dengan proses server-side, pencarian, urut, halaman, dan mode responsive.

### 9.3 Animasi
Library Motion, durasi 150-300 ms, mengikuti pengaturan *reduced motion*.

### 9.4 Konfirmasi dan Pesan (SweetAlert2)
- Konfirmasi: ajukan, batalkan, setujui, tolak, catat jam, nonaktifkan data, logout.
- Sukses: toast yang hilang otomatis.
- Error: modal dengan penjelasan.
- Kesalahan isian: tampil di bawah kolom.

## 10. Kebutuhan Non-Fungsional
- **Keamanan:** role/permission dengan Spatie, batasan per divisi dan pemilik data dengan Laravel Policy, CSRF, password di-hash.
- **Integritas:** perubahan status divalidasi di server dan dijalankan dalam transaksi.
- **Performa:** halaman utama tampil kurang dari 3 detik pada koneksi normal (A).
- **Kompatibilitas:** Chrome, Edge, Firefox, Safari versi terbaru; lebar layar mulai 360px.

## 11. Teknologi
| Bagian | Pilihan |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Hak akses | spatie/laravel-permission |
| Frontend | Blade, Alpine.js, Tailwind CSS 4 |
| Tabel | DataTables 3, yajra/laravel-datatables-oracle 13 |
| Grafik | Chart.js |
| Animasi | Motion |
| Dialog | SweetAlert2 |
| Database | SQLite (pengembangan), MySQL (produksi) (A) |

## 12. Rancangan Data

| Tabel | Kolom utama |
|---|---|
| `users` | id, kode_karyawan, name, email, password, division_id (nullable), is_active |
| `divisions` | id, nama, head_id, is_active |
| `exit_permits` | id, user_id, division_id, jenis, tanggal, tujuan, alasan, rencana_keluar, rencana_kembali, aktual_keluar, aktual_kembali, konfirmasi_kembali_at, keterangan_realisasi_keluar, keterangan_realisasi_kembali, tidak_kembali, status |
| `permit_approvals` | id, exit_permit_id, approver_id, tahap, keputusan, catatan, signature_data, created_at |
| `assessment_settings` | id, batas_frekuensi, batas_durasi_menit, toleransi_menit, batas_terlambat |

`exit_permits.division_id` menyimpan divisi saat izin diajukan, agar riwayat tidak berubah jika karyawan pindah divisi. Tabel role dan permission berasal dari Spatie.

### Struktur folder utama
```
app/
  Enums/            PermitType, PermitStatus
  Http/Controllers/ Auth, Admin, Permit, Dashboard, Report
  Http/Requests/
  Models/           User, Division, ExitPermit, PermitApproval, AssessmentSetting
  Policies/         ExitPermitPolicy
  Services/         PermitWorkflowService, AssessmentService
database/
  migrations/
  seeders/          RoleSeeder, AdminSeeder
resources/
  views/            auth, layouts, components, admin, permits, dashboard, reports
  js/               app.js, datatables.js, charts.js, alerts.js
routes/web.php
```

## 13. Kriteria Penerimaan
- [ ] URL register tidak bisa diakses.
- [ ] User baru otomatis mendapat kode karyawan.
- [ ] Kepala Divisi tidak bisa melihat atau menyetujui izin divisi lain.
- [ ] HRD, Kepala Divisi, dan Admin tidak bisa mengajukan izin.
- [ ] Izin tugas dan pribadi disetujui langsung oleh Kepala Divisi.
- [ ] Izin tugas, ditolak, dan dibatalkan tidak mempengaruhi nilai.
- [ ] Semua aksi pada bagian 9.4 menampilkan konfirmasi.
- [ ] Tampilan dapat dipakai pada lebar 360px.

## 14. Pertanyaan Terbuka
1. Apakah jam keluar dan kembali dicatat Admin, atau satpam atau karyawan sendiri?
2. Apakah batas penilaian di bagian 8 sesuai aturan Savana?
3. Siapa yang menyetujui jika Kepala Divisi tidak di tempat?
4. Bagaimana perlakuan jika karyawan tidak kembali ke kantor?
5. Apakah proyek ini untuk tugas kuliah atau dipakai langsung oleh perusahaan?

## 15. Tahapan Pengerjaan
1. Database, role, seeder, dan login
2. Layout: sidebar dan bottom navigation
3. Master data
4. Alur izin dan pencatatan jam
5. Dashboard, rekap, penilaian, dan ekspor
6. Animasi, pengujian, dan penyempurnaan
