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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('kode_karyawan')->nullable()->unique()->after('id');
            $table->foreignId('division_id')->nullable()->after('password')->constrained('divisions')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('division_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('division_id');
            $table->dropUnique(['kode_karyawan']);
            $table->dropColumn(['kode_karyawan', 'is_active']);
        });
    }
};
