<?php

namespace App\Http\Controllers;

use App\Http\Resources\JadwalKunjunganResource;
use App\Models\JadwalKunjungan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JadwalKunjunganController extends Controller
{
    public function createJadwalKunjungan(Request $request)
    {
        $request->validate([
            'kode_jadwal' => [
                'required',
                'max:20',
                Rule::unique('jadwal_kunjungan')->whereNull('deleted_at'),
            ],
            'nama_pengunjung' => 'required|max:255',
            'tanggal_kunjungan' => 'required|date',
            'jenis_id' => 'required|exists:jenis_kunjungan,id_jenis',
            'catatan' => 'nullable|string',
        ]);

        $jadwal = JadwalKunjungan::create([
            'id_jadwal' => Str::uuid(),
            'kode_jadwal' => $request->kode_jadwal,
            'nama_pengunjung' => $request->nama_pengunjung,
            'tanggal_kunjungan' => $request->tanggal_kunjungan,
            'jenis_id' => $request->jenis_id,
            'catatan' => $request->catatan,
            'created_by' => $request->user()->id,
        ]);

        // Load relations before returning
        $jadwal->load('detailJenis');

        return response()->json([
            'message' => 'Data Jadwal Kunjungan berhasil ditambahkan.',
            'data' => new JadwalKunjunganResource($jadwal),
        ]);
    }

    public function getJadwalKunjungan()
    {
        $jadwal = JadwalKunjungan::with('detailJenis')->paginate(20);

        if ($jadwal->isNotEmpty()) {
            return response()->json([
                'message' => 'GET All data Jadwal Kunjungan berhasil.',
                'data' => JadwalKunjunganResource::collection($jadwal),
                'meta' => [
                    'current_page' => $jadwal->currentPage(),
                    'last_page' => $jadwal->lastPage(),
                    'total' => $jadwal->total(),
                ]
            ]);
        }

        return response()->json([
            'message' => 'Data Jadwal Kunjungan kosong.',
            'data' => [],
        ]);
    }

    public function getJadwalKunjunganbyID($id)
    {
        $jadwal = JadwalKunjungan::with('detailJenis')->where('id_jadwal', $id)->first();

        if (!$jadwal) {
            return response()->json(['message' => 'Data Jadwal Kunjungan tidak ditemukan.'], 404);
        }

        $this->authorize('view', $jadwal);

        return response()->json([
            'message' => 'GET data Jadwal Kunjungan by ID berhasil.',
            'data' => new JadwalKunjunganResource($jadwal),
        ]);
    }

    public function updateJadwalKunjungan(Request $request, $id)
    {
        $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
        
        $this->authorize('update', $jadwal);

        $request->validate([
            'nama_pengunjung' => 'sometimes|required|max:255',
            'tanggal_kunjungan' => 'sometimes|required|date',
            'jenis_id' => 'sometimes|required|exists:jenis_kunjungan,id_jenis',
            'catatan' => 'nullable|string',
        ]);

        if ($request->has('kode_jadwal')) {
            return response()->json(['error' => 'kode_jadwal tidak dapat diubah.'], 422);
        }

        $allowedFields = [
            'nama_pengunjung', 'tanggal_kunjungan', 'jenis_id', 'catatan',
        ];

        $jadwal->update($request->only($allowedFields));
        $jadwal->load('detailJenis');

        return response()->json([
            'message' => 'Data Jadwal Kunjungan berhasil diupdate.',
            'data' => new JadwalKunjunganResource($jadwal),
        ]);
    }

    public function deleteJadwalKunjungan($id)
    {
        $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
        
        $this->authorize('delete', $jadwal);
        
        $jadwal->delete();

        return response()->json(['message' => 'Data Jadwal Kunjungan berhasil dihapus.']);
    }
}
