<?php

namespace App\Http\Controllers;

use App\Http\Resources\JadwalKunjunganResource;
use App\Models\JadwalKunjungan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JadwalKunjunganController extends Controller
{
    public function createJadwalKunjungan(Request $request)
    {
        $request->validate([
            'kode_jadwal' => 'required|max:20',
            'nama_pengunjung' => 'required|max:255',
            'tanggal_kunjungan' => 'required|date',
            'jenis_id' => 'required|exists:jenis_kunjungan,id_jenis',
            'catatan' => 'nullable|string',
        ]);

        $kodeSudahDipakai = JadwalKunjungan::where('kode_jadwal', $request->kode_jadwal)->exists();
        if ($kodeSudahDipakai) {
            return response()->json(['error' => 'Kode Jadwal sudah ada, coba yang lain.'], 422);
        }

        $jadwal = JadwalKunjungan::create([
            'id_jadwal' => Str::uuid(),
            'kode_jadwal' => $request->kode_jadwal,
            'nama_pengunjung' => $request->nama_pengunjung,
            'tanggal_kunjungan' => $request->tanggal_kunjungan,
            'jenis_id' => $request->jenis_id,
            'catatan' => $request->catatan,
        ]);

        return response()->json([
            'message' => 'Data Jadwal Kunjungan berhasil ditambahkan.',
            'data' => new JadwalKunjunganResource($jadwal),
        ]);
    }

    public function getJadwalKunjungan()
    {
        $jadwal = JadwalKunjungan::all();

        if ($jadwal->isNotEmpty()) {
            return response()->json([
                'message' => 'GET All data Jadwal Kunjungan berhasil.',
                'data' => JadwalKunjunganResource::collection($jadwal),
            ]);
        }

        return response()->json([
            'message' => 'Data Jadwal Kunjungan kosong.',
            'data' => [],
        ]);
    }

    public function getJadwalKunjunganbyID($id)
    {
        $jadwal = JadwalKunjungan::where('id_jadwal', $id)->first();

        if (!$jadwal) {
            return response()->json(['message' => 'Data Jadwal Kunjungan tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'GET data Jadwal Kunjungan by ID berhasil.',
            'data' => new JadwalKunjunganResource($jadwal),
        ]);
    }

    public function updateJadwalKunjungan(Request $request, $id)
    {
        $allowedFields = [
            'nama_pengunjung', 'tanggal_kunjungan', 'jenis_id', 'catatan',
        ];

        $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
        $jadwal->update($request->only($allowedFields));

        return response()->json([
            'message' => 'Data Jadwal Kunjungan berhasil diupdate.',
            'data' => new JadwalKunjunganResource($jadwal),
        ]);
    }

    public function deleteJadwalKunjungan($id)
    {
        $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
        $jadwal->delete();

        return response()->json(['message' => 'Data Jadwal Kunjungan berhasil dihapus.']);
    }
}
