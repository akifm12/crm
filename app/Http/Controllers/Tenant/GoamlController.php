<?php
// app/Http/Controllers/Tenant/GoamlController.php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BullionClient;
use App\Models\Country;
use App\Models\GoamlReport;
use App\Models\GoamlStaticConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GoamlController extends Controller
{
    // ── Report list ────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $tenant = app('tenant');
        $config = GoamlStaticConfig::where('tenant_id', $tenant->id)->first();

        $query = GoamlReport::where('tenant_id', $tenant->id)->with('client', 'author');

        if ($request->filled('type'))   $query->where('report_type', $request->type);
        if ($request->filled('client')) $query->where('bullion_client_id', $request->client);
        if ($request->filled('search')) $query->where(function($q) use ($request) {
            $q->where('entity_reference', 'like', '%'.$request->search.'%')
              ->orWhere('client_name', 'like', '%'.$request->search.'%');
        });

        $reports = $query->orderBy('created_at', 'desc')->get();

        $clients = BullionClient::where('tenant_id', $tenant->id)
            ->orderBy('company_name')->get(['id','company_name','full_name','client_type']);

        $stats = [
            'total'  => GoamlReport::where('tenant_id', $tenant->id)->count(),
            'dpmsr'  => GoamlReport::where('tenant_id', $tenant->id)->where('report_type', 'DPMSR')->count(),
            'str'    => GoamlReport::where('tenant_id', $tenant->id)->where('report_type', 'STR')->count(),
            'sar'    => GoamlReport::where('tenant_id', $tenant->id)->where('report_type', 'SAR')->count(),
        ];

        return view('tenant.goaml.index', compact('tenant', 'config', 'reports', 'clients', 'stats'));
    }

    // ── Create form ────────────────────────────────────────────────────────

    public function create(Request $request)
    {
        $tenant = app('tenant');
        $config = GoamlStaticConfig::where('tenant_id', $tenant->id)->first();

        if (!$config || !$config->isComplete()) {
            return redirect()->route('tenant.goaml.settings', $tenant->slug)
                ->with('error', 'Please complete your goAML configuration before filing a report.');
        }

        // Pre-load client with signatories and shareholders
        $client = null;
        if ($request->filled('client')) {
            $client = BullionClient::where('tenant_id', $tenant->id)
                ->with(['signatories', 'shareholders'])
                ->find($request->client);
        }

        $clients = BullionClient::where('tenant_id', $tenant->id)
            ->orderBy('company_name')->get();

        $countries = Country::orderBy('country_name')->pluck('country_name', 'country_code')->toArray();

        $prefill = [
            'invoice'  => $request->input('invoice'),
            'amount'   => $request->input('amount'),
            'date'     => $request->input('date'),
            'type'     => $request->input('type'),
        ];

        $view = \App\Support\ClientWorkflow::enabled($tenant) ? 'tenant.goaml.create_suspicion' : 'tenant.goaml.create';

        return view($view, compact('tenant', 'config', 'client', 'clients', 'countries', 'prefill'));
    }

    // ── Generate XML + save record ─────────────────────────────────────────

    public function store(Request $request)
    {
        $tenant = app('tenant');
        // Company service providers file STR / SAR only, with no goods or weights
        if (\App\Support\ClientWorkflow::enabled($tenant)) {
            return $this->storeSuspicion($request, $tenant);
        }
        $config = GoamlStaticConfig::where('tenant_id', $tenant->id)->firstOrFail();

        $request->validate([
            'report_type'               => 'required|in:DPMSR,STR,SAR',
            'entity_reference'          => 'required|string|max:100',
            'estimated_value'           => 'required|numeric|min:0',
            'disposed_value'            => 'required|numeric|min:0',
            'currency_code'             => 'required|in:AED,USD',
            'size'                      => 'required|numeric|min:0',
            'size_uom'                  => 'required|string',
            'registration_date'         => 'required|date|before_or_equal:today',
            'name'                      => 'required|string',
            'commercial_name'           => 'required|string',
            'incorporation_number'      => 'required|string',
            'incorporation_country_code'=> 'required|string|max:2',
            'e_tph_number'              => 'required|string',
            'first_name'                => 'required|string',
            'last_name'                 => 'required|string',
            'birthdate'                 => 'required|date',
            'passport_number'           => 'required|string',
            'passport_country'          => 'required|string|max:2',
            'id_number'                 => 'required|string',
            'nationality1'              => 'required|string|max:2',
            'residence'                 => 'required|string|max:2',
            'd_tph_number'              => 'required|string',
        ]);

        // Generate XML
        $xml    = new \DOMDocument('1.0', 'utf-8');
        $xml->formatOutput = true;
        $report = $xml->createElement('report');
        $xml->appendChild($report);

        $submissionDate = now()->format('Y-m-d\TH:i:s');
        $reportCode     = $request->report_type;

        // Top-level fields
        foreach ([
            'rentity_id'          => $config->rentity_id,
            'submission_code'     => 'E',
            'report_code'         => $reportCode,
            'entity_reference'    => $request->entity_reference,
            'submission_date'     => $submissionDate,
            'currency_code_local' => $request->currency_code,
        ] as $k => $v) {
            $report->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Reporting person (MLRO)
        $rp = $xml->createElement('reporting_person');
        $report->appendChild($rp);
        foreach ([
            'gender'       => $config->mlro_gender,
            'first_name'   => $config->mlro_first_name,
            'last_name'    => $config->mlro_last_name,
            'ssn'          => $config->mlro_ssn,
            'id_number'    => $config->mlro_id_number,
            'nationality1' => $config->mlro_nationality,
            'email'        => $config->mlro_email,
            'occupation'   => $config->mlro_occupation,
        ] as $k => $v) {
            $rp->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Location
        $loc = $xml->createElement('location');
        $report->appendChild($loc);
        foreach ([
            'address_type' => 'BU',
            'address'      => $config->entity_address,
            'city'         => $config->entity_city,
            'country_code' => $config->entity_country_code,
            'state'        => $config->entity_state ?? $config->entity_city,
        ] as $k => $v) {
            $loc->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Reason + action
        $reason = $reportCode === 'DPMSR'
            ? 'Sale Above AED 55000'
            : ($request->reason ?? 'Suspicious transaction');
        $action = 'KYC Documents Collected from Counterparty';
        $report->appendChild($xml->createElement('reason', htmlspecialchars($reason, ENT_QUOTES, 'UTF-8')));
        $report->appendChild($xml->createElement('action', htmlspecialchars($action, ENT_QUOTES, 'UTF-8')));

        // Activity
        $activity       = $xml->createElement('activity');
        $report->appendChild($activity);
        $report_parties = $xml->createElement('report_parties');
        $activity->appendChild($report_parties);
        $report_party   = $xml->createElement('report_party');
        $report_parties->appendChild($report_party);

        // Entity
        $entity = $xml->createElement('entity');
        $report_party->appendChild($entity);
        foreach ([
            'name'                 => $request->name,
            'commercial_name'      => $request->commercial_name,
            'incorporation_number' => $request->incorporation_number,
        ] as $k => $v) {
            $entity->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Entity phones
        $phones = $xml->createElement('phones');
        $entity->appendChild($phones);
        $phone  = $xml->createElement('phone');
        $phones->appendChild($phone);
        foreach ([
            'tph_contact_type'       => 'BU',
            'tph_communication_type' => 'L',
            'tph_number'             => $request->e_tph_number,
        ] as $k => $v) {
            $phone->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Incorporation
        foreach ([
            'incorporation_state'        => $request->incorporation_country_code,
            'incorporation_country_code' => $request->incorporation_country_code,
        ] as $k => $v) {
            $entity->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Director
        $director = $xml->createElement('director_id');
        $entity->appendChild($director);
        $bd = substr($request->birthdate, 0, 10) . 'T00:00:00';
        foreach ([
            'first_name'      => $request->first_name,
            'last_name'       => $request->last_name,
            'birthdate'       => $bd,
            'passport_number' => $request->passport_number,
            'passport_country'=> $request->passport_country,
            'id_number'       => $request->id_number,
            'nationality1'    => $request->nationality1,
            'residence'       => $request->residence,
        ] as $k => $v) {
            $director->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Director phones
        $dphones = $xml->createElement('phones');
        $director->appendChild($dphones);
        $dphone  = $xml->createElement('phone');
        $dphones->appendChild($dphone);
        foreach ([
            'tph_contact_type'       => 'BU',
            'tph_communication_type' => 'L',
            'tph_number'             => $request->d_tph_number,
        ] as $k => $v) {
            $dphone->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }
        $director->appendChild($xml->createElement('role', 'ATR'));

        // Party reason + comments
        $report_party->appendChild($xml->createElement('reason', htmlspecialchars($reason, ENT_QUOTES, 'UTF-8')));
        $report_party->appendChild($xml->createElement('comments', htmlspecialchars($request->comments ?? '', ENT_QUOTES, 'UTF-8')));

        // Goods & services
        $goods   = $xml->createElement('goods_services');
        $activity->appendChild($goods);
        $item    = $xml->createElement('item');
        $goods->appendChild($item);
        $regDate = substr($request->registration_date, 0, 10) . 'T00:00:00';
        foreach ([
            'item_type'         => 'GOLD',
            'estimated_value'   => $request->estimated_value,
            'disposed_value'    => $request->disposed_value,
            'currency_code'     => $request->currency_code,
            'size'              => $request->size,
            'size_uom'          => $request->size_uom,
            'registration_date' => $regDate,
        ] as $k => $v) {
            $item->appendChild($xml->createElement($k, htmlspecialchars($v, ENT_QUOTES, 'UTF-8')));
        }

        // Report indicators
        $indicators = $xml->createElement('report_indicators');
        $report->appendChild($indicators);
        $indicators->appendChild($xml->createElement('indicator', 'DPMSJ'));

        // Save XML file
        $clientSlug = preg_replace('/[^a-zA-Z0-9]/', '', substr($request->name, 0, 6)) ?: 'REPT';
        $filename   = strtoupper($reportCode) . '-' . $request->entity_reference . '-' . now()->format('Ymd') . '.xml';
        $path       = "goaml/{$tenant->id}/{$clientSlug}/{$filename}";
        Storage::disk('local')->put($path, $xml->saveXML());

        // Save DB record
        $saved = GoamlReport::create([
            'tenant_id'         => $tenant->id,
            'bullion_client_id' => $request->bullion_client_id ?: null,
            'report_type'       => $reportCode,
            'entity_reference'  => $request->entity_reference,
            'client_name'       => $request->name,
            'estimated_value'   => $request->estimated_value,
            'disposed_value'    => $request->disposed_value,
            'currency_code'     => $request->currency_code,
            'size'              => $request->size,
            'size_uom'          => $request->size_uom,
            'registration_date' => $request->registration_date,
            'reason'            => $reason,
            'comments'          => $request->comments,
            'xml_file_path'     => $path,
            'xml_file_name'     => $filename,
            'generated_by'      => auth()->id(),
        ]);

        return redirect()
            ->route('tenant.goaml.download', [$tenant->slug, $saved->id])
            ->with('success', "{$reportCode} report generated — {$filename}");
    }

    // ── STR / SAR for company service providers ────────────────────────────

    private function storeSuspicion(Request $request, $tenant)
    {
        $config = GoamlStaticConfig::where('tenant_id', $tenant->id)->firstOrFail();

        $data = $request->validate([
            'bullion_client_id' => 'required|integer',
            'report_type'       => 'required|in:STR,SAR',
            'entity_reference'  => 'required|string|max:100',
            'registration_date' => 'required|date|before_or_equal:today',
            'reason'            => 'required|string|max:4000',
            'action'            => 'required|string|max:4000',
            'indicators'        => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-\s,]+$/'],
            'comments'          => 'nullable|string|max:4000',
        ]);

        $client = BullionClient::where('tenant_id', $tenant->id)
            ->with(['signatories', 'shareholders'])
            ->findOrFail($data['bullion_client_id']);

        [$subject, $missing] = $this->subjectFor($client);
        if ($missing) {
            return back()->withInput()->withErrors(['client' => 'Add these to the client profile first: ' . implode(', ', $missing)]);
        }

        $xml = new \DOMDocument('1.0', 'utf-8');
        $xml->formatOutput = true;
        $add = function (\DOMNode $parent, string $name, $value = null) use ($xml) {
            $node = $xml->createElement($name);
            if ($value !== null) $node->appendChild($xml->createTextNode((string) $value));
            return $parent->appendChild($node);
        };
        $phone = function (\DOMNode $parent, string $number) use ($add) {
            $p = $add($add($parent, 'phones'), 'phone');
            $add($p, 'tph_contact_type', 'BU');
            $add($p, 'tph_communication_type', 'L');
            $add($p, 'tph_number', $number);
        };
        $person = function (\DOMNode $node, array $p) use ($add, $phone) {
            foreach (['first_name', 'last_name', 'birthdate', 'passport_number', 'passport_country', 'id_number', 'nationality1', 'residence'] as $k) {
                $add($node, $k, $p[$k]);
            }
            $phone($node, $p['phone']);
        };

        $report = $add($xml, 'report');
        foreach ([
            'rentity_id'          => $config->rentity_id,
            'submission_code'     => 'E',
            'report_code'         => $data['report_type'],
            'entity_reference'    => $data['entity_reference'],
            'submission_date'     => now()->format('Y-m-d\TH:i:s'),
            'currency_code_local' => 'AED',
        ] as $k => $v) $add($report, $k, $v);

        $rp = $add($report, 'reporting_person');
        foreach (['gender', 'first_name', 'last_name', 'ssn', 'id_number', 'nationality' => 'nationality1', 'email', 'occupation'] as $from => $to) {
            $add($rp, $to, $config->{'mlro_' . (is_string($from) ? $from : $to)});
        }

        $loc = $add($report, 'location');
        foreach ([
            'address_type' => 'BU',
            'address'      => $config->entity_address,
            'city'         => $config->entity_city,
            'country_code' => $config->entity_country_code,
            'state'        => $config->entity_state ?? $config->entity_city,
        ] as $k => $v) $add($loc, $k, $v);

        $add($report, 'reason', $data['reason']);
        $add($report, 'action', $data['action']);

        $party = $add($add($add($report, 'activity'), 'report_parties'), 'report_party');
        if ($client->client_type === 'individual') {
            $person($add($party, 'person'), $subject);
        } else {
            $entity = $add($party, 'entity');
            foreach (['name', 'commercial_name', 'incorporation_number'] as $k) $add($entity, $k, $subject[$k]);
            $phone($entity, $subject['phone']);
            $add($entity, 'incorporation_state', $subject['country']);
            $add($entity, 'incorporation_country_code', $subject['country']);
            $director = $add($entity, 'director_id');
            $person($director, $subject['director']);
            $add($director, 'role', 'ATR');
        }
        $add($party, 'reason', $data['reason']);
        $add($party, 'comments', $data['comments'] ?? '');

        $indicators = $add($report, 'report_indicators');
        foreach (preg_split('/[\s,]+/', trim($data['indicators']), -1, PREG_SPLIT_NO_EMPTY) as $code) {
            $add($indicators, 'indicator', strtoupper($code));
        }

        $reference = preg_replace('/[^a-zA-Z0-9_-]/', '-', $data['entity_reference']);
        $filename  = $data['report_type'] . '-' . $reference . '-' . now()->format('Ymd') . '.xml';
        $path      = "goaml/{$tenant->id}/{$client->id}/{$filename}";
        Storage::disk('local')->put($path, $xml->saveXML());

        $saved = GoamlReport::create([
            'tenant_id'         => $tenant->id,
            'bullion_client_id' => $client->id,
            'report_type'       => $data['report_type'],
            'entity_reference'  => $data['entity_reference'],
            'client_name'       => $client->displayName(),
            'estimated_value'   => 0,
            'disposed_value'    => 0,
            'currency_code'     => 'AED',
            'registration_date' => $data['registration_date'],
            'reason'            => $data['reason'],
            'comments'          => $data['comments'] ?? null,
            'xml_file_path'     => $path,
            'xml_file_name'     => $filename,
            'generated_by'      => auth()->id(),
        ]);

        return redirect()->route('tenant.goaml.download', [$tenant->slug, $saved->id]);
    }

    /** The reported party, taken from the client record, and whatever the record still lacks. */
    private function subjectFor(BullionClient $client): array
    {
        $individual = $client->client_type === 'individual';
        $director   = $individual ? null : ($client->signatories->first() ?? $client->shareholders->first());
        $who        = $individual ? $client : $director;
        $name       = explode(' ', trim((string) ($individual ? $client->full_name : ($director?->full_name ?? $director?->name))), 2);
        $dob        = $who?->dob ?? (! $individual ? $client->shareholders->first()?->dob : null);

        $person = [
            'first_name'       => $name[0] ?? '',
            'last_name'        => $name[1] ?? '',
            'birthdate'        => $dob ? \Carbon\Carbon::parse($dob)->format('Y-m-d\T00:00:00') : '',
            'passport_number'  => $who?->passport_number,
            'passport_country' => $who?->nationality,
            'id_number'        => $who?->eid_number ?: $who?->passport_number,
            'nationality1'     => $who?->nationality,
            'residence'        => $who?->country_of_residence ?? $who?->nationality,
            'phone'            => $client->phone,
        ];
        $labels = ['first_name' => 'first name', 'last_name' => 'surname', 'birthdate' => 'date of birth',
                   'passport_number' => 'passport number', 'nationality1' => 'nationality', 'phone' => 'phone number'];
        $missing = [];
        foreach ($labels as $key => $label) {
            if (blank($person[$key])) $missing[] = ($individual || $key === 'phone' ? '' : 'signatory ') . $label;
        }

        if ($individual) return [$person, $missing];

        $entity = [
            'name'                 => $client->company_name,
            'commercial_name'      => $client->company_name,
            'incorporation_number' => $client->trade_license_no,
            'country'              => $client->country_of_incorporation,
            'phone'                => $client->phone,
            'director'             => $person,
        ];
        foreach (['name' => 'company name', 'incorporation_number' => 'trade licence number', 'country' => 'country of incorporation'] as $key => $label) {
            if (blank($entity[$key])) $missing[] = $label;
        }

        return [$entity, $missing];
    }

    // ── Download XML ───────────────────────────────────────────────────────

    public function download(string $slug, GoamlReport $report)
    {
        $tenant = app('tenant');
        abort_if($report->tenant_id !== $tenant->id, 404);

        if (!Storage::disk('local')->exists($report->xml_file_path)) {
            abort(404, 'XML file not found.');
        }

        return Storage::disk('local')->download($report->xml_file_path, $report->xml_file_name);
    }

    // ── Settings ───────────────────────────────────────────────────────────

    public function settings()
    {
        $tenant  = app('tenant');
        $config  = GoamlStaticConfig::where('tenant_id', $tenant->id)->first();
        $countries = Country::orderBy('country_name')->pluck('country_name', 'country_code')->toArray();
        return view('tenant.goaml.settings', compact('tenant', 'config', 'countries'));
    }

    public function saveSettings(Request $request)
    {
        $tenant = app('tenant');
        $request->validate([
            'rentity_id'          => 'required|string',
            'entity_name'         => 'required|string',
            'entity_address'      => 'required|string',
            'entity_city'         => 'required|string',
            'entity_country_code' => 'required|string|max:2',
            'mlro_gender'         => 'required|in:M,F',
            'mlro_first_name'     => 'required|string',
            'mlro_last_name'      => 'required|string',
            'mlro_ssn'            => 'required|string',
            'mlro_id_number'      => 'required|string',
            'mlro_nationality'    => 'required|string|max:2',
            'mlro_email'          => 'required|email',
            'mlro_occupation'     => 'required|string',
        ]);

        GoamlStaticConfig::updateOrCreate(
            ['tenant_id' => $tenant->id],
            array_merge($request->except(['_token']), ['tenant_id' => $tenant->id])
        );

        return redirect()->route('tenant.goaml', $tenant->slug)
            ->with('success', 'goAML configuration saved.');
    }

    // ── Delete report ──────────────────────────────────────────────────────

    public function destroy(string $slug, GoamlReport $report)
    {
        $tenant = app('tenant');
        abort_if($report->tenant_id !== $tenant->id, 404);

        if ($report->xml_file_path) {
            Storage::disk('local')->delete($report->xml_file_path);
        }
        $report->delete();

        return back()->with('success', 'Report deleted.');
    }
}