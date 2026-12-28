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
            $result = rescue(fn () => app(SentinelLogins::class)->sync($user));

            // Without a Sentinel login the user can screen but not review, so say so now
            if (in_array($result, ['not_linked', 'failed', null], true) && ! app()->runningInConsole()) {
                session()->flash('error', $result === 'not_linked'
                    ? "{$user->email} has no Sentinel login because that email already belongs to a separate one. This user can screen but cannot review results."
                    : "The Sentinel login for {$user->email} could not be created or updated, so this user may not be able to review results.");
            }
        }
    }

    public function deleted(User $user): void
    {
        if (config('sentinel.sync_logins') && $user->tenant_id) {
            rescue(fn () => app(SentinelLogins::class)->deactivate($user->id));
        }
    }
}
