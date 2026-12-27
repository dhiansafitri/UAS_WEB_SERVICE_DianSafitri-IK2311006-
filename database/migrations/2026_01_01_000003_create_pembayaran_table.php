<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('id_transaksi', 45)->unique();
            $table->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $table->string('nim', 20)->index();
            $table->string('kode_semester', 10);
            $table->unsignedBigInteger('jumlah_bayar');
            $table->string('kanal_pembayaran', 50);
            $table->string('nomor_referensi_bank', 64)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('tanggal_bayar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
