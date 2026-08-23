<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JadwalKunjunganResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_jadwal' => $this->id_jadwal,
            'kode_jadwal' => $this->kode_jadwal,
            'nama_pengunjung' => $this->nama_pengunjung,
            'tanggal_kunjungan' => $this->tanggal_kunjungan?->format('Y-m-d'),
            'catatan' => $this->catatan,
            'jenis' => [
                'id_jenis' => $this->detailJenis->id_jenis,
                'kode_jenis' => $this->detailJenis->kode_jenis,
                'nama_jenis' => $this->detailJenis->nama_jenis,
            ],
        ];
    }
}
