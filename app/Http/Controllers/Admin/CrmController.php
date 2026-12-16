<?php
// app/Http/Controllers/Admin/CrmController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmClient;
use App\Models\CrmNote;
use App\Models\CrmTask;
use App\Models\CrmDocument;
use App\Models\CrmSla;
use App\Models\CrmQuotation;
use App\Models\CrmEmployeeTraining;
use App\Models\SlaTemplate;
use App\Models\QuotationTemplate;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CrmController extends Controller
{
    // ── Client list ────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $query = CrmClient::with(['assignee', 'tasks']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('company_name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('license_number', 'like', "%{$s}%")
                  ->orWhere('contact_person', 'like', "%{$s}%");
            });
        }

        if ($request->filled('stage'))  $query->where('stage', $request->stage);
        if ($request->filled('status')) $query->where('status', $request->status);

        $clients  = $query->latest()->paginate(25)->withQueryString();
        $staff    = User::whereNull('tenant_id')->orderBy('name')->get();

        // Pipeline counts for summary bar
        $pipeline = CrmClient::selectRaw('stage, count(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage');

        return view('admin.crm.index', compact('clients', 'staff', 'pipeline'));
    }

    // ── Create form ────────────────────────────────────────────────────────
    public function create()
    {
        $staff = User::whereNull('tenant_id')->orderBy('name')->get();
        return view('admin.crm.create', compact('staff'));
    }

    // ── Store new client ───────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'portal_type'  => 'required|in:bullion,real_estate,other,none',
        ]);

        $client = CrmClient::create(array_merge(
            $request->except(['shareholders', 'contacts', '_token']),
            ['created_by' => auth()->id()]
        ));

        // Shareholders
        foreach ($request->input('shareholders', []) as $sh) {
            if (!empty($sh['shareholder_name'])) {
                $client->shareholders()->create($sh);
            }
        }

        // Contact persons
        foreach ($request->input('contacts', []) as $i => $ct) {
            if (!empty($ct['name'])) {
                $client->contacts()->create(array_merge($ct, [
                    'is_primary' => $i === 0,
                ]));
            }
        }

        // Auto-create tenant portal if not 'none'
        if ($request->portal_type !== 'none') {
            $slug   = CrmClient::generateSlug($client->company_name);
            $tenant = Tenant::create([
                'crm_client_id' => $client->id,
                'business_type' => ['bullion' => 'gold', 'real_estate' => 'real_estate'][$request->portal_type] ?? 'other',
                'name'          => $client->company_name,
                'slug'          => $slug,
                'contact_email' => $client->email,
                'is_active'     => true,
                'settings'      => ['type' => $request->portal_type],
            ]);
        }

        return redirect()
            ->route('crm.show', $client->id)
            ->with('success', 'Client created. Tenant portal auto-generated.');
    }

    public function destroy(CrmClient $crm)
    {
        $crm->delete();
        return redirect()->route('crm.index')->with('success', 'Client deleted.');
    }
    public function edit(CrmClient $crm)
    {
        $crm->load(['shareholders', 'contacts']);
        $stages = ['lead'=>'Lead','qualified'=>'Qualified','proposal_sent'=>'Proposal Sent','negotiation'=>'Negotiation','onboarding'=>'Onboarding','active'=>'Active','inactive'=>'Inactive'];
        return view('admin.crm.edit', compact('crm', 'stages'));
    }

    public function update(Request $request, CrmClient $crm)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
        ]);

        $data = $request->except(['shareholders', 'contacts', '_token', '_method']);

        // Protect enum fields from being set to null/empty
        foreach (['stage', 'status', 'portal_type'] as $field) {
            if (empty($data[$field])) {
                unset($data[$field]);
            }
        }

        $crm->update($data);

        // Update shareholders
        $crm->shareholders()->delete();
        foreach ($request->input('shareholders', []) as $sh) {
            if (!empty($sh['shareholder_name'])) {
                $crm->shareholders()->create($sh);
            }
        }

        // Update contacts
        $crm->contacts()->delete();
        foreach ($request->input('contacts', []) as $i => $ct) {
            if (!empty($ct['name'])) {
                $crm->contacts()->create(array_merge($ct, ['is_primary' => $i === 0]));
            }
        }

        return redirect()
            ->route('crm.show', $crm->id)
            ->with('success', 'Client updated successfully.');
    }

    // ── Client profile ─────────────────────────────────────────────────────
    public function show(CrmClient $crm)
    {
        $crm->load(['shareholders', 'contacts', 'documents', 'notes.author', 'tasks.assignee', 'slas', 'quotations', 'tenant', 'assignee', 'trainings']);
        $staff        = User::whereNull('tenant_id')->orderBy('name')->get();
        $slaTemplates = SlaTemplate::where('is_active', true)->orderBy('name')->get();
        $qtTemplates  = QuotationTemplate::where('is_active', true)->orderBy('name')->get();
        return view('admin.crm.show', compact('crm', 'staff', 'slaTemplates', 'qtTemplates'));
    }

    // ── Tasks index ────────────────────────────────────────────────────────
    public function tasksIndex()
    {
        $clients = CrmClient::with(['tasks' => function ($q) {
                $q->whereIn('status', ['pending', 'in_progress'])
                  ->with('assignee')
                  ->orderBy('due_date');
            }])
            ->whereHas('tasks', fn($q) => $q->whereIn('status', ['pending', 'in_progress']))
            ->orderBy('company_name')
            ->get();

        return view('admin.crm.tasks', compact('clients'));
    }

    // ── Add note ───────────────────────────────────────────────────────────
    public function addNote(Request $request, CrmClient $crm)
    {
        $request->validate(['body' => 'required', 'type' => 'required']);
        $crm->notes()->create(array_merge(
            $request->only(['type', 'subject', 'body', 'interaction_at']),
            ['created_by' => auth()->id()]
        ));
        return back()->with('success', 'Note added.');
    }

    // ── Add task ───────────────────────────────────────────────────────────
    public function addTask(Request $request, CrmClient $crm)
    {
        $request->validate(['task_description' => 'required']);
        $crm->tasks()->create(array_merge(
            $request->only(['task_description', 'due_date', 'priority', 'assigned_to']),
            ['created_by' => auth()->id()]
        ));
        return back()->with('success', 'Task added.');
    }

    // ── Complete task ──────────────────────────────────────────────────────
    public function completeTask(CrmTask $task)
    {
        $task->update(['status' => 'completed', 'completed_at' => now()]);
        return back()->with('success', 'Task marked complete.');
    }

    // ── AI quick task capture — parse ──────────────────────────────────────
    public function quickCapture(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate(['text' => 'required|string|min:3']);

        $today = now()->format('Y-m-d');
        $text  = $request->input('text');

        if (!config('services.anthropic.key')) {
            return response()->json(['error' => 'ANTHROPIC_API_KEY not configured.'], 500);
        }

        $prompt = <<<PROMPT
Today's date is {$today}. Parse this task instruction into structured JSON.

Input: "{$text}"

Return ONLY valid JSON with these fields:
{
  "client_name": "extracted company or person name, or null if none mentioned",
  "task": "the task to do — clear and concise",
  "due_date": "YYYY-MM-DD format, or null if not mentioned",
  "priority": "high | medium | low",
  "notes": "any extra context, or null"
}

Rules:
- due_date: "today" = {$today}, "tomorrow" = next day, "next week" = 7 days, day names = nearest upcoming
- priority: urgent/asap/critical = high, normal = medium, whenever/low priority = low
- task: start with a verb (Call, Send, Follow up, Review, Prepare)
- Return ONLY the JSON object, no markdown, no explanation
PROMPT;

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'x-api-key'         => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(20)->post('https://api.anthropic.com/v1/messages', [
                'model'      => 'claude-haiku-4-5-20251001',
                'max_tokens' => 256,
                'messages'   => [['role' => 'user', 'content' => $prompt]],
            ]);

            if (!$response->successful()) {
                return response()->json(['error' => 'AI parsing failed.'], 422);
            }

            $raw    = trim($response->json('content.0.text', ''));
            $raw    = preg_replace('/^```(?:json)?\s*/m', '', $raw);
            $raw    = preg_replace('/```\s*$/m', '', $raw);
            $parsed = json_decode(trim($raw), true);

            if (!$parsed) {
                return response()->json(['error' => 'Could not parse. Please try again.'], 422);
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'AI error: ' . $e->getMessage()], 500);
        }

        // Fuzzy-match client name
        $matchedClient = null;
        $suggestions   = [];

        if (!empty($parsed['client_name'])) {
            $name = $parsed['client_name'];
            $matchedClient = CrmClient::where('company_name', 'like', "%{$name}%")
                ->orWhere('contact_person', 'like', "%{$name}%")
                ->select('id', 'company_name', 'contact_person', 'stage')
                ->first();

            if (!$matchedClient) {
                $suggestions = CrmClient::where('company_name', 'like', "%{$name}%")
                    ->orWhere('contact_person', 'like', "%{$name}%")
                    ->select('id', 'company_name', 'contact_person')
                    ->limit(5)
                    ->get()
                    ->map(fn($c) => ['id' => $c->id, 'display' => $c->company_name ?: $c->contact_person])
                    ->values();
            }
        }

        $parsed['matched_client']     = $matchedClient ? [
            'id'      => $matchedClient->id,
            'display' => $matchedClient->company_name ?: $matchedClient->contact_person,
        ] : null;
        $parsed['client_suggestions'] = $suggestions;

        return response()->json($parsed);
    }

    // ── AI quick task capture — save ───────────────────────────────────────
    public function quickCaptureSave(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'crm_client_id'    => 'required|exists:crm_clients,id',
            'task_description' => 'required|string',
            'due_date'         => 'nullable|date',
            'priority'         => 'nullable|in:low,medium,high',
        ]);

        \App\Models\CrmTask::create([
            'crm_client_id'    => $request->crm_client_id,
            'task_description' => $request->task_description,
            'due_date'         => $request->due_date ?: null,
            'priority'         => $request->priority ?? 'medium',
            'status'           => 'pending',
            'created_by'       => auth()->id(),
        ]);

        $client = CrmClient::find($request->crm_client_id);

        return response()->json([
            'success'     => true,
            'client_name' => $client?->company_name ?: $client?->contact_person,
            'profile_url' => route('crm.show', $request->crm_client_id),
        ]);
    }

    // ── JSON client search for quick task modal ────────────────────────────
    public function searchJson(Request $request): \Illuminate\Http\JsonResponse
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) return response()->json([]);

        $clients = CrmClient::where('company_name', 'like', "%{$q}%")
            ->orWhere('contact_person', 'like', "%{$q}%")
            ->select('id', 'company_name', 'contact_person')
            ->limit(6)
            ->get()
            ->map(fn($c) => ['id' => $c->id, 'display' => $c->company_name ?: $c->contact_person]);

        return response()->json($clients);
    }

    // ── Upload document ────────────────────────────────────────────────────
    public function uploadDocument(Request $request, CrmClient $crm)
    {
        $request->validate(['file' => 'required|file|max:10240', 'document_label' => 'required', 'document_type' => 'required']);
        $file = $request->file('file');
        $path = $file->store("crm/{$crm->id}", 'local');
        $crm->documents()->create([
            'document_type'  => $request->document_type,
            'document_label' => $request->document_label,
            'file_path'      => $path,
            'file_name'      => $file->getClientOriginalName(),
            'mime_type'      => $file->getMimeType(),
            'file_size'      => $file->getSize(),
            'expiry_date'    => $request->expiry_date ?: null,
            'notes'          => $request->notes,
            'uploaded_by'    => auth()->id(),
        ]);
        return back()->with('success', 'Document uploaded.');
    }

    // ── Download document ──────────────────────────────────────────────────
    public function downloadDocument(CrmDocument $document)
    {
        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }

    // ── Delete document ────────────────────────────────────────────────────
    public function deleteDocument(CrmDocument $document)
    {
        Storage::disk('local')->delete($document->file_path);
        $document->delete();
        return back()->with('success', 'Document deleted.');
    }

    // ── Create SLA from template ───────────────────────────────────────────
    public function createSla(Request $request, CrmClient $crm)
    {
        $request->validate(['sla_template_id' => 'required|exists:sla_templates,id']);
        $template = SlaTemplate::findOrFail($request->sla_template_id);

        CrmSla::create([
            'crm_client_id'   => $crm->id,
            'sla_template_id' => $template->id,
            'sla_reference'   => CrmSla::generateReference(),
            'name'            => $template->name,
            'scope_of_work'   => $template->scope_of_work,
            'client_obligations' => $template->client_obligations,
            'deliverables'    => $template->deliverables,
            'fee'             => $request->fee ?? $template->default_fee,
            'fee_frequency'   => $template->fee_frequency,
            'payment_terms'   => $template->payment_terms,
            'start_date'      => $request->start_date,
            'end_date'        => $request->end_date,
            'status'          => 'draft',
            'created_by'      => auth()->id(),
        ]);

        return back()->with('success', 'SLA created from template.');
    }

    // ── Update SLA status ──────────────────────────────────────────────────
    public function updateSlaStatus(Request $request, CrmSla $sla)
    {
        $sla->update(['status' => $request->status]);
        return back()->with('success', 'SLA status updated.');
    }

    // ── Upload signed SLA ──────────────────────────────────────────────────
    public function uploadSignedSla(Request $request, CrmSla $sla)
    {
        $request->validate(['file' => 'required|file|max:10240']);
        $file = $request->file('file');
        $path = $file->store("crm/slas", 'local');
        $sla->update([
            'signed_copy_path' => $path,
            'signed_date'      => $request->signed_date ?? now()->toDateString(),
            'status'           => 'signed',
        ]);
        return back()->with('success', 'Signed SLA uploaded.');
    }

    // ── Create quotation from template ─────────────────────────────────────
    public function createQuotation(Request $request, CrmClient $crm)
    {
        $request->validate(['quotation_template_id' => 'required|exists:quotation_templates,id']);
        $template = QuotationTemplate::findOrFail($request->quotation_template_id);

        $subtotal = collect($template->line_items)->sum(fn($i) => ($i['qty'] ?? 1) * ($i['unit_price'] ?? 0));
        $vat      = round($subtotal * 0.05, 2);

        CrmQuotation::create([
            'crm_client_id'          => $crm->id,
            'quotation_template_id'  => $template->id,
            'quotation_reference'    => CrmQuotation::generateReference(),
            'subject'                => $template->name,
            'line_items'             => $template->line_items,
            'subtotal'               => $subtotal,
            'vat_amount'             => $vat,
            'total_amount'           => $subtotal + $vat,
            'terms'                  => $template->terms,
            'issued_date'            => now()->toDateString(),
            'valid_until'            => now()->addDays($template->validity_days)->toDateString(),
            'status'                 => 'draft',
            'created_by'             => auth()->id(),
        ]);

        return back()->with('success', 'Quotation created.');
    }

    // ── Update pipeline stage ──────────────────────────────────────────────
    public function updateStage(Request $request, CrmClient $crm)
    {
        $crm->update(['stage' => $request->stage]);
        return back()->with('success', 'Stage updated.');
    }

    // ── Convert CRM client to tenant portal ───────────────────────────────

    public function convertToPortal(Request $request, CrmClient $crm)
    {
        $request->validate([
            'business_type'  => 'required|in:' . implode(',', array_keys(\App\Support\SectorConfig::sectors())),
            'admin_email'    => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8',
        ]);

        if ($crm->tenant_id || $crm->tenantPortal()->exists()) {
            return back()->with('error', 'This client already has a portal.');
        }

        // Generate slug from company name
        $base = \Illuminate\Support\Str::slug($crm->company_name);
        $slug = $base;
        $i = 2;
        while (\App\Models\Tenant::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        // Create tenant
        $tenant = \App\Models\Tenant::create([
            'crm_client_id' => $crm->id,
            'name'          => $crm->company_name,
            'slug'          => $slug,
            'business_type' => $request->business_type,
            'contact_email' => $crm->email ?? $request->admin_email,
            'phone'         => $crm->telephone,
            'address'       => $crm->address,
            'is_active'     => true,
        ]);

        // Create portal login user
        \App\Models\User::create([
            'name'      => $request->admin_name ?? $crm->contact_person ?? $crm->company_name,
            'email'     => $request->admin_email,
            'password'  => \Illuminate\Support\Facades\Hash::make($request->admin_password),
            'role'      => 'admin',
            'tenant_id' => $tenant->id,
        ]);

        // Link CRM client to tenant
        $portalType = in_array($request->business_type, ['bullion','real_estate']) 
            ? $request->business_type 
            : 'other';

        $crm->update([
            'portal_type' => $portalType,
            'stage'       => 'active',
        ]);

        return back()->with('success',
            "Portal created: {$tenant->portalUrl()} — Login: {$request->admin_email} / {$request->admin_password}"
        );
    }

    // ── Employee Training ──────────────────────────────────────────────────────

    public function storeTraining(Request $request, CrmClient $crm)
    {
        $data = $request->validate([
            'employee_name'  => 'required|string|max:200',
            'employee_role'  => 'nullable|string|max:200',
            'training_type'  => 'required|string|max:200',
            'training_date'  => 'required|date',
            'expiry_date'    => 'nullable|date|after:training_date',
            'trainer'        => 'nullable|string|max:200',
            'notes'          => 'nullable|string',
            'status'         => 'required|in:completed,pending,expired',
            'certificate'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'material'             => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,jpg,png|max:20480',
            'certificate_template' => 'nullable|integer|min:1|max:3',
            'signatory_name'       => 'nullable|string|max:200',
            'signatory_title'      => 'nullable|string|max:200',
        ]);

        if ($request->hasFile('certificate')) {
            $data['certificate_path'] = $request->file('certificate')
                ->store("crm/{$crm->id}/training/certificates", 'local');
        }
        if ($request->hasFile('material')) {
            $data['material_path'] = $request->file('material')
                ->store("crm/{$crm->id}/training/materials", 'local');
        }

        $crm->trainings()->create($data);

        return back()->with('success', 'Training record added.')->withFragment('tab-training');
    }

    public function updateTraining(Request $request, CrmEmployeeTraining $training)
    {
        $validated = $request->validate([
            'employee_name'        => 'required|string|max:255',
            'employee_role'        => 'nullable|string|max:255',
            'employee_id_number'   => 'nullable|string|max:100',
            'crm_client_id'        => 'required|exists:crm_clients,id',
            'status'               => 'required|in:completed,pending',
            'expiry_date'          => 'nullable|date',
            'signatory_name'       => 'nullable|string|max:255',
            'signatory_title'      => 'nullable|string|max:255',
            'certificate_template' => 'nullable|integer|min:1|max:3',
        ]);

        $training->update($validated);

        return back()->with('success', 'Record updated.');
    }

    public function deleteTraining(CrmEmployeeTraining $training)
    {
        if ($training->certificate_path) \Storage::disk('local')->delete($training->certificate_path);
        if ($training->material_path)    \Storage::disk('local')->delete($training->material_path);
        $training->delete();
        return back()->with('success', 'Training record deleted.');
    }

    public function downloadCertificate(CrmEmployeeTraining $training)
    {
        abort_unless($training->certificate_path && \Storage::disk('local')->exists($training->certificate_path), 404);
        return \Storage::disk('local')->download($training->certificate_path,
            'Certificate-' . \Str::slug($training->employee_name) . '-' . $training->training_date->format('Ymd') . '.' . pathinfo($training->certificate_path, PATHINFO_EXTENSION)
        );
    }

    public function downloadMaterial(CrmEmployeeTraining $training)
    {
        abort_unless($training->material_path && \Storage::disk('local')->exists($training->material_path), 404);
        return \Storage::disk('local')->download($training->material_path,
            'Material-' . \Str::slug($training->training_type) . '.' . pathinfo($training->material_path, PATHINFO_EXTENSION)
        );
    }

    public function generateCertificate(CrmEmployeeTraining $training)
    {
        $training->load('client');
        $template = 'admin.training.certificate_' . max(1, min(3, (int) $training->certificate_template));

        $logoPath = public_path('images/logo.png');
        $logoB64  = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $sigPath  = storage_path('app/public/certificate/signature.png');
        $sigB64   = file_exists($sigPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($sigPath))
            : null;

        $stampPath = storage_path('app/public/certificate/stamp.png');
        $stampB64  = file_exists($stampPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($stampPath))
            : null;

        $verifyUrl = route('certificate.verify', $training->id);
        $qrSvg     = QrCode::format('svg')->size(80)->errorCorrection('M')->generate($verifyUrl);
        $qrB64     = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        $html = view($template, compact('training', 'logoB64', 'sigB64', 'stampB64', 'qrB64', 'verifyUrl'))->render();

        $filename = 'BA-CERT-' . $training->id . '-' . $training->training_date->format('Ymd') . '.pdf';

        putenv('HOME=/tmp');

        $pdf = Browsershot::html($html)
            ->setChromePath('/usr/bin/google-chrome-stable')
            ->setNodeModulePath('/usr/lib/node_modules')
            ->addChromiumArguments(['disable-dev-shm-usage', 'disable-gpu', 'no-zygote'])
            ->format('A4')
            ->landscape()
            ->noSandbox()
            ->showBackground()
            ->pdf();

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

}
