<?php
// app/Models/BullionClient.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class BullionClient extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'archive_reason', 'archived_by',
        'tenant_id', 'client_type', 'company_name', 'invoice_code', 'trade_license_no',
        'trade_license_issue', 'trade_license_expiry', 'trn_number', 'ejari_number', 'ejari_expiry',
        'legal_form', 'country_of_incorporation', 'business_activity', 'nature_of_business',
        'registered_address', 'operating_address', 'phone', 'email', 'website',
        'full_name', 'name_arabic', 'nationality', 'dob', 'passport_number', 'passport_expiry',
        'eid_number', 'eid_expiry', 'occupation', 'employer_name', 'pep_status', 'pep_details',
        'source_of_funds', 'source_of_funds_other', 'source_of_wealth', 'source_of_wealth_other',
        'purpose_of_relationship', 'expected_monthly_volume', 'expected_monthly_frequency',
        'countries_involved', 'cdd_type', 'risk_rating', 'next_review_date', 'risk_notes',
        'status', 'kyc_source', 'kyc_source_platform', 'kyc_source_reference',
        'screening_status', 'screening_date', 'screening_reference', 'screening_result',
        'monitoring_enabled', 'monitoring_frequency', 'monitoring_last_screened_at', 'monitoring_next_due_at',
        'extra_data', 'questionnaire',
        'decl_pep', 'decl_supply_chain', 'decl_cahra', 'decl_source_of_funds',
        'decl_sanctions', 'decl_ubo', 'decl_master_signed', 'master_declaration_path',
        'created_by', 'risk_assessment_data', 'risk_assessed_at', 'risk_assessed_by',
    ];

    protected $casts = [
        'trade_license_issue'   => 'date',
        'trade_license_expiry'  => 'date',
        'ejari_expiry'          => 'date',
        'dob'                   => 'date',
        'passport_expiry'       => 'date',
        'eid_expiry'            => 'date',
        'next_review_date'      => 'date',
        'screening_date'        => 'datetime',
        'source_of_funds'       => 'array',
        'source_of_wealth'      => 'array',
        'countries_involved'    => 'array',
        'screening_result'      => 'array',
        'extra_data'            => 'array',
        'pep_status'            => 'boolean',
        'decl_pep'              => 'boolean',
        'decl_supply_chain'     => 'boolean',
        'decl_cahra'            => 'boolean',
        'decl_source_of_funds'  => 'boolean',
        'decl_sanctions'        => 'boolean',
        'decl_ubo'              => 'boolean',
        'decl_master_signed'    => 'boolean',
        'questionnaire'              => 'array',
        'risk_assessment_data'       => 'array',
        'risk_assessed_at'           => 'datetime',
        'monitoring_enabled'         => 'boolean',
        'monitoring_last_screened_at'=> 'datetime',
        'monitoring_next_due_at'     => 'datetime',
    ];

    protected static function booted(): void
    {
        // the automatic risk assessment follows what is on the record
        static::created(fn (self $client) => rescue(fn () => \App\Support\RiskAssessor::refresh($client)));
        static::updated(function (self $client) {
            if ($client->wasChanged([
                'screening_status', 'screening_date', 'screening_result', 'pep_status', 'nationality', 'country_of_incorporation',
                'purpose_of_relationship', 'expected_monthly_volume', 'expected_monthly_frequency',
                'countries_involved', 'extra_data', 'questionnaire', 'decl_pep', 'decl_cahra', 'decl_master_signed',
            ])) {
                \App\Support\RiskAssessor::refresh($client);
            }
        });
    }

    /**
     * Fills the screening status from the screening history when the record was never updated,
     * e.g. a client screened on the new-client form before being saved. Never replaces a status.
     */
    public function syncScreeningFromLogs(): bool
    {
        if (!in_array($this->screening_status, [null, '', 'not_screened'], true)) return false;

        $logs   = ScreeningLog::where('bullion_client_id', $this->id)->whereIn('status', ['clear', 'match']);
        $latest = (clone $logs)->latest('created_at')->latest('id')->first();
        if (!$latest) return false;

        // all subjects screened together share the reference
        $run = $latest->reference ? $logs->where('reference', $latest->reference)->orderBy('id')->get() : collect([$latest]);
        $all = $run->map(fn ($l) => [
            'name'    => data_get($l->result, 'subject_name', $l->query),
            'role'    => data_get($l->result, 'subject_role', $l->entity_type === 'entity' ? 'Company' : 'Individual'),
            'summary' => array_merge($l->result ?? [], ['status' => $l->status, 'total_hits' => $l->total_hits]),
        ])->values()->all();
        $status = $run->contains('status', 'match') ? 'match' : 'clear';

        return $this->update([
            'screening_status'    => $status,
            'screening_date'      => $latest->created_at,
            'screening_reference' => $latest->reference,
            'screening_result'    => array_merge($all[0]['summary'], [
                'status'         => $status,
                'total_hits'     => (int) $run->sum('total_hits'),
                'shareholders'   => array_slice($all, 1),
                'all_results'    => $all,
                'screened_count' => count($all),
            ]),
        ]);
    }

    public function monitoringNextDue(\Carbon\Carbon $from = null): \Carbon\Carbon
    {
        $from = $from ?? now();
        return match($this->monitoring_frequency) {
            'daily'       => $from->copy()->addDay(),
            'weekly'      => $from->copy()->addWeek(),
            'monthly'     => $from->copy()->addMonth(),
            'quarterly'   => $from->copy()->addMonths(3),
            'half_yearly' => $from->copy()->addMonths(6),
            'annually'    => $from->copy()->addYear(),
            default       => $from->copy()->addMonth(),
        };
    }

    public function monitoringFrequencyLabel(): string
    {
        return match($this->monitoring_frequency) {
            'daily'       => 'Daily',
            'weekly'      => 'Weekly',
            'monthly'     => 'Monthly',
            'quarterly'   => 'Quarterly',
            'half_yearly' => 'Every 6 months',
            'annually'    => 'Annually',
            default       => ucfirst($this->monitoring_frequency ?? ''),
        };
    }

    public function tenant(): BelongsTo    { return $this->belongsTo(Tenant::class); }
    public function signatories(): HasMany { return $this->hasMany(ClientSignatory::class); }
    public function shareholders(): HasMany{ return $this->hasMany(ClientShareholder::class); }
    public function ubos(): HasMany        { return $this->hasMany(ClientUbo::class); }
    public function documents(): HasMany   { return $this->hasMany(ClientDocument::class); }
    public function creator(): BelongsTo   { return $this->belongsTo(User::class, 'created_by'); }

    // ── Display helpers ────────────────────────────────────────────────────

    public function displayName(): string
    {
        return $this->client_type === 'individual'
            ? ($this->full_name ?? 'Unnamed Individual')
            : ($this->company_name ?? 'Unnamed Company');
    }

    public function riskBadgeColor(): string
    {
        return match($this->risk_rating) {
            'high'   => 'bg-red-100 text-red-700',
            'medium' => 'bg-amber-100 text-amber-700',
            'low'    => 'bg-green-100 text-green-700',
            default  => 'bg-gray-100 text-gray-500',
        };
    }

    public function statusBadgeColor(): string
    {
        return match($this->status) {
            'active'    => 'bg-green-100 text-green-700',
            'pending'   => 'bg-amber-100 text-amber-700',
            'suspended' => 'bg-red-100 text-red-700',
            'inactive'  => 'bg-gray-100 text-gray-500',
            default     => 'bg-gray-100 text-gray-500',
        };
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(\App\Models\ClientTransaction::class)->orderByDesc('visit_date');
    }

    public function isLicenseExpiringSoon(): bool
    {
        if (!$this->trade_license_expiry) return false;
        return $this->trade_license_expiry->isFuture()
            && now()->diffInDays($this->trade_license_expiry) <= 90;
    }

    public function isLicenseExpired(): bool
    {
        if (!$this->trade_license_expiry) return false;
        return $this->trade_license_expiry->isPast();
    }

    public function isEjariExpiringSoon(): bool
    {
        if (!$this->ejari_expiry) return false;
        return $this->ejari_expiry->isFuture()
            && now()->diffInDays($this->ejari_expiry) <= 90;
    }

    public function isEjariExpired(): bool
    {
        if (!$this->ejari_expiry) return false;
        return $this->ejari_expiry->isPast();
    }

    public function isPassportExpiringSoon(): bool
    {
        if (!$this->passport_expiry) return false;
        return $this->passport_expiry->isFuture()
            && now()->diffInDays($this->passport_expiry) <= 90;
    }

    public function isPassportExpired(): bool
    {
        if (!$this->passport_expiry) return false;
        return $this->passport_expiry->isPast();
    }

    public function isReviewDue(): bool
    {
        if (!$this->next_review_date) return false;
        return $this->next_review_date->isPast()
            || now()->diffInDays($this->next_review_date) <= 90;
    }

    public function isThirdPartyKyc(): bool
    {
        return $this->kyc_source === 'third_party';
    }

    

    public function allDeclarationsSigned(): bool
    {
        return $this->decl_pep && $this->decl_supply_chain && $this->decl_cahra
            && $this->decl_source_of_funds && $this->decl_sanctions && $this->decl_ubo;
    }
}