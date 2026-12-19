<?php
// app/Support/ClientRegisterExport.php — the client register as an Excel workbook for a regulator:
// one tab each for Corporate, Individual and Foreign clients, one row per client.

namespace App\Support;

use App\Models\BullionClient;
use App\Models\Tenant;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClientRegisterExport
{
    private const FOREIGN_TYPES = ['corporate_foreign', 'corporate_import', 'corporate_export'];

    /** Document types that count as the same document. */
    private const DOC_ALIASES = [
        'passport'      => ['passport', 'signatory_passport', 'shareholder_passport', 'ubo_passport'],
        'eid'           => ['eid', 'emirates_id'],
        'trade_license' => ['trade_license', 'trade_licence'],
    ];

    /** Fill and text colour for high / medium / low risk. */
    private const RAG = [
        'high'   => ['F8C9C9', '8B0000'],
        'medium' => ['FFE2A8', '7A4B00'],
        'low'    => ['CDEFD0', '14532D'],
    ];

    /** Columns left out of a company-services register; the portal still holds the data. */
    private const CSP_HIDDEN = [
        'Expected monthly volume', 'Expected monthly frequency', 'Countries involved', 'Last transaction', 'Website',
        'Services required', 'Jurisdiction of company', 'Ultimate purpose of company', 'Source of funds', 'Operating address', 'Business activity',
    ];

    private array $sector;

    public function __construct(private Tenant $tenant)
    {
        $this->sector = SectorConfig::get($tenant->business_type);
    }

    public function build(): Spreadsheet
    {
        $clients = BullionClient::where('tenant_id', $this->tenant->id)
            ->with(['signatories', 'shareholders', 'ubos', 'documents'])
            ->withCount('transactions')
            ->withMax('transactions', 'visit_date')
            ->get()
            ->sortBy(fn ($c) => mb_strtolower($c->displayName()))
            ->values();

        $isForeign = fn ($c) => in_array($c->client_type, self::FOREIGN_TYPES, true);
        $tabs = [
            'Corporate'  => [$clients->filter(fn ($c) => $c->client_type !== 'individual' && ! $isForeign($c)), false],
            'Individual' => [$clients->filter(fn ($c) => $c->client_type === 'individual'), true],
            'Foreign'    => [$clients->filter($isForeign), false],
        ];

        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $book->removeSheetByIndex(0);

        foreach ($tabs as $title => [$rows, $individual]) {
            $sheet = $book->createSheet();
            $sheet->setTitle($title);
            $this->fill($sheet, $title, $rows->values(), $individual);
        }

        $book->setActiveSheetIndex(0);
        return $book;
    }

    private function fill(Worksheet $sheet, string $title, $clients, bool $individual): void
    {
        $columns = $this->columns($individual);
        $last    = Coordinate::stringFromColumnIndex(count($columns));

        $this->text($sheet, 'A1', "{$this->tenant->name} — {$title} client register");
        $this->text($sheet, 'A2', $clients->count() . ' client(s) · as at ' . now('Asia/Dubai')->format('d M Y H:i') . ' · archived clients are not included · Confidential');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->getColor()->setRGB('5B6679');

        $c = 1;
        foreach ($columns as $heading => [$width, $value]) {
            $col = Coordinate::stringFromColumnIndex($c++);
            $this->text($sheet, "{$col}4", $heading);
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $row = 5;
        foreach ($clients as $i => $client) {
            $c = 1;
            $lines = 1;
            foreach ($columns as $heading => [$width, $value]) {
                $v = $value($client, $i);
                $cell = Coordinate::stringFromColumnIndex($c++) . $row;
                $this->put($sheet, $cell, $v);
                $this->colour($sheet, $cell, $heading, $client);
                if (is_string($v)) {
                    $lines = max($lines, array_sum(array_map(fn ($l) => max(1, (int) ceil(mb_strlen($l) / ($width * 0.9))), explode("\n", $v))));
                }
            }
            // Heights are set here so Excel does not have to measure every wrapped cell itself
            $sheet->getRowDimension($row)->setRowHeight(min(150, $lines * 13.5 + 3));
            $row++;
        }
        if ($clients->isEmpty()) $this->text($sheet, 'A5', 'No clients of this type.');

        $head = $sheet->getStyle("A4:{$last}4");
        $head->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $head->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('000000');
        $head->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(4)->setRowHeight(42);

        $end = max(5, $row - 1);
        $body = $sheet->getStyle("A5:{$last}{$end}");
        $body->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("A4:{$last}{$end}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D9DEE6');

        $sheet->freezePane('C5');
        if ($clients->isNotEmpty()) $sheet->setAutoFilter("A4:{$last}{$end}");
    }

    /** heading => [column width, fn(client, index): value] */
    private function columns(bool $individual): array
    {
        $yes  = fn ($v) => $v ? 'Yes' : 'No';
        $name = fn ($v) => $v === null || $v === '' ? null : ucfirst(str_replace('_', ' ', $v));
        $list = fn ($items) => $items->filter()->implode("\n");

        $start = [
            'No.'         => [6,  fn ($c, $i) => $i + 1],
            'Client name' => [34, fn ($c) => $c->displayName()],
            'Client type' => [18, fn ($c) => $this->sector['client_types'][$c->client_type] ?? $name($c->client_type)],
            'Client code' => [12, fn ($c) => $c->invoice_code],
            'Status'      => [11, fn ($c) => $name($c->status)],
            'Onboarded'   => [12, fn ($c) => $c->created_at],

            'Risk rating'       => [10, fn ($c) => $name($c->risk_rating) ?? 'Not rated'],
            'Risk score'        => [9,  fn ($c) => $c->risk_assessment_data['overall_score'] ?? null],
            'Risk assessed on'  => [12, fn ($c) => $c->risk_assessed_at],
            'CDD level'         => [11, fn ($c) => $name($c->cdd_type)],
            'Next review'       => [12, fn ($c) => $c->next_review_date],
            'Review overdue'    => [9,  fn ($c) => $c->next_review_date ? $yes($c->next_review_date->isPast()) : null],
            'PEP'               => [7,  fn ($c) => $yes($c->pep_status || $c->ubos->contains(fn ($u) => $u->pep_status))],
            'PEP details'       => [36, fn ($c) => $this->pepDetails($c)],

            'Screening result'    => [13, fn ($c) => match ($c->screening_status) { 'clear' => 'Clear', 'match' => 'Possible match', null, '' => 'Not screened', default => $name($c->screening_status) }],
            'Last screened'       => [12, fn ($c) => $c->screening_date],
            'Screening reference' => [18, fn ($c) => $c->screening_reference],
            'Ongoing monitoring'  => [13, fn ($c) => $c->monitoring_enabled ? $c->monitoringFrequencyLabel() : 'Off'],
        ];

        $contact = [
            'Email'   => [26, fn ($c) => $c->email],
            'Phone'   => [16, fn ($c) => $c->phone],
        ];

        if ($individual) {
            $specific = [
                'Name in Arabic'  => [22, fn ($c) => $c->name_arabic],
                'Nationality'     => [15, fn ($c) => $c->nationality],
                'Date of birth'   => [12, fn ($c) => $c->dob],
                'Passport number' => [15, fn ($c) => $c->passport_number],
                'Passport expiry' => [12, fn ($c) => $c->passport_expiry],
                'Emirates ID'     => [20, fn ($c) => $c->eid_number],
                'Emirates ID expiry' => [12, fn ($c) => $c->eid_expiry],
                'Occupation'      => [18, fn ($c) => $c->occupation],
                'Employer'        => [20, fn ($c) => $c->employer_name],
                'Address'         => [32, fn ($c) => $c->registered_address ?: $c->operating_address],
            ] + $contact;
        } else {
            $holder = fn ($s) => $s->name
                . ($s->ownership_percentage !== null ? ' — ' . (float) $s->ownership_percentage . '%' : '')
                . ($s->nationality ? " ({$s->nationality})" : '');

            // Beneficial owners: the UBO records plus shareholders marked as UBO, each person once
            $ubos = fn ($c) => $c->ubos->map(fn ($u) => ['name' => $u->full_name, 'ownership_percentage' => $u->ownership_percentage, 'nationality' => $u->nationality])
                ->concat($c->shareholders->filter(fn ($s) => $s->is_ubo)->map(fn ($s) => ['name' => $s->name, 'ownership_percentage' => $s->ownership_percentage, 'nationality' => $s->nationality]))
                ->unique(fn ($u) => mb_strtolower(trim($u['name'] ?? '')))->map(fn ($u) => (object) $u)->values();

            $specific = [
                'Trade licence no.' => [16, fn ($c) => $c->trade_license_no],
                'Licence issued'    => [12, fn ($c) => $c->trade_license_issue],
                'Licence expiry'    => [12, fn ($c) => $c->trade_license_expiry],
                'Licence status'    => [13, fn ($c) => ! $c->trade_license_expiry ? 'No date' : ($c->isLicenseExpired() ? 'Expired' : ($c->isLicenseExpiringSoon() ? 'Expiring soon' : 'Valid'))],
                'TRN'               => [18, fn ($c) => $c->trn_number],
                'Legal form'        => [14, fn ($c) => $c->legal_form],
                'Country of incorporation' => [18, fn ($c) => $c->country_of_incorporation],
                'Business activity' => [28, fn ($c) => $c->business_activity],
                'Nature of business' => [28, fn ($c) => $c->nature_of_business],
                'Registered address' => [32, fn ($c) => $c->registered_address],
                'Operating address'  => [32, fn ($c) => $c->operating_address],
                'No. of signatories'  => [11, fn ($c) => $c->signatories->count()],
                'Signatories'         => [36, fn ($c) => $list($c->signatories->map(fn ($s) => $s->full_name . ($s->position ? " — {$s->position}" : '') . ($s->nationality ? " ({$s->nationality})" : '')))],
                'No. of shareholders' => [12, fn ($c) => $c->shareholders->count()],
                'Shareholders'        => [40, fn ($c) => $list($c->shareholders->map($holder))],
                'No. of UBOs'         => [9,  fn ($c) => $ubos($c)->count()],
                'Ultimate beneficial owners' => [40, fn ($c) => $list($ubos($c)->map($holder))],
            ] + $contact + [
                'Website' => [22, fn ($c) => $c->website],
            ];
        }

        foreach ($this->sector['extra_fields'] ?? [] as $key => $field) {
            $specific[$field['label']] = [22, fn ($c) => ($v = $c->extra_data[$key] ?? null) !== null && $v !== ''
                ? ($field['options'][$v] ?? (is_array($v) ? implode(', ', $v) : $v)) : null];
        }

        $sources = fn (string $group) => function ($c) use ($group, $name) {
            $labels = $this->sector[$group] ?? [];
            $values = collect((array) $c->{$group})->map(fn ($v) => $labels[$v] ?? $name($v));
            return $values->push($c->{$group . '_other'})->filter()->implode(', ');
        };

        $docTypes  = $this->sector[$individual ? 'individual_doc_types' : 'corporate_doc_types'] ?? [];
        $docLabels = collect($docTypes)->pluck('label', 'type');
        $expired   = fn ($d) => $d->expiry_date && $d->expiry_date->copy()->endOfDay()->isPast();
        $docName   = fn ($d) => $d->document_label ?: ($docLabels[$d->document_type] ?? $name($d->document_type));

        $end = [
            'Source of funds'         => [24, $sources('source_of_funds')],
            'Source of wealth'        => [24, $sources('source_of_wealth')],
            'Purpose of relationship' => [26, fn ($c) => $c->purpose_of_relationship],
            'Expected monthly volume' => [16, fn ($c) => $c->expected_monthly_volume],
            'Expected monthly frequency' => [14, fn ($c) => $c->expected_monthly_frequency],
            'Countries involved'      => [22, fn ($c) => implode(', ', array_filter((array) $c->countries_involved, 'is_string'))],

            'Documents held' => [10, fn ($c) => $c->documents->count()],
            'Documents on file' => [34, fn ($c) => $list($c->documents->map($docName)->unique())],
            'Missing mandatory documents' => [30, fn ($c) => $list(collect($docTypes)->filter(fn ($t) => ($t['mandatory'] ?? false)
                && $c->documents->whereIn('document_type', self::DOC_ALIASES[$t['type']] ?? [$t['type']])->isEmpty())->pluck('label'))],
            'Expired documents' => [30, fn ($c) => $list($c->documents->filter($expired)->map(fn ($d) => $docName($d) . ' (' . $d->expiry_date->format('d M Y') . ')'))],

            'Client declaration signed' => [12, fn ($c) => $yes($c->decl_master_signed)],
            'KYC source'        => [14, fn ($c) => $c->kyc_source === 'third_party' ? trim('Third party ' . $c->kyc_source_platform) : 'Own KYC'],
            'Transactions'      => [12, fn ($c) => $c->transactions_count],
            'Last transaction'  => [12, fn ($c) => $c->transactions_max_visit_date ? \Carbon\Carbon::parse($c->transactions_max_visit_date) : null],
            'Risk notes'        => [44, fn ($c) => $c->risk_notes],
        ];

        $columns = $start + $specific + $end;

        return ClientWorkflow::enabled($this->tenant)
            ? array_diff_key($columns, array_flip(self::CSP_HIDDEN))
            : $columns;
    }

    private function colour(Worksheet $sheet, string $cell, string $heading, BullionClient $client): void
    {
        $level = match ($heading) {
            'Risk rating', 'Risk score' => $client->risk_rating,
            'CDD level' => ['enhanced' => 'high', 'standard' => 'medium', 'simplified' => 'low'][$client->cdd_type] ?? null,
            default => null,
        };
        if (! isset(self::RAG[$level])) return;

        [$fill, $font] = self::RAG[$level];
        $style = $sheet->getStyle($cell);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fill);
        $style->getFont()->setBold(true)->getColor()->setRGB($font);
    }

    /** What is on record about political exposure, or a plain statement that nothing is. */
    private function pepDetails(BullionClient $client): string
    {
        $lines = [];
        if (filled($client->pep_details)) $lines[] = $client->pep_details;
        elseif ($client->pep_status) $lines[] = 'Recorded as a PEP; no details entered';

        $owners = $client->ubos->filter(fn ($u) => $u->pep_status)->pluck('full_name');
        if ($owners->isNotEmpty()) $lines[] = 'PEP beneficial owner: ' . $owners->implode(', ');

        $screened = collect($client->screening_result['all_results'] ?? [])
            ->filter(fn ($r) => ($r['summary']['pep_detected'] ?? false) || ($r['summary']['flag_reason'] ?? null) === 'pep_family')
            ->pluck('name')->unique();
        if ($screened->isNotEmpty()) {
            $lines[] = 'Screening indicated a possible PEP link for: ' . $screened->implode(', ')
                . ($lines ? '' : ' (not recorded as a PEP)');
        }

        if ($lines) return implode("\n", $lines);

        return $client->screening_date ? 'No PEP connection identified' : 'No PEP connection recorded (not yet screened)';
    }

    private function put(Worksheet $sheet, string $cell, mixed $value): void
    {
        if ($value === null || $value === '') return;

        if ($value instanceof \DateTimeInterface) {
            $sheet->setCellValue($cell, ExcelDate::PHPToExcel($value->format('Y-m-d')));
            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('dd mmm yyyy');
        } elseif (is_int($value) || is_float($value)) {
            $sheet->setCellValue($cell, $value);
        } else {
            $this->text($sheet, $cell, (string) $value);
        }
    }

    /** Always stored as text, so nothing typed into a client record can run as a formula. */
    private function text(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }
}
