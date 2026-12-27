<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->string('id_tagihan', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nim', 20)->index();
            $table->string('kode_semester', 10)->index();
            $table->string('nomor_va', 32)->unique();
            $table->unsignedBigInteger('nominal_tagihan');
            $table->unsignedBigInteger('jumlah_terbayar')->default(0);
            $table->unsignedBigInteger('sisa_tagihan');
            $table->enum('status_pembayaran', ['BELUM_LUNAS', 'LUNAS', 'DISPENSASI'])
                ->default('BELUM_LUNAS');
            $table->timestamps();

            $table->unique(['nim', 'kode_semester'], 'tagihan_nim_semester_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};
