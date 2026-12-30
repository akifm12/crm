<?php

namespace App\Support;

use App\Models\CrmDocument;
use App\Models\Tenant;
use App\Models\TenantDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The tenant's own KYC pack: what a bank or supplier asks the tenant for.
 * Files come from the tenant's portal uploads and, where the tenant has none,
 * from what Blue Arrow holds on the CRM client. Owners come from the CRM.
 */
class KycPack
{
    /** key => [label, CRM document type that can fill it] */
    public const COMPANY = [
        'trade_license'   => ['Trade licence', 'trade_license'],
        'moa'             => ['Memorandum of Association', 'moa'],
        'cert_incorp'     => ['Certificate of incorporation', 'certificate_incorp'],
        'ejari'           => ['Ejari / tenancy contract', null],
        'vat_certificate' => ['VAT registration certificate', 'vat_certificate'],
        'proof_of_funds'  => ['Proof of funds (e.g. bank statement)', null],
        'signatory_passport' => ['Authorised signatory passport', 'signatory_passport'],
        'signatory_eid'   => ['Authorised signatory Emirates ID', 'signatory_eid'],
    ];

    /** Uploaded once for each owner */
    public const PERSON = [
        'owner_passport'      => ['Passport', 'shareholder_passport'],
        'owner_visa'          => ['UAE residence visa', null],
        'owner_eid'           => ['Emirates ID', null],
        'owner_address_proof' => ['Proof of residential address', null],
    ];

    public const COMPANY_DECLARATIONS = [
        'decl_sof' => 'Source of funds declaration',
        'decl_ubo' => 'Ultimate beneficial owner (UBO) declaration',
    ];

    public const PERSON_DECLARATIONS = [
        'decl_wealth'    => 'Source of wealth declaration',
        'decl_pep'       => 'Politically exposed person (PEP) declaration',
        'decl_residence' => 'Proof of residence declaration',
    ];

    /** Document types that belong to this page only, not to "Company docs" */
    public static function ownTypes(): array
    {
        $shared = ['trade_license', 'moa'];

        return array_values(array_diff(array_merge(
            array_keys(self::COMPANY), array_keys(self::PERSON),
            array_keys(self::COMPANY_DECLARATIONS), array_keys(self::PERSON_DECLARATIONS),
        ), $shared));
    }

    public static function owners(Tenant $tenant): Collection
    {
        $crm = self::crmClient($tenant);

        return $crm ? $crm->shareholders()->orderBy('id')->get() : collect();
    }

    public static function crmClient(Tenant $tenant)
    {
        return $tenant->crm_client_id ? \App\Models\CrmClient::find($tenant->crm_client_id) : null;
    }

    /** Folder- and query-safe version of an owner's name */
    public static function personKey(string $name): string
    {
        return Str::slug($name) ?: md5($name);
    }

    public static function build(Tenant $tenant): array
    {
        $uploads = TenantDocument::where('tenant_id', $tenant->id)->orderByDesc('id')->get();
        $crmDocs = $tenant->crm_client_id
            ? CrmDocument::where('crm_client_id', $tenant->crm_client_id)->orderByDesc('id')->get()
            : collect();

        // A record whose file is gone counts as missing, so it gets uploaded again
        $onDisk = fn ($d) => Storage::disk('local')->exists($d->file_path);
        $uploads = $uploads->filter($onDisk)->values();
        $crmDocs = $crmDocs->filter($onDisk)->values();

        $company = [];
        foreach (self::COMPANY as $key => [$label, $crmType]) {
            $file = $uploads->first(fn ($d) => $d->document_type === $key && ! $d->person_name);
            $file ??= $crmType ? $crmDocs->firstWhere('document_type', $crmType) : null;
            $company[$key] = ['label' => $label, 'file' => $file];
        }

        $owners = self::owners($tenant);
        $claimed = [];
        $people = [];
        foreach ($owners as $owner) {
            $name = $owner->shareholder_name;
            $mine = $uploads->filter(fn ($d) => $d->person_name && self::personKey($d->person_name) === self::personKey($name));
            $slots = [];
            foreach (self::PERSON as $key => [$label, $crmType]) {
                $file = $mine->firstWhere('document_type', $key);
                if (! $file && $crmType) {
                    $file = $crmDocs->first(fn ($d) => $d->document_type === $crmType && self::namesPerson($d, $name));
                    if ($file) {
                        $claimed[] = $file->id;
                    }
                }
                $slots[$key] = ['label' => $label, 'file' => $file];
            }
            $declarations = [];
            foreach (self::PERSON_DECLARATIONS as $key => $label) {
                $declarations[$key] = ['label' => $label, 'file' => $mine->firstWhere('document_type', $key)];
            }
            $people[self::personKey($name)] = ['owner' => $owner, 'slots' => $slots, 'declarations' => $declarations];
        }

        $declarations = [];
        foreach (self::COMPANY_DECLARATIONS as $key => $label) {
            $declarations[$key] = ['label' => $label, 'file' => $uploads->firstWhere('document_type', $key)];
        }

        // Owner passports on the CRM whose label names no owner: still part of the pack
        $unassigned = $crmDocs->where('document_type', 'shareholder_passport')->whereNotIn('id', $claimed)->values();

        return compact('company', 'declarations', 'people', 'unassigned');
    }

    private static function namesPerson($document, string $name): bool
    {
        $parts = preg_split('/\s+/', mb_strtolower(trim($name)), -1, PREG_SPLIT_NO_EMPTY);
        $text = mb_strtolower($document->document_label . ' ' . $document->file_name);

        return $parts && str_contains($text, $parts[0]) && str_contains($text, end($parts));
    }
}
