<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\JadwalKunjungan;
use Illuminate\Support\Facades\Auth;

class JadwalKunjunganObserver
{
    /**
     * Handle the JadwalKunjungan "created" event.
     */
    public function created(JadwalKunjungan $jadwalKunjungan): void
    {
        $this->log('created', $jadwalKunjungan);
    }

    /**
     * Handle the JadwalKunjungan "updated" event.
     */
    public function updated(JadwalKunjungan $jadwalKunjungan): void
    {
        $this->log('updated', $jadwalKunjungan);
    }

    /**
     * Handle the JadwalKunjungan "deleted" event.
     */
    public function deleted(JadwalKunjungan $jadwalKunjungan): void
    {
        $this->log('deleted', $jadwalKunjungan);
    }

    /**
     * Create the audit log record.
     */
    private function log(string $action, JadwalKunjungan $jadwalKunjungan): void
    {
        $oldValues = $action === 'updated' ? $jadwalKunjungan->getOriginal() : null;
        $newValues = in_array($action, ['created', 'updated']) ? $jadwalKunjungan->getAttributes() : null;

        AuditLog::create([
            'user_id' => Auth::id(), // Can be null if running via CLI or no auth
            'action' => $action,
            'table_name' => $jadwalKunjungan->getTable(),
            'record_id' => $jadwalKunjungan->id_jadwal,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
