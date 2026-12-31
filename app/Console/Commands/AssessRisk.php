<?php

namespace App\Console\Commands;

use App\Models\BullionClient;
use App\Models\Tenant;
use App\Support\ClientWorkflow;
use App\Support\RiskAssessor;
use Illuminate\Console\Command;

class AssessRisk extends Command
{
    protected $signature = 'risk:assess {--tenant= : Portal slug; all portals if left out} {--apply : Save the results}';
    protected $description = 'Risk assessments worked out from client records (shows the changes unless --apply is given)';

    public function handle(): int
    {
        $tenants = Tenant::query()->when($this->option('tenant'), fn ($q, $slug) => $q->where('slug', $slug))->get();

        $changes = $backup = [];
        foreach ($tenants as $tenant) {
            BullionClient::where('tenant_id', $tenant->id)->with(['shareholders', 'ubos', 'tenant'])
                ->chunkById(200, function ($clients) use ($tenant, &$changes, &$backup) {
                    foreach ($clients as $client) {
                        $data = RiskAssessor::assess($client, ClientWorkflow::enabled($tenant));
                        $keep = !RiskAssessor::mayReplace($client, $data);
                        $new  = $keep ? 'kept (set by a person)' : $data['final_rating'];
                        $key  = $tenant->slug . ' ' . ($client->risk_rating ?: 'none') . '>' . $new;
                        $changes[$key] = ($changes[$key] ?? 0) + 1;
                        if ($keep || !$this->option('apply')) continue;
                        $backup[] = $client->only(['id', 'risk_rating', 'cdd_type', 'next_review_date', 'risk_assessment_data', 'risk_assessed_at', 'risk_assessed_by']);
                        RiskAssessor::save($client, $data);
                    }
                });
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
