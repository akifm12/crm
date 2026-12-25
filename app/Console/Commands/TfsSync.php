<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TfsNotice;
use App\Services\TfsScanner;
use Illuminate\Console\Command;

class TfsSync extends Command
{
    protected $signature   = 'tfs:sync';
    protected $description = 'Import EOCN / UN list notices and check every tenant\'s customers against new ones';

    public function handle(TfsScanner $scanner): int
    {
        $changed = $scanner->import();
        $tenants = Tenant::where('is_active', true)->get();
        foreach (TfsNotice::all() as $notice) {
            foreach ($tenants as $tenant) $scanner->scanIfStale($notice, $tenant);
        }
        $this->info("{$changed} new or changed notice(s).");

        return self::SUCCESS;
    }
}
