# Arsitektur: Sistem Izin Keluar Digital Savana

Dokumen ini menjelaskan **bagaimana** sistem dibangun. Apa yang dibangun ada di `PRD.md`.

## 1. Gambaran Umum
Aplikasi monolit Laravel dengan tampilan Blade. Tidak ada SPA maupun API publik. Endpoint JSON hanya dipakai untuk DataTables dan grafik, dengan autentikasi sesi.

```mermaid
flowchart LR
    U[Browser: Blade, Alpine, Tailwind] -->|HTTP| M[Middleware: auth, active, role]
    M --> C[Controller]
    C --> R[Form Request dan Policy]
    C --> S[Service]
    S --> E[Model Eloquent]
    E --> DB[(Database)]
```

## 2. Tanggung Jawab Lapisan
| Lapisan | Tugas | Tidak boleh |
|---|---|---|
| Controller | Menerima request, memanggil service, mengembalikan respons | Berisi aturan bisnis |
| Form Request | Validasi input | Mengubah data |
| Policy | Menentukan siapa boleh mengakses data mana | Hanya mengecek role tanpa mengecek divisi atau pemilik |
| Service | Aturan bisnis dan transaksi | Bergantung pada request HTTP |
| Model | Relasi, cast, scope | Berisi alur persetujuan |
| View | Menampilkan data | Menjalankan query |

## 3. Struktur Folder
```
app/
  Console/Commands/ ExpirePermits
  Enums/            PermitType, PermitStatus, ApprovalStage
  Http/
    Controllers/    Auth/, Admin/, PermitController, ApprovalController,
                    AttendanceController, DashboardController, ReportController
    Middleware/     EnsureUserIsActive
    Requests/
  Models/           User, Division, ExitPermit, PermitApproval, AssessmentSetting
  Policies/         ExitPermitPolicy
  Services/         PermitWorkflowService, AssessmentService
database/
  migrations/
  seeders/          RoleSeeder, AdminSeeder, AssessmentSettingSeeder
resources/
  css/app.css
  js/               app.js, datatables.js, charts.js, alerts.js, motion.js
  views/            auth/, layouts/, components/, admin/, permits/,
                    approvals/, attendance/, dashboard/, reports/
routes/             web.php, console.php
tests/Feature/
```

## 4. Basis Data

```mermaid
erDiagram
    DIVISIONS ||--o{ USERS : memiliki
    USERS ||--o| DIVISIONS : mengepalai
    USERS ||--o{ EXIT_PERMITS : mengajukan
    DIVISIONS ||--o{ EXIT_PERMITS : mencatat
    EXIT_PERMITS ||--o{ PERMIT_APPROVALS : diproses
    USERS ||--o{ PERMIT_APPROVALS : memutuskan
```

Catatan:
- `users.division_id` dan `divisions.head_id` saling merujuk. Tambahkan foreign key `head_id` lewat migration terpisah.
- `users.kode_karyawan` bersifat unik dan nullable, diisi pada event `created` dari ID user.
- `exit_permits.division_id` adalah salinan divisi saat pengajuan.
- `assessment_settings` hanya berisi satu baris.
- Index: `exit_permits (user_id, aktual_keluar)`, `(division_id, status)`, `(status, tanggal)`.
- Foreign key ke data riwayat memakai `restrictOnDelete`.

## 5. Alur Status
Semua perubahan status hanya lewat `PermitWorkflowService`.

| Dari | Aksi | Pelaku | Ke |
|---|---|---|---|
| - | ajukan | Karyawan | `menunggu_kadiv` |
| `menunggu_kadiv` | setujui | Kepala Divisi | `disetujui` |
| `menunggu_kadiv`, `menunggu_hrd` | tolak | Penyetuju tahap itu | `ditolak` |
| `menunggu_kadiv`, `menunggu_hrd`, `disetujui` | batalkan | Pemilik | `dibatalkan` |
| `disetujui` | catat keluar | Admin | `sedang_keluar` |
| `sedang_keluar` | ajukan konfirmasi kembali | Pemilik | `menunggu_konfirmasi_kembali` |
| `sedang_keluar`, `menunggu_konfirmasi_kembali` | catat kembali atau tutup | Admin | `selesai` |
| `menunggu_kadiv`, `menunggu_hrd`, `disetujui` | lewat tanggal | Sistem | `kedaluwarsa` |

