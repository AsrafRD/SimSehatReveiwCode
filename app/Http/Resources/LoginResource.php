<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoginResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'fullname' => $this->fullname,
            'level' => [
                'id_level' => $this->levelDetail->id_level,
                'kode_level' => $this->levelDetail->kode_level,
                'nama_level' => $this->levelDetail->nama_level,
            ],
        ];
    }
}
