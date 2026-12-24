<?php
// app/Http/Controllers/Tenant/ScreeningController.php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BullionClient;
use App\Models\ScreeningLog;
use App\Services\SentinelService;
use App\Support\ScreeningSubjects;
use Illuminate\Http\Request;

class ScreeningController extends Controller
{
    public function __construct(private SentinelService $sentinel) {}

    // ── Screening page ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $tenant = app('tenant');

        $client = null;
        if ($request->filled('client')) {
            $client = BullionClient::where('tenant_id', $tenant->id)->find($request->client);
        }

        $logsQuery = ScreeningLog::where('tenant_id', $tenant->id)
            ->with(['client', 'screener'])
            ->latest();

        if ($request->filled('search')) {
            $logsQuery->where('query', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('status')) {
            $logsQuery->where('status', $request->status);
        }
        if ($request->filled('source')) {
            $logsQuery->where('source', $request->source);
        }

        $logs      = $logsQuery->paginate(20)->withQueryString();
        $countries = \App\Models\Country::orderBy('country_name')->pluck('country_name', 'country_name')->toArray();

        return view('tenant.screening', compact('tenant', 'client', 'logs', 'countries'));
    }

    // ── Run ad-hoc screening ───────────────────────────────────────────────

    public function run(Request $request)
    {
        $request->validate([
            'entity_type'  => 'required|in:individual,entity,vessel,crypto',
            'search_query' => 'nullable|required_unless:entity_type,vessel|string|min:2',
            'country'      => 'nullable|required_if:entity_type,individual,entity|string',
            'dob'          => 'nullable|date',
            'id_number'    => 'nullable|string|max:100',
            'id_expiry'    => 'nullable|date_format:Y-m-d',
            'threshold'    => 'nullable|integer|between:40,95',
        ]);

        $tenant  = app('tenant');
        $type    = $request->input('entity_type');
        $number  = trim((string) $request->input('id_number'));
        $query   = trim((string) $request->input('search_query'));
        $hasDoc  = in_array($type, ['individual', 'entity']) && $number !== '';

        // A ship can be screened by its IMO number alone
        if ($type === 'vessel' && $query === '' && $number !== '') {
            $query = 'IMO ' . preg_replace('/^IMO\s*/i', '', $number);
        }
        if ($query === '') {
            return back()->with('error', "Enter the ship's name or IMO number.")->withInput();
        }
        if ($hasDoc && ! $request->filled('id_expiry')) {
            $doc = $type === 'entity' ? 'trade licence' : 'ID';
            return back()->with('error', "Enter the {$doc} expiry date.")->withInput();
        }

        $result = $this->sentinel->screenAdhoc([
            'query'     => $query,
            'type'      => $type,
            'country'   => $type === 'crypto' ? '' : $request->input('country'),
            'dob'       => in_array($type, ['individual', 'entity']) ? $request->input('dob') : '',
            'id_number' => $type === 'crypto' ? '' : $number,
            'id_expiry' => $hasDoc ? $request->input('id_expiry') : '',
            'threshold' => $request->input('threshold', 65),
        ]);

        if (!$result['success']) {
            return redirect()->route('tenant.screening', $tenant->slug)
                ->with('error', 'Screening failed: ' . $result['error'])
                ->withInput();
        }

        $summary   = SentinelService::summarise($result['data']);
        $reference = 'SCR-' . strtoupper(substr(md5($query . now()), 0, 8));

        // Kept with the record; residence and industry do not change the matching
        $summary['recorded'] = array_filter([
            'id_number' => $hasDoc ? $number : null,
            'id_expiry' => $hasDoc ? $request->input('id_expiry') : null,
            'residence' => $type === 'individual' ? $request->input('residence') : null,
            'industry'  => $type === 'entity' ? $request->input('industry') : null,
        ]);

        // If linked to a client, save the result to their profile
        $client = null;
        if ($request->filled('client_id') && in_array($type, ['individual', 'entity'])) {
            $client = BullionClient::where('tenant_id', $tenant->id)->find($request->client_id);
            if ($client) {
                $client->update([
                    'screening_status'    => $summary['status'],
                    'screening_date'      => now(),
                    'screening_reference' => $reference,
                    'screening_result'    => $summary,
                ]);
            }
        }

        // Always log to screening history
        $log = ScreeningLog::create([
            'tenant_id'         => $tenant->id,
            'bullion_client_id' => $client?->id,
            'screened_by'       => auth()->id(),
            'query'             => $query,
            'entity_type'       => $type,
            'status'            => $summary['status'],
            'total_hits'        => $summary['total_hits'],
            'source'            => 'adhoc',
            'reference'         => $reference,
            'result'            => $summary,
        ]);

        $logs      = ScreeningLog::where('tenant_id', $tenant->id)
            ->with(['client', 'screener'])->latest()->paginate(20);
        $countries = \App\Models\Country::orderBy('country_name')->pluck('country_name', 'country_name')->toArray();

        return view('tenant.screening', [
            'tenant'    => $tenant,
            'client'    => $client,
            'result'    => $summary,
            'query'     => $query,
            'rawData'   => $result['data'],
            'logId'     => $log->id,
            'logs'      => $logs,
            'countries' => $countries,
        ]);
    }

