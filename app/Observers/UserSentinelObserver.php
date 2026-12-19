<?php

namespace App\Observers;

use App\Models\User;
use App\Services\SentinelLogins;

/** Keeps the Sentinel login in step with the portal user. Never blocks saving the user. */
class UserSentinelObserver
{
    public function saved(User $user): void
    {
        if (! config('sentinel.sync_logins') || ! $user->tenant_id) return;

        if ($user->wasRecentlyCreated || $user->wasChanged(['email', 'password', 'name', 'tenant_id'])) {
            rescue(fn () => app(SentinelLogins::class)->sync($user));
        }
    }

    public function deleted(User $user): void
    {
        if (config('sentinel.sync_logins') && $user->tenant_id) {
            rescue(fn () => app(SentinelLogins::class)->deactivate($user->id));
        }
    }
}
