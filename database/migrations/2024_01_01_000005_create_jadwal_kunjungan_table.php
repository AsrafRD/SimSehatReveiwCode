<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kunjungan', function (Blueprint $table) {
            $table->uuid('id_jadwal')->primary();
            $table->string('kode_jadwal', 20)->unique();
            $table->string('nama_pengunjung');
            $table->date('tanggal_kunjungan');
            $table->foreignUuid('jenis_id')->constrained('jenis_kunjungan', 'id_jenis');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kunjungan');
    }
};
