# Design System: Izin Keluar Digital Savana

Acuan visual diambil dari dua halaman Sistem Informasi Savana: **halaman login** dan **halaman beranda**. Lengkapi `PRD.md` dan `architectur.md`.

- Warna diambil langsung dari piksel screenshot.
- Ukuran dan font adalah **perkiraan** dari screenshot.
- Tanda **(U)** berarti usulan baru yang tidak ada di kedua gambar.

## 1. Karakter Visual
Bersih dan modern: latar putih atau abu muda, biru sebagai warna utama, oranye sebagai identitas merek, kartu berwarna solid, dan sudut yang membulat.

## 2. Warna

### 2.1 Warna inti
| Token | Hex | Tailwind | Pemakaian |
|---|---|---|---|
| `primary` | `#2563EB` | `blue-600` | Tombol utama, ikon aktif, tautan |
| `primary-focus` | `#3B82F6` | `blue-500` | Garis dan ring input saat fokus |
| `primary-light` | `#60A5FA` | `blue-400` | Aksen di atas latar gelap |
| `primary-soft` | `#EFF6FF` | `blue-50` | Latar ikon dan logo |
| `primary-end` | `#4338CA` | `indigo-700` | Ujung gradasi tombol login |
| `brand` | `#F97316` | `orange-500` | Tombol ajakan di header |
| `brand-logo` | `#F0851A` | - | Warna tulisan logo Savana |
| `hero` | `#314FAF` | - | Latar area hero |

### 2.2 Semantik
| Token | Hex | Tailwind | Arti |
|---|---|---|---|
| `info` | `#2563EB` | `blue-600` | Data baru |
| `danger` | `#E11D48` | `rose-600` | Terlambat, ditolak, hapus |
| `warning` | `#F59E0B` | `amber-500` | Mendesak, menunggu |
| `success` | `#059669` | `emerald-600` | Berhasil, selesai |
| `danger-soft` | `#FEF2F2` | `red-50` | Latar ikon login/logout |

### 2.3 Netral
| Token | Hex | Pemakaian |
|---|---|---|
| `surface` | `#FFFFFF` | Kartu, header, footer |
| `page` | `#F3F4F6` | Latar halaman |
| `field` | `#F9FAFB` | Latar input |
| `text` | `#111827` | Judul |
| `text-muted` (U) | `#6B7280` | Teks pendukung |
| `border` (U) | `#E5E7EB` | Garis pemisah |

### 2.4 Gradasi
| Nama | Nilai | Pemakaian |
|---|---|---|
| Tombol login | `#2563EB` → `#4338CA`, ke kanan | Tombol "Masuk Sekarang" |
| Banner | `#059669` → `#0D9488` → `#047857`, ke kanan | Pengumuman penting |
| Overlay foto | biru-indigo transparan di atas foto | Panel kiri login |

## 3. Tipografi
Font terlihat seperti font sistem Windows (Segoe UI). Pakai `font-family: "Segoe UI", ui-sans-serif, system-ui, sans-serif`. Tampilan di Android dan iOS akan sedikit berbeda.

| Gaya | Ukuran / tebal | Contoh |
|---|---|---|
| Display | 48px / 900 | "Akses Sistem" (baris kedua miring, `primary-light`) |
| Angka statistik | 24px / 800 | Angka pada kartu |
| Judul halaman | 24px / 800 | "Selamat Datang" |
| Subjudul | 14px / 700, huruf kapital, spasi lebar | "SILAHKAN MASUK KE AKUN ANDA" |
| Isi | 14-16px / 400-600 | Paragraf, menu |
| Label | 11px / 700, huruf kapital, spasi lebar | Label input, label kartu |

## 4. Bentuk, Jarak, dan Bayangan
| Elemen | Radius |
|---|---|
| Input, tombol form | 16px (`rounded-2xl`) |
| Kartu statistik, banner | 16px (`rounded-2xl`) |
| Ikon menu | 12px (`rounded-xl`) |
| Kartu kaca, panel besar | 24px (`rounded-3xl`) |
| Tombol header, pencarian | penuh (`rounded-full`) |

- Jarak dasar kelipatan 4px; jarak antar kartu 16px.
- Kartu memakai bayangan lembut (`shadow-lg` dengan opasitas rendah).

## 5. Komponen

### 5.1 Tombol
| Jenis | Gaya |
|---|---|
| Utama | Tinggi 52px, gradasi login, teks putih kapital tebal, ikon panah di kanan |
| Ajakan header | Tinggi 40px, `brand`, bentuk pil |
| Kecil | Tinggi 28px, `primary`, bentuk pil ("Cari") |
| Bahaya (U) | `danger`, teks putih |
| Sekunder (U) | Putih, garis `border`, teks `text` |

State (U): hover sedikit lebih gelap, aktif mengecil `scale-95`, nonaktif opasitas 50%, fokus ring `primary-focus`.

### 5.2 Input
- Tinggi 50px, latar `field`, radius 16px, ikon di kiri.
- Saat fokus: latar putih, garis `primary-focus`, ring biru tipis.
- Password memiliki tombol lihat/sembunyikan di kanan.
- Label kecil kapital di atas input.
- Error (U): garis `danger` dan pesan di bawah input.

