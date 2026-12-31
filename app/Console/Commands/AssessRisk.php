<?php

namespace App\Console\Commands;

use App\Models\BullionClient;
use App\Models\Tenant;
use App\Support\ClientWorkflow;
use App\Support\RiskAssessor;
use Illuminate\Console\Command;

class AssessRisk extends Command
{
    protected $signature = 'risk:assess {--tenant= : Portal slug; all active portals if left out} {--apply : Save the results}';
    protected $description = 'Risk assessments worked out from client records (shows the changes unless --apply is given)';

    public function handle(): int
    {
        $tenants = Tenant::query()->where('is_active', true)
            ->when($this->option('tenant'), fn ($q, $slug) => $q->where('slug', $slug))->get()
            ->reject(fn ($t) => ClientWorkflow::enabled($t));

        $changes = $backup = [];
        foreach ($tenants as $tenant) {
            BullionClient::where('tenant_id', $tenant->id)->with(['shareholders', 'ubos', 'tenant'])
                ->chunkById(200, function ($clients) use ($tenant, &$changes, &$backup) {
                    foreach ($clients as $client) {
                        if (!RiskAssessor::isAutomatic($client)) continue;
                        $data = RiskAssessor::assess($client, false);
                        $key  = $tenant->slug . ' ' . ($client->risk_rating ?: 'none') . '>' . $data['final_rating'];
                        $changes[$key] = ($changes[$key] ?? 0) + 1;
                        if (!$this->option('apply')) continue;
                        $backup[] = $client->only(['id', 'risk_rating', 'cdd_type', 'next_review_date', 'risk_assessment_data', 'risk_assessed_at', 'risk_assessed_by']);
                        RiskAssessor::save($client, $data);
                    }
                });

            if ($this->option('apply')) {
                // from now on this portal's assessments follow changes to the records
                $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['auto_risk' => true])]);
            }
        }

        ksort($changes);
        foreach ($changes as $key => $count) $this->line("{$key} {$count}");

        if ($backup) {
            $file = storage_path('app/risk_before_' . now()->format('Ymd_His') . '.json');
            file_put_contents($file, json_encode($backup));
            $this->info(count($backup) . ' saved. Previous values are in ' . $file);
        } else {
            $this->info('Nothing saved.');
        }

        return self::SUCCESS;
    }
}
