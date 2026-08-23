<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Level extends Model
{
    protected $table = 'levels';
    protected $primaryKey = 'id_level';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_level', 'kode_level', 'nama_level',
    ];
}
