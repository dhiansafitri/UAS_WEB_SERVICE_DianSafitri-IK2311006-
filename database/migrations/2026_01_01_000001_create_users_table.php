<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 150)->unique();
            $table->string('nim', 20)->nullable()->unique();
            $table->string('kode_prodi', 15)->nullable();
            $table->enum('role', [
                'mahasiswa',
                'staf_keuangan',
                'kepala_bagian_keuangan',
                'admin_siakad',
            ])->default('mahasiswa');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
