<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SentinelLogins;
use Illuminate\Console\Command;

class SyncSentinelLogins extends Command
{
    protected $signature = 'sentinel:sync-logins {--tenant= : Only this tenant id} {--dry-run : List who would be linked}';

    protected $description = 'Give every portal user a Sentinel login with the same email and password';

    public function handle(SentinelLogins $logins): int
    {
        $users = User::whereNotNull('tenant_id')
            ->when($this->option('tenant'), fn ($q, $id) => $q->where('tenant_id', $id))
            ->orderBy('tenant_id')->get();

        $counts = [];
        foreach ($users as $user) {
            $result = $this->option('dry-run') ? 'would sync' : $logins->sync($user);
            $counts[$result] = ($counts[$result] ?? 0) + 1;
            $this->line(str_pad($result, 12) . " tenant {$user->tenant_id}  {$user->email}");
        }

        foreach ($counts as $result => $n) $this->info("{$result}: {$n}");

        return isset($counts['failed']) ? self::FAILURE : self::SUCCESS;
    }
}
