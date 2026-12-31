<?php

namespace App\Console\Commands;

use App\Models\BullionClient;
use App\Models\ScreeningLog;
use App\Models\Tenant;
use Illuminate\Console\Command;

// Repairs clients that show "not screened" although their screening history says otherwise.
class SyncScreeningStatus extends Command
{
    protected $signature = 'screening:sync {--tenant= : Portal slug; all portals if omitted} {--apply : Save the changes}';
    protected $description = 'Set screening status from screening history where it was never recorded';

    public function handle(): int
    {
        $tenants = Tenant::when($this->option('tenant'), fn ($q, $slug) => $q->where('slug', $slug))->get();
        $backup  = ['clients' => [], 'linked_logs' => []];
        $totals  = [];

        foreach ($tenants as $tenant) {
            $clients = BullionClient::where('tenant_id', $tenant->id)->get();
            $names   = $clients->countBy(fn ($c) => $this->key($c->displayName()));

            foreach ($clients as $client) {
                if (!in_array($client->screening_status, [null, '', 'not_screened'], true)) continue;

                $linked = ScreeningLog::where('bullion_client_id', $client->id)->whereIn('status', ['clear', 'match'])->exists();
                $byName = collect();
                // history screened by name only: link it when the name belongs to exactly one client
                if (!$linked && $names[$this->key($client->displayName())] === 1) {
                    $byName = ScreeningLog::where('tenant_id', $tenant->id)->whereNull('bullion_client_id')
                        ->whereIn('status', ['clear', 'match'])->get()
                        ->filter(fn ($l) => $this->key($l->query) === $this->key($client->displayName()));
                }
                if (!$linked && $byName->isEmpty()) continue;

                $how = $linked ? 'from linked history' : 'from history under the same name';
                $totals["{$tenant->slug}: {$how}"] = ($totals["{$tenant->slug}: {$how}"] ?? 0) + 1;
                if (!$this->option('apply')) continue;

                $backup['clients'][] = $client->only(['id', 'screening_status', 'screening_date', 'screening_reference',
                    'screening_result', 'risk_rating', 'cdd_type', 'next_review_date', 'risk_assessment_data', 'risk_assessed_at']);
                foreach ($byName as $log) {
                    $backup['linked_logs'][] = $log->id;
                    $log->update(['bullion_client_id' => $client->id]);
                }
                $client->syncScreeningFromLogs();
            }
        }

        foreach ($totals as $what => $count) $this->line("{$what}: {$count}");

        if ($backup['clients']) {
            $file = storage_path('app/screening_before_' . now()->format('Ymd_His') . '.json');
            file_put_contents($file, json_encode($backup));
            $this->info(count($backup['clients']) . ' updated. Previous values are in ' . $file);
        } else {
            $this->info($totals ? 'Preview only, nothing saved.' : 'Nothing to change.');
        }

        return self::SUCCESS;
    }

    private function key(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }
}