### 5.3 Kartu statistik
Latar warna solid, teks putih. Susunannya: angka besar, label kapital, garis tipis, lalu "LIHAT DETAIL" miring dengan panah. Ikon besar transparan di pojok kanan.

### 5.4 Menu ikon
Kotak 56px dengan ikon garis dan label di bawahnya. Aktif: latar `primary`, ikon putih, titik penanda. Tidak aktif: latar `primary-soft`, ikon `primary`.

### 5.5 Banner pengumuman
Gradasi banner, ikon bulat putih di kiri, judul tebal, keterangan kecil, panah di kanan.

### 5.6 Header
Tinggi sekitar 68px, putih, garis bawah tipis, logo di kiri, aksi di kanan.

### 5.7 Ikon
Ikon garis (outline) yang seragam. Usulan: Heroicons atau Lucide (U).

## 6. Tata Letak Halaman

### 6.1 Login
| Layar | Susunan |
|---|---|
| 1024px ke atas | Dua kolom: foto 2/3, form 1/3 |
| Di bawah 1024px (U) | Foto disembunyikan, form satu kolom di tengah |

- **Panel kiri:** foto produksi dengan overlay biru, kartu kaca di kiri bawah (`backdrop-blur`, latar putih transparan, garis putih tipis).
- **Panel kanan:** logo dalam kotak `primary-soft`, judul, subjudul, input email/kode karyawan, password, "Ingat Saya", tombol utama, hak cipta. Lebar form maksimal 384px.
- **Tanpa register.** Tautan "Kembali ke Beranda" hanya dipakai jika sistem ini terhubung ke beranda ERP.

Teks kartu kaca (U): label "SAVANA", judul "Izin Keluar / Cepat & Tercatat", keterangan "Ajukan, setujui, dan pantau izin keluar karyawan dalam satu tempat."

### 6.2 Dashboard
Mengikuti pola beranda: area `hero` biru, lalu panel putih besar yang menumpuk di atasnya, berisi:
1. Banner (misalnya "3 izin menunggu persetujuan").
2. Menu ikon pintasan.
3. Kartu statistik: 4 kolom di desktop, 2 kolom di HP.
4. Grafik Chart.js dalam kartu putih (U).

Contoh isi kartu untuk HRD (U):

| Kartu | Warna |
|---|---|
| Izin hari ini | `info` |
| Terlambat kembali | `danger` |
| Menunggu persetujuan | `warning` |
| Selesai bulan ini | `success` |

### 6.3 Navigasi (U)
Kedua gambar tidak menampilkan sidebar maupun bottom navigation, jadi ini usulan.

- **Sidebar:** putih, lebar 256px (collapse 80px), item aktif berlatar `primary-soft` dengan teks `primary`.
- **Bottom navigation:** putih, tinggi 64px, item aktif `primary`, target sentuh minimal 44px, memperhatikan safe area.

## 7. Warna Status dan Grafik (U)
| Status | Warna |
|---|---|
| `menunggu_kadiv`, `menunggu_hrd` | `warning` |
| `disetujui` | `info` |
| `sedang_keluar` | `primary-end` |
| `selesai` | `success` |
| `ditolak` | `danger` |
| `dibatalkan`, `kedaluwarsa` | `text-muted` |

Badge: latar warna muda, teks warna gelap, selalu disertai tulisan status.

Grafik: izin tugas `#2563EB`, izin pribadi `#F59E0B`, dengan legenda.

## 8. Animasi dan Dialog (U)
- Durasi 150-300 ms. Kartu muncul bergantian, mengikuti *reduced motion*.
- SweetAlert2: radius 24px, tombol konfirmasi `primary` (atau `danger` untuk aksi berbahaya), tombol batal sekunder.

## 9. Aksesibilitas
Beberapa warna acuan kurang kontras untuk teks kecil:
- Teks putih di atas `warning`: pakai teks `#111827`.
- Teks putih kecil di atas `brand` atau `success`: buat tebal dan minimal 14px, atau gunakan warna satu tingkat lebih gelap.
- Teks abu sangat muda (subjudul, hak cipta, placeholder pada gambar login): gunakan minimal `text-muted`.

## 10. Token Tailwind CSS 4
```css
/* resources/css/app.css */
@import "tailwindcss";

@theme {
    --font-sans: "Segoe UI", ui-sans-serif, system-ui, sans-serif;

    --color-primary: #2563eb;
    --color-primary-focus: #3b82f6;
    --color-primary-light: #60a5fa;
    --color-primary-soft: #eff6ff;
    --color-primary-end: #4338ca;

    --color-brand: #f97316;
    --color-brand-logo: #f0851a;
    --color-hero: #314faf;

    --color-info: #2563eb;
    --color-danger: #e11d48;
    --color-danger-soft: #fef2f2;
    --color-warning: #f59e0b;
    --color-success: #059669;

    --color-surface: #ffffff;
    --color-page: #f3f4f6;
    --color-field: #f9fafb;
}
```

## 11. Aset yang Dibutuhkan
- File logo Savana asli (SVG atau PNG transparan), versi oranye dan putih.
- Foto produksi resolusi tinggi untuk halaman login.

Jangan memotong logo atau foto dari screenshot.
