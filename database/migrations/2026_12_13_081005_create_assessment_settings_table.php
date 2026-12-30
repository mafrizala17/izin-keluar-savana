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
        Schema::create('assessment_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('batas_frekuensi')->default(3);
            $table->unsignedInteger('batas_durasi_menit')->default(360);
            $table->unsignedInteger('toleransi_menit')->default(15);
            $table->unsignedInteger('batas_terlambat')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_settings');
    }
};
