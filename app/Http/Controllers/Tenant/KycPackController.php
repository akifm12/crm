<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CrmDocument;
use App\Models\TenantDocument;
use App\Support\KycPack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/** The tenant's own KYC pack: checklist, declarations to sign, and one zip of everything on file. */
class KycPackController extends Controller
{
    public function index()
    {
        $tenant = app('tenant');
        $pack = KycPack::build($tenant);

        return view('tenant.docs.kyc_pack', compact('tenant', 'pack'));
    }

    public function declaration(Request $request, string $slug, string $type, ReportController $reports)
    {
        $tenant = app('tenant');
        $isPersonal = array_key_exists($type, KycPack::PERSON_DECLARATIONS);
        $title = KycPack::PERSON_DECLARATIONS[$type] ?? KycPack::COMPANY_DECLARATIONS[$type] ?? null;
        abort_unless($title, 404);

        $owners = KycPack::owners($tenant);
        $owner = null;
        if ($isPersonal) {
            $owner = $owners->first(fn ($o) => KycPack::personKey($o->shareholder_name) === $request->query('person'));
            abort_unless($owner, 404);
        }

        $html = view('tenant.reports.kyc_pack_declaration', [
            'type'    => $type,
            'title'   => $title,
            'company' => $this->companyDetails($tenant),
            'owner'   => $owner,
            // Owners with no percentage recorded are listed too, for the signatory to complete
            'ubos'    => $owners->filter(fn ($o) => $o->is_ubo || $o->ownership_percentage === null || $o->ownership_percentage >= 25),
            'logo'    => $this->logo($tenant),
        ])->render();

        $name = $title . ($owner ? ' - ' . $owner->shareholder_name : '');

        return response()->download($reports->htmlToPdfFile($html), $this->safe($name) . '.pdf')->deleteFileAfterSend(true);
    }

    public function upload(Request $request)
    {
        $tenant = app('tenant');
        $types = array_merge(
            array_map(fn ($c) => $c[0], KycPack::COMPANY),
            array_map(fn ($p) => $p[0], KycPack::PERSON),
            KycPack::COMPANY_DECLARATIONS,
            KycPack::PERSON_DECLARATIONS,
        );
        $request->validate([
            'document_type' => 'required|in:' . implode(',', array_keys($types)),
            'file'          => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png',
            'expiry_date'   => 'nullable|date',
        ]);

        $type = $request->document_type;
        $owner = null;
        if (isset(KycPack::PERSON[$type]) || isset(KycPack::PERSON_DECLARATIONS[$type])) {
            $owner = KycPack::owners($tenant)->first(fn ($o) => KycPack::personKey($o->shareholder_name) === $request->person);
            abort_unless($owner, 404);
        }

        $file = $request->file('file');
        TenantDocument::create([
            'tenant_id'      => $tenant->id,
            'document_type'  => $type,
            'person_name'    => $owner?->shareholder_name,
            'document_label' => $types[$type] . ($owner ? ' - ' . $owner->shareholder_name : ''),
            'file_path'      => $file->store("tenants/{$tenant->id}/kyc", 'local'),
            'file_name'      => $file->getClientOriginalName(),
            'mime_type'      => $file->getMimeType(),
            'file_size'      => $file->getSize(),
            'expiry_date'    => $request->expiry_date,
            'uploaded_by'    => auth()->id(),
        ]);

        return back()->with('success', 'Document uploaded.');
    }

    /** A document Blue Arrow holds on the CRM for this tenant */
    public function held(string $slug, int $id)
    {
        $tenant = app('tenant');
        $allowed = array_filter(array_merge(
            array_column(KycPack::COMPANY, 1), array_column(KycPack::PERSON, 1),
        ));
        abort_unless($tenant->crm_client_id, 404);
        $document = CrmDocument::where('crm_client_id', $tenant->crm_client_id)
            ->whereIn('document_type', $allowed)->findOrFail($id);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'File not found.');

        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }

    public function download(ReportController $reports)
    {
        $tenant = app('tenant');
        $pack = KycPack::build($tenant);

        $entries = [];   // [folder, name, document]
        foreach ($pack['company'] as $slot) {
            $entries[] = ['1 Company', $slot['label'], $slot['file']];
        }
        foreach ($pack['people'] as $person) {
            $folder = '2 Owners/' . $this->safe($person['owner']->shareholder_name);
            foreach (array_merge($person['slots'], $person['declarations']) as $slot) {
                $entries[] = [$folder, $slot['label'], $slot['file']];
            }
        }
        foreach ($pack['unassigned'] as $document) {
            $entries[] = ['2 Owners/Other passports', $document->document_label, $document];
        }
        foreach ($pack['declarations'] as $slot) {
            $entries[] = ['3 Company declarations', $slot['label'], $slot['file']];
        }

        $disk = Storage::disk('local');
        $contents = [];
        $used = [];
        foreach ($entries as [$folder, $label, $document]) {
            if (! $document || ! $disk->exists($document->file_path)) {
                continue;
            }
            $extension = strtolower(pathinfo($document->file_name, PATHINFO_EXTENSION)) ?: 'pdf';
            $name = $folder . '/' . $this->safe($label);
            for ($n = 2, $try = $name; isset($used[strtolower("$try.$extension")]); $n++) {
                $try = "$name ($n)";
            }
            $used[strtolower("$try.$extension")] = true;
            $contents[] = [
                'entry'  => "$try.$extension",
                'path'   => $disk->path($document->file_path),
                'folder' => $folder,
                'label'  => $label,
                'expiry' => $document->expiry_date,
            ];
        }

        if (! $contents) {
            return back()->with('error', 'There are no documents on file yet. Upload at least one first.');
        }

        $company = $this->companyDetails($tenant);
        $cover = $reports->htmlToPdfFile(view('tenant.reports.kyc_pack_cover', [
            'company' => $company, 'contents' => collect($contents)->groupBy('folder'), 'logo' => $this->logo($tenant),
        ])->render());

        $zipPath = storage_path('app/tmp/kyc_' . Str::random(20) . '.zip');
        $zip = new ZipArchive();
        abort_unless($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);
        $zip->addFile($cover, 'Contents.pdf');
        foreach ($contents as $item) {
            $zip->addFile($item['path'], $item['entry']);
        }
        $zip->close();
        @unlink($cover);

        return response()->download($zipPath, 'KYC pack - ' . $this->safe($company['name']) . ' - ' . now()->format('Y-m-d') . '.zip')
            ->deleteFileAfterSend(true);
    }

    private function companyDetails($tenant): array
    {
        $crm = KycPack::crmClient($tenant);

        return [
            'name'      => $crm?->company_name ?: $tenant->name,
            'licence'   => $crm?->license_number ?: $tenant->trade_license_no,
            'authority' => $crm?->license_authority,
            'address'   => $crm?->address ?: $tenant->address,
            'trn'       => $crm?->trn ?: $tenant->vat_trn,
        ];
    }

    /** The tenant's logo embedded in the page, so the PDF renderer needs no web request */
    private function logo($tenant): ?string
    {
        $path = $tenant->logo_url;
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }
        $mime = str_ends_with(strtolower($path), '.svg') ? 'image/svg+xml' : (Storage::disk('public')->mimeType($path) ?: 'image/png');

        return 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('public')->get($path));
    }

    /** Names come from the database and end up as file names inside the zip */
    private function safe(string $name): string
    {
        $name = trim(preg_replace(['~[\\\\/:*?"<>|\x00-\x1F]+~u', '~\s+~u'], ' ', $name), " .");

        return Str::limit($name ?: 'document', 100, '');
    }
}
