<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dispensasi', function (Blueprint $table) {
            $table->id();
            $table->string('id_dispensasi', 40)->unique();
            $table->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->constrained('users')->restrictOnDelete();
            $table->string('nim', 20)->index();
            $table->string('kode_semester', 10);
            $table->string('nomor_surat_dispensasi', 64)->unique();
            $table->text('alasan_dispensasi');
            $table->date('batas_berlaku');
            $table->enum('status_dispensasi', ['AKTIF', 'KEDALUWARSA', 'DICABUT'])->default('AKTIF');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensasi');
    }
};
