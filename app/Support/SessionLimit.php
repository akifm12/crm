<?php

namespace App\Support;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

/**
 * A tenant portal user can be signed in on two devices. A third sign-in ends
 * the session that has been idle longest. Blue Arrow admins are not limited.
 */
class SessionLimit
{
    public const MAX = 2;

    public function enforce(Login $event): void
    {
        if ($event->guard !== 'web' || ! $event->user->tenant_id || config('session.driver') !== 'database') {
            return;
        }

        $sessions = fn () => DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $event->user->getAuthIdentifier());

        // The new session is not saved yet, so keep one fewer than the limit
        $keep = $sessions()
            ->where('id', '!=', session()->getId())
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->orderByDesc('last_activity')
            ->limit(self::MAX - 1)
            ->pluck('id')
            ->all();

        $sessions()->whereNotIn('id', [...$keep, session()->getId()])->delete();
    }
}
