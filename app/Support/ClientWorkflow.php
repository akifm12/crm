<?php
// app/Support/ClientWorkflow.php — the six onboarding steps shown in CSP portals.
// Progress is worked out from what is already saved on the client; nothing extra is stored.

namespace App\Support;

use App\Models\BullionClient;
use App\Models\Tenant;

class ClientWorkflow
{
    public static function enabled(Tenant $tenant): bool
    {
        return $tenant->business_type === 'company_services';
    }

    /** Documents a client must have before approval: label => accepted document types. */
    private static function requiredDocuments(BullionClient $client): array
    {
        if ($client->client_type === 'individual') {
            return [
                'Passport or Emirates ID'  => ['passport', 'eid', 'emirates_id'],
                'Source of funds evidence' => ['source_of_funds'],
            ];
        }
        // No separate UBO register: the MOA (and a DED trade licence) already records the owners
        return [
            'Trade licence'             => ['trade_license', 'trade_licence'],
            'Memorandum of Association' => ['moa'],
            'Signatory passport'        => ['passport', 'signatory_passport', 'shareholder_passport', 'ubo_passport'],
        ];
    }

    /**
     * The six steps in order. Each: key, label, done, detail (what is still needed), action (button text), url.
     */
    public static function steps(BullionClient $client, Tenant $tenant): array
    {
        $individual = $client->client_type === 'individual';
        $show = fn (string $tab) => route('tenant.clients.show', [$tenant->slug, $client->id]) . "?tab={$tab}";

        // 1. Client details
        $hasDetails = $individual
            ? filled($client->full_name) && (filled($client->passport_number) || filled($client->eid_number) || $client->kyc_source === 'third_party')
            : filled($client->company_name) && ($client->shareholders->isNotEmpty() || $client->signatories->isNotEmpty());

        // A company needs at least one person recorded as an owner: an individual shareholder
        // or a UBO. A company that owns it, or a signatory, does not count.
        $needsOwners = ! $individual
            && $client->ubos->isEmpty()
            && $client->shareholders->every(fn ($s) => $s->shareholder_type === 'corporate');

        // 2. Documents: present, and not expired
        $missing = [];
        foreach (self::requiredDocuments($client) as $label => $types) {
            $found = $client->documents->whereIn('document_type', $types);
            if ($found->isEmpty()) {
                $missing[] = $label;
            } elseif ($found->every(fn ($d) => $d->expiry_date && \Carbon\Carbon::parse($d->expiry_date)->endOfDay()->isPast())) {
                $missing[] = "{$label} (expired)";
            }
        }

        return [
            ['key' => 'details', 'label' => $hasDetails && $needsOwners ? 'Beneficial owners' : 'Client details',
             'done' => $hasDetails && ! $needsOwners,
             'detail' => $individual ? 'Add name and ID number'
                 : ($hasDetails ? 'Record the individuals who own this company' : 'Add shareholders or signatories'),
             'action' => $hasDetails && $needsOwners ? 'Add beneficial owners' : 'Complete details',
             'url' => route('tenant.clients.edit', [$tenant->slug, $client->id])],
            ['key' => 'documents', 'label' => 'Documents', 'done' => $missing === [],
             'detail' => 'Needed: ' . implode(', ', $missing),
             'action' => 'Upload documents', 'url' => $show('documents')],
            ['key' => 'screening', 'label' => 'Screening', 'done' => $client->screening_status === 'clear',
             'detail' => $client->screening_status === 'match' ? 'Possible match under review' : 'Not screened yet',
             'action' => $client->screening_status === 'match' ? 'View match' : 'Run screening', 'url' => $show('screening')],
            ['key' => 'risk', 'label' => 'Risk rating', // marked from the records until staff have reviewed and saved it
             'done' => (bool) $client->risk_assessed_at
                 && (($client->risk_assessment_data['source'] ?? null) !== 'answers' || $client->status === 'active'),
             'detail' => $client->risk_assessed_at ? 'Marked automatically: review and save it' : 'Risk assessment not done',
             'action' => 'Assess risk',
             'url' => route('tenant.risk.assess', [$tenant->slug, $client->id])],
            ['key' => 'declarations', 'label' => 'Declaration', 'done' => (bool) $client->decl_master_signed,
             'detail' => 'Signed client declaration not received', 'action' => 'Record declaration', 'url' => $show('declarations')],
            ['key' => 'approve', 'label' => 'Approve', 'done' => $client->status === 'active',
             'detail' => 'Ready for approval', 'action' => 'Approve client', 'url' => $show('overview')],
        ];
    }

    /** The first step still open, or null when the client is approved with nothing outstanding. */
    public static function next(BullionClient $client, Tenant $tenant): ?array
    {
        return collect(self::steps($client, $tenant))->firstWhere('done', false);
    }

    /** Labels of the steps that still block approval. */
    public static function blockers(BullionClient $client, Tenant $tenant): array
    {
        return collect(self::steps($client, $tenant))
            ->where('key', '!=', 'approve')->where('done', false)->pluck('label')->all();
    }
}
