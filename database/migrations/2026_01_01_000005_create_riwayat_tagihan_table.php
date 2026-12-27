<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('riwayat_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipe_peristiwa', 40);
            $table->string('status_sebelum', 20)->nullable();
            $table->string('status_sesudah', 20);
            $table->unsignedBigInteger('nominal_perubahan')->default(0);
            $table->text('keterangan');
            $table->timestamp('waktu_kejadian');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_tagihan');
    }
};
