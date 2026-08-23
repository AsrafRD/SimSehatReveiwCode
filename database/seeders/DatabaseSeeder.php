<?php

namespace Database\Seeders;

use App\Models\JadwalKunjungan;
use App\Models\JenisKunjungan;
use App\Models\Level;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Synthetic reference data only. Every name, "NIK", and date of birth
 * below is fictional and generated for this sandbox — none of it comes
 * from any real system or person.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $levelAdmin = Level::create([
            'id_level' => (string) Str::uuid(),
            'kode_level' => 'ADMIN',
            'nama_level' => 'Administrator',
        ]);

        $levelPetugas = Level::create([
            'id_level' => (string) Str::uuid(),
            'kode_level' => 'PETUGAS',
            'nama_level' => 'Petugas Loket',
        ]);

        Level::create([
            'id_level' => (string) Str::uuid(),
            'kode_level' => 'SUPERVISOR',
            'nama_level' => 'Supervisor',
        ]);

        User::create([
            'id' => (string) Str::uuid(),
            'username' => 'demo.admin',
            'password' => Hash::make('REPLACE_ME_FAKE_PASSWORD'),
            'fullname' => 'Budi Santosa (contoh)',
            'level_id' => $levelAdmin->id_level,
        ]);

        User::create([
            'id' => (string) Str::uuid(),
            'username' => 'demo.petugas',
            'password' => Hash::make('REPLACE_ME_FAKE_PASSWORD'),
            'fullname' => 'Siti Aminah (contoh)',
            'level_id' => $levelPetugas->id_level,
        ]);

        $jenisReguler = JenisKunjungan::create([
            'id_jenis' => (string) Str::uuid(),
            'kode_jenis' => 'REGULER',
            'nama_jenis' => 'Kunjungan Reguler',
        ]);

        $jenisLanjutan = JenisKunjungan::create([
            'id_jenis' => (string) Str::uuid(),
            'kode_jenis' => 'LANJUTAN',
            'nama_jenis' => 'Kunjungan Lanjutan',
        ]);

        // 3 synthetic sample records — fictional names/dates, no real data.
        JadwalKunjungan::create([
            'id_jadwal' => (string) Str::uuid(),
            'kode_jadwal' => 'JDW-0001',
            'nama_pengunjung' => 'Ahmad Wijaya (fiktif)',
            'tanggal_kunjungan' => '2026-08-25',
            'jenis_id' => $jenisReguler->id_jenis,
            'catatan' => 'Contoh data sintetis untuk keperluan interview.',
        ]);

        JadwalKunjungan::create([
            'id_jadwal' => (string) Str::uuid(),
            'kode_jadwal' => 'JDW-0002',
            'nama_pengunjung' => 'Dewi Lestari (fiktif)',
            'tanggal_kunjungan' => '2026-08-26',
            'jenis_id' => $jenisLanjutan->id_jenis,
            'catatan' => null,
        ]);

        JadwalKunjungan::create([
            'id_jadwal' => (string) Str::uuid(),
            'kode_jadwal' => 'JDW-0003',
            'nama_pengunjung' => 'Rian Pratama (fiktif)',
            'tanggal_kunjungan' => '2026-08-27',
            'jenis_id' => $jenisReguler->id_jenis,
            'catatan' => 'Contoh catatan tambahan.',
        ]);
    }
}
