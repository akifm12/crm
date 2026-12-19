<?php

namespace App\Console\Commands;

use App\Models\BullionClient;
use App\Models\ScreeningLog;
use App\Services\SentinelService;
use App\Support\ScreeningSubjects;
use Illuminate\Console\Command;

class RunMonitoringScreenings extends Command
{
    protected $signature   = 'monitoring:run {--tenant=* : Limit to specific tenant IDs}';
    protected $description = 'Re-screen clients that are due for ongoing monitoring';

    public function handle(SentinelService $sentinel): int
    {
        $query = BullionClient::with(['shareholders', 'signatories', 'ubos', 'tenant'])
            ->where('monitoring_enabled', true)
            ->where('monitoring_next_due_at', '<=', now());

        if ($tenantIds = $this->option('tenant')) {
            $query->whereIn('tenant_id', $tenantIds);
        }

        $clients = $query->get();

        if ($clients->isEmpty()) {
            $this->info('No clients due for monitoring.');
            return self::SUCCESS;
        }

        $this->info("Running monitoring for {$clients->count()} client(s)…");

        foreach ($clients as $client) {
            $this->screenClient($client, $sentinel);
        }

        $this->info('Done.');
        return self::SUCCESS;
    }

    private function screenClient(BullionClient $client, SentinelService $sentinel): void
    {
        $sentinel->actingFor($client->tenant, 'Ongoing monitoring', 'monitoring');
        $run = ScreeningSubjects::screenAll($sentinel, $client);
        if (!$run['success']) {
            // Nothing is saved; the client stays due and is retried on the next run
            $this->warn("  [{$client->id}] {$client->displayName()} — screening failed: {$run['error']}");
            return;
        }
        $allResults  = $run['results'];
        $mainSummary = $allResults[0]['summary'];

        $hasMatch     = collect($allResults)->contains(fn($r) => $r['summary']['status'] === 'match');
        $totalHits    = collect($allResults)->sum(fn($r) => $r['summary']['total_hits'] ?? 0);
        $overallStatus= $hasMatch ? 'match' : 'clear';
        $reference    = 'MON-' . strtoupper(substr(md5($client->id . now()), 0, 8));

        // Update client screening status
        $client->update([
            'screening_status'    => $overallStatus,
            'screening_date'      => now(),
            'screening_reference' => $reference,
            'screening_result'    => array_merge($mainSummary, [
                'shareholders'   => array_slice($allResults, 1),
                'all_results'    => $allResults,
                'screened_count' => count($allResults),
            ]),
            'monitoring_last_screened_at' => now(),
            'monitoring_next_due_at'      => $client->monitoringNextDue(),
        ]);

        // Log each subject
        foreach ($allResults as $r) {
            ScreeningLog::create([
                'tenant_id'         => $client->tenant_id,
                'bullion_client_id' => $client->id,
                'screened_by'       => null,
                'query'             => $r['name'],
                'entity_type'       => $r['kind'],
                'status'            => $r['summary']['status'] ?? 'clear',
                'total_hits'        => $r['summary']['total_hits'] ?? 0,
                'source'            => 'monitoring',
                'reference'         => $reference,
                'result'            => array_merge($r['summary'], ['subject_name' => $r['name'], 'subject_role' => $r['role']]),
            ]);
        }

        $icon = $hasMatch ? '⚠' : '✓';
        $this->line("  {$icon} [{$client->id}] {$client->displayName()} — {$overallStatus}" . ($totalHits ? " ({$totalHits} hit(s))" : ''));
    }
}
