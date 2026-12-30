<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exit_permits', function (Blueprint $table): void {
            $table->dateTime('konfirmasi_kembali_at')->nullable()->after('aktual_kembali');
            $table->text('keterangan_realisasi_keluar')->nullable()->after('konfirmasi_kembali_at');
            $table->text('keterangan_realisasi_kembali')->nullable()->after('keterangan_realisasi_keluar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exit_permits', function (Blueprint $table): void {
            $table->dropColumn([
                'konfirmasi_kembali_at',
                'keterangan_realisasi_keluar',
                'keterangan_realisasi_kembali',
            ]);
        });
    }
};
