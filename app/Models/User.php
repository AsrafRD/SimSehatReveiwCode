<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $table = 'users';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'username', 'password', 'fullname', 'level_id',
    ];

    protected $hidden = [
        'password',
    ];

    public function levelDetail(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'level_id', 'id_level');
    }
}
