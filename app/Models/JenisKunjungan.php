<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisKunjungan extends Model
{
    protected $table = 'jenis_kunjungan';
    protected $primaryKey = 'id_jenis';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_jenis', 'kode_jenis', 'nama_jenis',
    ];
}
