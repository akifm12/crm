<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * One Sentinel login per portal user, with the same email and password. The portal is the master: the
 * password hash is copied to Sentinel, so no password is ever read or re-entered. Sentinel accounts that
 * already existed on their own are never taken over ('not_linked').
 */
class SentinelLogins
{
    public function __construct(private SentinelAdmin $sentinel) {}

    /** 'created', 'updated', 'not_linked', 'skipped' or 'failed' */
    public function sync(User $user): string
    {
        if (! $this->sentinel->configured() || ! $user->tenant_id || ! ($tenant = Tenant::find($user->tenant_id))) {
            return 'skipped';
        }

        $r = $this->sentinel->send('POST', '/portal-users', [
            'portalUserId' => $user->id,
            'tenantId'     => $tenant->id,
            'tenantName'   => $tenant->name,
            'email'        => $user->email,
            'fullName'     => $user->name,
            'passwordHash' => $user->password,
        ]);

        if ($r['ok']) {
            return ($r['data']['created'] ?? false) ? 'created' : 'updated';
        }
        if (($r['data']['code'] ?? null) === 'NOT_LINKED') {
            return 'not_linked';
        }
        Log::error('Sentinel login sync failed', ['user' => $user->id, 'error' => $r['error']]);
        return 'failed';
    }

    public function deactivate(int $userId): bool
    {
        if (! $this->sentinel->configured()) return false;

        $r = $this->sentinel->send('DELETE', "/portal-users/{$userId}");
        if (! $r['ok']) Log::error('Sentinel login deactivation failed', ['user' => $userId, 'error' => $r['error']]);
        return $r['ok'];
    }
}