    // ── Screen a single subject (AJAX) ────────────────────────────────────
    public function screenSubject(Request $request, string $slug, BullionClient $client)
    {
        $tenant = app('tenant');
        abort_if($client->tenant_id !== $tenant->id, 404);

        $type = $request->input('type', 'entity'); // entity | individual
        $name = $request->input('name');

        $subject = $type === 'entity' ? ScreeningSubjects::for($client)[0] : ScreeningSubjects::find($client, $name);
        $result  = $subject
            ? ScreeningSubjects::screen($this->sentinel, $subject)
            : $this->sentinel->screenIndividual(['query' => (string) $name, 'country' => 'UAE']);

        if (!$result['success']) {
            return response()->json(['success' => false, 'error' => $result['error'] ?? 'Screening failed']);
        }

        $summary = ScreeningSubjects::keepClearance($client, $subject['name'] ?? (string) $name, SentinelService::summarise($result['data']));
        return response()->json(['success' => true, 'summary' => $summary, 'name' => $name ?? $client->company_name]);
    }

    // ── Save combined screening results (AJAX) ────────────────────────────
    public function screenSave(Request $request, string $slug, BullionClient $client)
    {
        $tenant = app('tenant');
        abort_if($client->tenant_id !== $tenant->id, 404);

        $allResults = $request->input('all_results', []);

        // Reject if any subject failed screening — client should retry
        $hasError = collect($allResults)->contains(fn($r) => ($r['summary']['status'] ?? '') === 'error');
        if ($hasError) {
            return response()->json(['success' => false, 'error' => 'One or more subjects could not be screened. Please try again.'], 422);
        }

        $hasMatch     = collect($allResults)->contains(fn($r) => ($r['summary']['status'] ?? '') === 'match');
        $shareholders = array_values(array_filter($allResults, fn($r) => $r['role'] !== 'Company'));
        $reference    = 'SCR-' . strtoupper(substr(md5($client->displayName() . now()), 0, 8));
        $totalHits    = collect($allResults)->sum(fn($r) => $r['summary']['total_hits'] ?? 0);

        $client->update([
            'screening_status'    => $hasMatch ? 'match' : 'clear',
            'screening_date'      => now(),
            'screening_reference' => $reference,
            'screening_result'    => [
                'status'         => $hasMatch ? 'match' : 'clear',
                'total_hits'     => $totalHits,
                'hits'           => $allResults[0]['summary']['hits'] ?? [],
                'shareholders'   => $shareholders,
                'all_results'    => $allResults,
                'screened_count' => count($allResults),
            ],
        ]);

        // Log one row per subject screened
        $companies = $client->shareholders()->where('shareholder_type', 'corporate')->pluck('name');
        foreach ($allResults as $r) {
            ScreeningLog::create([
                'tenant_id'         => $tenant->id,
                'bullion_client_id' => $client->id,
                'screened_by'       => auth()->id(),
                'query'             => $r['name'] ?? $client->displayName(),
                'entity_type'       => ($r['role'] ?? '') === 'Company' || $companies->contains($r['name'] ?? '') ? 'entity' : 'individual',
                'status'            => $r['summary']['status'] ?? 'clear',
                'total_hits'        => $r['summary']['total_hits'] ?? 0,
                'source'            => 'kyc',
                'reference'         => $reference,
                'result'            => $r['summary'] ?? [],
            ]);
        }

        return response()->json(['success' => true, 'status' => $hasMatch ? 'match' : 'clear', 'tab' => 'screening']);
    }

