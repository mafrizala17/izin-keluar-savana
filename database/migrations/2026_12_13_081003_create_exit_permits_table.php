<?php

use App\Enums\PermitStatus;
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
        Schema::create('exit_permits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->string('jenis');
            $table->date('tanggal');
            $table->string('tujuan');
            $table->text('alasan');
            $table->time('rencana_keluar');
            $table->time('rencana_kembali');
            $table->dateTime('aktual_keluar')->nullable();
            $table->dateTime('aktual_kembali')->nullable();
            $table->boolean('tidak_kembali')->default(false);
            $table->string('status')->default(PermitStatus::MenungguKadiv->value);
            $table->timestamps();

            $table->index(['user_id', 'aktual_keluar']);
            $table->index(['division_id', 'status']);
            $table->index(['status', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exit_permits');
    }
};
