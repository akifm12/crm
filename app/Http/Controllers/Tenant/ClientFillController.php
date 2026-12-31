<?php
// app/Http/Controllers/Tenant/ClientFillController.php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BullionClient;
use App\Models\ClientDocument;
use App\Models\ClientFillToken;
use App\Models\Tenant;
use App\Support\SectorConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ClientFillController extends Controller
{
    // ── Generate token and optionally email it ────────────────────────────
    public function generate(Request $request, string $slug)
    {
        $tenant = app('tenant');

        $request->validate([
            'client_type'  => 'required|string',
            'client_name'  => 'nullable|string|max:255',
            'client_email' => 'nullable|email|max:255',
        ]);

        $token = ClientFillToken::generate(
            $tenant->id,
            $request->client_name,
            $request->client_email,
            $request->client_type
        );

        $link = url("/{$tenant->slug}/fill/{$token->token}");
        $emailSent = $this->sendFillLinkEmail($tenant, $request->client_name, $request->client_email, $link, $token->expires_at);

        return back()->with([
            'fill_link'         => $link,
            'fill_token'        => $token->token,
            'email_sent'        => $emailSent,
            'email_attempted'   => (bool) $request->client_email,
            'fill_client_email' => $request->client_email,
        ]);
    }

    public function reissue(Request $request, string $slug, string $token)
    {
        $tenant = app('tenant');
        $fillToken = ClientFillToken::where('token', $token)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        if (! $fillToken->isUsed()) {
            $fillToken->update(['expires_at' => now()->addDays(7)]);
        } else {
            $fillToken = ClientFillToken::generate(
                $tenant->id,
                $fillToken->client_name,
                $fillToken->client_email,
                $fillToken->client_type
            );
        }

        $link = url("/{$tenant->slug}/fill/{$fillToken->token}");
        $emailSent = $this->sendFillLinkEmail($tenant, $fillToken->client_name, $fillToken->client_email, $link, $fillToken->expires_at);

        return redirect()->route('tenant.fill.pending', $tenant->slug)->with([
            'fill_link'         => $link,
            'fill_token'        => $fillToken->token,
            'email_sent'        => $emailSent,
            'email_attempted'   => (bool) $fillToken->client_email,
            'fill_client_email' => $fillToken->client_email,
        ]);
    }

    private function sendFillLinkEmail(Tenant $tenant, ?string $name, ?string $email, string $link, $expiresAt): bool
    {
        if (! $email) return false;

        try {
            config(['mail.mailers.smtp.timeout' => 20]);
            $logoUrl = $tenant->logo_url ? Storage::url($tenant->logo_url) : null;
            Mail::send('emails.client_fill', [
                'tenantName' => $tenant->name,
                'clientName' => $name ?? 'Valued Client',
                'link'       => $link,
                'expiresAt'  => $expiresAt->format('d M Y'),
                'logoUrl'    => $logoUrl,
            ], function ($m) use ($email, $name, $tenant) {
                // Display name shows as the tenant's business, not Blue Arrow -- the
                // sending address/domain stays ours (that's what SPF/DKIM/DMARC
                // actually authenticate), but inboxes show the display name first,
                // which is the trust signal clients were reacting to.
                $m->to($email, $name)
                  ->from(config('mail.from.address'), $tenant->name)
                  ->subject("KYC Form - {$tenant->name}");

                if ($tenant->contact_email) {
                    $m->replyTo($tenant->contact_email, $tenant->name);
                }
            });
            return true;
        } catch (\Exception $e) {
            \Log::warning("Client fill email failed: " . $e->getMessage());
            return false;
        }
    }

    // ── Public form — no auth required ───────────────────────────────────
    public function show(string $slug, string $token)
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $fillToken = ClientFillToken::where('token', $token)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        if ($fillToken->isExpired()) {
            return view('tenant.fill.expired', compact('tenant'));
        }

        if ($fillToken->isUsed()) {
            return view('tenant.fill.used', compact('tenant'));
        }

        $sector = SectorConfig::get($tenant->business_type ?? 'gold');

        return view('tenant.fill.form', compact('tenant', 'fillToken', 'sector'));
    }

    // ── Handle public form submission ─────────────────────────────────────
    public function submit(Request $request, string $slug, string $token)
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $fillToken = ClientFillToken::where('token', $token)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        if (!$fillToken->isValid()) {
            return redirect("/{$slug}/fill/{$token}")->with('error', 'This link has expired or already been used.');
        }

        // Create client record as pending
        $client = BullionClient::create([
            'tenant_id'   => $tenant->id,
            'client_type' => $request->client_type ?: $fillToken->client_type,
            'status'      => 'pending',
            'created_by'  => null,
            'company_name'             => $request->company_name,
            'trade_license_no'         => $request->trade_license_no,
            'trade_license_expiry'     => $request->trade_license_expiry ?: null,
            'trn_number'               => $request->trn_number,
            'legal_form'               => $request->legal_form,
            'ejari_number'             => $request->ejari_number,
            'country_of_incorporation' => $request->country_of_incorporation,
            'business_activity'        => $request->business_activity,
            'nature_of_business'       => $request->business_activity,
            'registered_address'       => $request->registered_address,
            'website'                  => $request->website,
            'full_name'                => $request->full_name,
            'nationality'              => $request->nationality,
            'dob'                      => $request->dob ?: null,
            'passport_number'          => $request->passport_number,
            'passport_expiry'          => $request->passport_expiry ?: null,
            'eid_number'               => $request->eid_number,
            'eid_expiry'               => $request->eid_expiry ?: null,
            'occupation'               => $request->occupation,
            'employer_name'            => $request->employer_name,
            'pep_status'               => $request->has('pep_status') ? 1 : 0,
            'email'                    => $request->email,
            'phone'                    => $request->phone,
            'source_of_funds'          => $request->source_of_funds ? json_encode($request->source_of_funds) : null,
            'source_of_wealth'         => $request->source_of_wealth ? json_encode($request->source_of_wealth) : null,
            'purpose_of_relationship'  => $request->purpose_of_relationship,
            'expected_monthly_volume'    => $request->expected_monthly_volume ?: null,
            'expected_monthly_frequency' => $request->expected_monthly_frequency ?: null,
            'extra_data'               => array_filter((array) $request->input('extra_data', [])) ?: null,
            'risk_rating'              => \App\Support\ClientWorkflow::enabled(app('tenant')) ? null : 'low',
            'cdd_type'                 => 'standard',
            'decl_master_signed'       => $request->has('decl_master_signed') ? 1 : 0,
            'decl_pep'                 => $request->has('decl_pep') ? 1 : 0,
            'decl_source_of_funds'     => $request->has('decl_source_of_funds') ? 1 : 0,
            'decl_sanctions'           => $request->has('decl_sanctions') ? 1 : 0,
            'decl_ubo'                 => $request->has('decl_ubo') ? 1 : 0,
            'decl_supply_chain'        => $request->has('decl_supply_chain') ? 1 : 0,
            'decl_cahra'               => $request->has('decl_cahra') ? 1 : 0,
            'decl_property'            => $request->has('decl_property') ? 1 : 0,
        ]);

        // Save signatories
        foreach ($request->input('signatories', []) as $sig) {
            if (!empty($sig['full_name'])) {
                $client->signatories()->create($sig);
            }
        }

        // Save shareholders
        foreach ($request->input('shareholders', []) as $sh) {
            if (!empty($sh['name'])) {
                $client->shareholders()->create([
                    'shareholder_type'     => 'individual',
                    'name'                 => $sh['name'],
                    'nationality'          => $sh['nationality'] ?? null,
                    'ownership_percentage' => $sh['ownership_percentage'] ?? null,
                    'passport_number'      => $sh['passport_number'] ?? null,
                    'dob'                  => $sh['dob'] ?? null,
                    'is_ubo'               => !empty($sh['is_ubo']),
                ]);
            }
        }

        // Save uploaded documents (single)
        foreach ($request->file('documents', []) as $docType => $file) {
            if ($file && $file->isValid()) {
                $path = $file->store("tenants/{$tenant->id}/clients/{$client->id}", 'local');
                ClientDocument::create([
                    'bullion_client_id' => $client->id,
                    'tenant_id'         => $tenant->id,
                    'document_type'     => $docType,
                    'document_label'    => ucwords(str_replace('_', ' ', $docType)),
                    'file_path'         => $path,
                    'file_name'         => $file->getClientOriginalName(),
                    'file_size'         => $file->getSize(),
                ]);
            }
        }

        // Save uploaded documents (multiple)
        foreach ($request->file('documents_multi', []) as $docType => $files) {
            foreach ($files as $idx => $file) {
                if ($file && $file->isValid()) {
                    $path = $file->store("tenants/{$tenant->id}/clients/{$client->id}", 'local');
                    ClientDocument::create([
                        'bullion_client_id' => $client->id,
                        'tenant_id'         => $tenant->id,
                        'document_type'     => $docType,
                        'document_label'    => ucwords(str_replace('_', ' ', $docType)) . ' ' . ($idx + 1),
                        'file_path'         => $path,
                        'file_name'         => $file->getClientOriginalName(),
                        'file_size'         => $file->getSize(),
                    ]);
                }
            }
        }

        // Save questionnaire (corporate only)
        $questionnaireInput = $request->input('questionnaire', []);
        if (!empty($questionnaireInput)) {
            $boolKeys = [
                'eu_no_regulator_action', 'eu_aml_compliant', 'eu_no_pep_directors',
                'eu_no_litigation', 'eu_no_disciplinary', 'eu_anti_bribery',
                'eu_code_of_conduct', 'eu_compliance_audits', 'eu_transparency',
                'eu_human_rights', 'eu_remediation_policy', 'eu_cooperates',
                'dd_oecd', 'dd_lbma_dmcc', 'dd_subject_to_aml', 'dd_aml_program',
                'dd_anti_bribery_policy', 'dd_bribery_charges', 'dd_data_protection_policy',
                'dd_dpo', 'dd_secure_data', 'dd_whistleblowing', 'dd_compliance_officer',
                'dd_tfs_program', 'dd_risk_assessments', 'dd_customer_risk',
                'dd_background_checks', 'dd_policy_updates', 'dd_training',
                'cp_smelting', 'cp_manufacturing', 'cp_jewelry', 'cp_mines',
                'cp_overseas', 'cp_export_docs', 'cp_services', 'cp_high_value', 'cp_outsourcing',
                ...array_keys(\App\Support\CspQuestionnaire::QUESTIONS),
            ];
            $qData = [];
            foreach ($boolKeys as $key) {
                if (isset($questionnaireInput[$key])) {
                    $qData[$key] = $questionnaireInput[$key] === 'yes';
                }
            }
            foreach (['cp_profile', 'cp_locations', 'cp_metals'] as $key) {
                if (!empty($questionnaireInput[$key])) {
                    $qData[$key] = $questionnaireInput[$key];
                }
            }
            if (!empty($qData)) {
                $client->update(['questionnaire' => $qData]);
            }
        }

        \App\Support\RiskAssessor::refresh($client);

        // Mark token as used
        $fillToken->update(['used_at' => now(), 'bullion_client_id' => $client->id]);

        return view('tenant.fill.thankyou', compact('tenant', 'client'));
    }

    // ── Pending approvals list ────────────────────────────────────────────
    public function pending(Request $request, string $slug)
    {
        $tenant  = app('tenant');
        $pending = BullionClient::where('tenant_id', $tenant->id)
            ->where('status', 'pending')
            ->whereNull('created_by') // self-filled clients have no creator
            ->latest()
            ->get();

        $tokens = ClientFillToken::where('tenant_id', $tenant->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('tenant.fill.pending', compact('tenant', 'pending', 'tokens'));
    }
}
