<?php

namespace App\Policies;

use App\Models\JadwalKunjungan;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class JadwalKunjunganPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, JadwalKunjungan $jadwalKunjungan): bool
    {
        return $this->checkAccess($user, $jadwalKunjungan);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, JadwalKunjungan $jadwalKunjungan): bool
    {
        return $this->checkAccess($user, $jadwalKunjungan);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, JadwalKunjungan $jadwalKunjungan): bool
    {
        return $this->checkAccess($user, $jadwalKunjungan);
    }

    /**
     * Logic for checking access based on role and ownership
     */
    private function checkAccess(User $user, JadwalKunjungan $jadwalKunjungan): bool
    {
        // Admin & Supervisor have full access
        $role = $user->levelDetail->kode_level ?? '';
        if (in_array($role, ['ADMIN', 'SUPERVISOR'])) {
            return true;
        }

        // Fallback for old data: if created_by is null, allow access to prevent operational blockage
        if (is_null($jadwalKunjungan->created_by)) {
            return true;
        }

        // Only the creator can access their own created data
        return $jadwalKunjungan->created_by === $user->id;
    }
}