Setiap transisi:
1. Berjalan dalam `DB::transaction`.
2. Mengunci baris izin dengan `lockForUpdate`.
3. Memeriksa ulang status asal, agar klik ganda tidak diproses dua kali.
4. Menyimpan `permit_approvals` bila berupa keputusan.

`ExpirePermits` dijadwalkan harian di `routes/console.php`. Server produksi perlu cron untuk `php artisan schedule:run`.

## 6. Hak Akses
Role: `karyawan`, `kepala_divisi`, `hrd`, `admin`. Satu user satu role.

| Permission | karyawan | kepala_divisi | hrd | admin |
|---|:-:|:-:|:-:|:-:|
| `permit.create` | Ya | - | - | - |
| `permit.approve.division` | - | Ya | - | - |
| `permit.approve.hrd` | - | - | Ya | - |
| `permit.record-time` | - | - | - | Ya |
| `report.view` | Ya | Ya | Ya | - |
| `master.manage` | - | - | - | Ya |

Permission menjawab "boleh melakukan apa". `ExitPermitPolicy` dan query scope `visibleTo($user)` menjawab "atas data siapa". Scope ini wajib dipakai oleh daftar, grafik, dan ekspor.

## 7. Penilaian
`AssessmentService` menerima user dan bulan, lalu:
1. Mengambil izin `pribadi` berstatus `selesai` berdasarkan `aktual_keluar`.
2. Menghitung frekuensi dan total menit.
3. Menghitung keterlambatan: `aktual_kembali` melewati `rencana_kembali` ditambah toleransi, atau `tidak_kembali`.
4. Membandingkan dengan `assessment_settings` dan mengembalikan kategori.

Nilai dihitung saat diminta, tidak disimpan. Mengubah batas akan ikut mengubah kategori bulan-bulan sebelumnya.

## 8. Frontend
| Modul | Isi |
|---|---|
| `app.js` | Inisialisasi Alpine dan modul lain |
| `datatables.js` | Pembuat tabel server-side, DataTables 3 tanpa jQuery |
| `charts.js` | Pembuat grafik dari data JSON |
| `alerts.js` | `confirmAction()`, `confirmWithNote()`, `toastSuccess()`, `showError()` |
| `motion.js` | Animasi masuk, mengikuti *reduced motion* |
| `signature.js` | Canvas signature pad untuk tanda tangan digital penyetuju |
| `realtime.js` | Polling berkala 8-10 detik untuk tabel DataTables dan grafik dashboard |

- Sidebar: state Alpine disimpan di `localStorage`, tampil mulai breakpoint `lg`.
- Bottom navigation: tampil di bawah `lg`, isinya mengikuti role.
- Data dari user di kolom DataTables harus di-escape.

## 9. Keamanan
- Tidak ada route register.
- Rate limit pada login.
- CSRF pada semua request yang mengubah data.
- `EnsureUserIsActive` mengeluarkan user yang dinonaktifkan.
- `$fillable` tidak memuat `status`, `aktual_keluar`, `aktual_kembali`, dan `kode_karyawan`.
- Zona waktu aplikasi `Asia/Jakarta`.

## 10. Keputusan Arsitektur
| Keputusan | Alasan |
|---|---|
| Monolit Blade dan Alpine | Sederhana dan cukup untuk kebutuhan ini |
| Login dibuat sendiri, tanpa Breeze | Tidak perlu register, tetap memakai Tailwind 4 |
| DataTables server-side | Tetap cepat saat riwayat bertambah |
| Aturan alur di satu service | Mudah diuji dan diubah |
