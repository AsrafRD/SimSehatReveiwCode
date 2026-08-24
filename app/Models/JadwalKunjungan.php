<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalKunjungan extends Model
{
    use SoftDeletes;

    protected $table = 'jadwal_kunjungan';
    protected $primaryKey = 'id_jadwal';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'kode_jadwal', 'nama_pengunjung', 'tanggal_kunjungan', 'jenis_id', 'catatan',
    ];

    protected $casts = [
        'tanggal_kunjungan' => 'date',
    ];

    public function detailJenis(): BelongsTo
    {
        return $this->belongsTo(JenisKunjungan::class, 'jenis_id', 'id_jenis');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