    public function screenClient(Request $request, string $slug, BullionClient $client)
    {
        $tenant = app('tenant');
        abort_if($client->tenant_id !== $tenant->id, 404);

        $run = ScreeningSubjects::screenAll($this->sentinel, $client);
        if (!$run['success']) {
            return back()->with('error', 'Screening failed: ' . $run['error']);
        }

        $allResults         = $run['results'];
        $mainSummary        = $allResults[0]['summary'];
        $shareholderResults = array_slice($allResults, 1);

        $hasMatch      = collect($allResults)->contains(fn($r) => $r['summary']['status'] === 'match');
        $overallStatus = $hasMatch ? 'match' : 'clear';
        $totalHits     = collect($allResults)->sum(fn($r) => $r['summary']['total_hits'] ?? 0);
        $reference     = 'SCR-' . strtoupper(substr(md5($client->displayName() . now()), 0, 8));

        $client->update([
            'screening_status'    => $overallStatus,
            'screening_date'      => now(),
            'screening_reference' => $reference,
            'screening_result'    => array_merge($mainSummary, [
                'shareholders'   => $shareholderResults,
                'all_results'    => $allResults,
                'screened_count' => count($allResults),
            ]),
        ]);

        // Log one row per subject screened
        $companies = $client->shareholders()->where('shareholder_type', 'corporate')->pluck('name');
        $allLogs = [];
        foreach ($allResults as $r) {
            $allLogs[] = ScreeningLog::create([
                'tenant_id'         => $tenant->id,
                'bullion_client_id' => $client->id,
                'screened_by'       => auth()->id(),
                'query'             => $r['name'] ?? $client->displayName(),
                'entity_type'       => ($r['role'] ?? '') === 'Company' || $companies->contains($r['name'] ?? '') ? 'entity' : 'individual',
                'status'            => $r['summary']['status'] ?? 'clear',
                'total_hits'        => $r['summary']['total_hits'] ?? 0,
                'source'            => 'kyc',
                'reference'         => $reference,
                'result'            => $r['summary'] ?? [],
            ]);
        }

        $msg = $hasMatch
            ? "⚠️ Screening complete — {$totalHits} potential match(es) found across " . count($allResults) . " subject(s). Review required."
            : '✓ Screening complete — No matches found.';

        // Flash the first match log ID so the view can show a Review button
        $matchLogId = collect($allLogs ?? [])->first(fn($l) => $l->status === 'match')?->id;

        return back()
            ->with($hasMatch ? 'error' : 'success', $msg)
            ->with('screening_log_id', $matchLogId);
    }

    // ── MLRO review of a flagged screening ────────────────────────────────
    // The decision is written to the Sentinel case itself (under the reviewer's own linked
    // account), then synced back, so both apps show the same thing.
    public function showReview(string $slug, ScreeningLog $log)
    {
        $tenant = app('tenant');
        [$case, $subject, $record] = $this->reviewContext($tenant, $log);

        return view('tenant.screening_review', compact('tenant', 'log', 'case', 'subject', 'record'));
    }

    public function saveHitReview(Request $request, string $slug, ScreeningLog $log)
    {
        $tenant = app('tenant');
        [$case] = $this->reviewContext($tenant, $log);

        $data = $request->validate([
            'decision'    => 'required|in:MARKED_AS_CLEAR,MARKED_FOR_EDD,MARKED_AS_FAIL',
            'comments'    => 'required|string|max:2000',
            'fail_reason' => 'nullable|in:sanctions,media,both',
        ]);

        $error = $this->sentinel->decide($case['id'], $tenant, auth()->user(), $data);
        if ($error) {
            return back()->withInput()->with('error', $error);
        }
        $this->sentinel->syncTenant($tenant);

        return back()->with('success', 'Decision saved.');
    }

    /** @return array{0: array, 1: string, 2: mixed} the Sentinel case, person screened and their record */
    private function reviewContext($tenant, ScreeningLog $log): array
    {
        abort_if($log->tenant_id !== $tenant->id, 404);
        $caseId = $log->result['case_id'] ?? null;
        abort_unless($caseId, 404);
        $case = $this->sentinel->caseFor($caseId, $tenant);
        abort_unless($case, 404);

        $subject = (string) ($case['query_name'] ?? $log->result['subject_name'] ?? $log->query);
        $record  = $log->client ? (ScreeningSubjects::find($log->client, $subject)['record'] ?? null) : null;

        return [$case, $subject, $record];
    }
}
