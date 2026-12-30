<?php

namespace App\Enums;

enum PermitStatus: string
{
    case MenungguKadiv = 'menunggu_kadiv';
    case MenungguHrd = 'menunggu_hrd';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case SedangKeluar = 'sedang_keluar';
    case MenungguKonfirmasiKembali = 'menunggu_konfirmasi_kembali';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';
    case Kedaluwarsa = 'kedaluwarsa';

    /**
     * Get the Indonesian display label for the permit status.
     */
    public function label(): string
    {
        return match ($this) {
            self::MenungguKadiv => 'Menunggu Kepala Divisi',
            self::MenungguHrd => 'Menunggu HRD',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::SedangKeluar => 'Sedang Keluar',
            self::MenungguKonfirmasiKembali => 'Menunggu Konfirmasi Kembali',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }
}
