<?php

namespace App\Services;

use App\Models\OfflineDevice;
use App\Models\OfflineSyncLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Main Offline Phase 4 — sync history/audit ka shared helper.
 *
 * Main aur driver dono sync paths isay istemal karte hain:
 *  - touchDevice(): device register/update (bootstrap + sync par)
 *  - recordSync(): har sync batch ka log
 *
 * Audit kabhi sync ko nahi rokta — har failure sirf log hota hai.
 */
class OfflineSyncAuditService
{
    public function touchDevice(User $user, ?string $deviceId, ?string $label, string $source, bool $snapshot = false): void
    {
        $deviceId = $this->cleanDeviceId($deviceId);
        if ($deviceId === null) {
            return;
        }

        try {
            if (!Schema::hasTable('offline_devices')) {
                return;
            }

            $device = OfflineDevice::withoutTenantScope()->firstOrNew([
                'user_id'   => $user->id,
                'device_id' => $deviceId,
                'source'    => $source,
            ]);

            $device->tenant_id = $user->tenant_id;
            $label = $this->cleanLabel($label);
            if ($label !== null) {
                $device->label = $label;
            }
            $device->last_seen_at = now();
            if ($snapshot) {
                $device->last_snapshot_at = now();
            }
            $device->save();
        } catch (\Throwable $e) {
            Log::warning('Offline device touch failed', ['error' => $e->getMessage()]);
        }
    }

    public function recordSync(
        User $user,
        ?string $deviceId,
        ?string $label,
        string $source,
        int $opsCount,
        int $syncedCount,
        int $duplicateCount,
        int $reviewCount,
        int $errorCount,
        ?Carbon $startedAt = null
    ): void {
        try {
            if (!Schema::hasTable('offline_sync_logs')) {
                return;
            }

            OfflineSyncLog::create([
                'tenant_id'       => $user->tenant_id,
                'user_id'         => $user->id,
                'device_id'       => $this->cleanDeviceId($deviceId),
                'device_label'    => $this->cleanLabel($label),
                'source'          => $source,
                'ops_count'       => $opsCount,
                'synced_count'    => $syncedCount,
                'duplicate_count' => $duplicateCount,
                'review_count'    => $reviewCount,
                'error_count'     => $errorCount,
                'started_at'      => $startedAt ?? now(),
                'finished_at'     => now(),
            ]);

            $this->touchDevice($user, $deviceId, $label, $source);
        } catch (\Throwable $e) {
            Log::warning('Offline sync log failed', ['error' => $e->getMessage()]);
        }
    }

    public function cleanDeviceId(?string $deviceId): ?string
    {
        $deviceId = trim((string) $deviceId);
        if ($deviceId === '' || mb_strlen($deviceId) > 64) {
            return null;
        }

        return preg_match('/^[A-Za-z0-9\-_]+$/', $deviceId) ? $deviceId : null;
    }

    public function cleanLabel(?string $label): ?string
    {
        $label = trim((string) $label);
        if ($label === '') {
            return null;
        }

        return mb_substr($label, 0, 120);
    }
}
