<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_kunjungan', function (Blueprint $table) {
            // Drop old pure unique index
            $table->dropUnique('jadwal_kunjungan_kode_jadwal_unique');
            // Create composite unique index to prevent error on soft delete
            $table->unique(['kode_jadwal', 'deleted_at'], 'jadwal_kunjungan_kode_jadwal_deleted_at_unique');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_kunjungan', function (Blueprint $table) {
            $table->dropUnique('jadwal_kunjungan_kode_jadwal_deleted_at_unique');
            $table->unique('kode_jadwal');
        });
    }
};
