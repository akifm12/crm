<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TfsSubmission extends Model
{
    protected $fillable = [
        'tenant_id', 'tfs_notice_id', 'created_by', 'title', 'alert_url',
        'alerted_names', 'screening_results', 'tfs_urls',
        'recommended_response', 'selected_response',
        'status', 'submitted_at',
        'survey_url', 'survey_evidence_path', 'search_evidence_path',
    ];

    protected $casts = [
        'alerted_names'     => 'array',
        'screening_results' => 'array',
        'tfs_urls'          => 'array',
        'submitted_at'      => 'datetime',
    ];

    public function tenant(): BelongsTo  { return $this->belongsTo(Tenant::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function notice(): BelongsTo { return $this->belongsTo(TfsNotice::class, 'tfs_notice_id'); }

    public function scan(): ?TfsScan
    {
        return $this->tfs_notice_id
            ? TfsScan::where('tfs_notice_id', $this->tfs_notice_id)->where('tenant_id', $this->tenant_id)->first()
            : null;
    }

    /** The customer check is evidenced by the portal's own scan, or by an uploaded screenshot. */
    public function searchDone(): bool
    {
        return $this->search_evidence_path || $this->scan()?->isSettled();
    }

    /** Complete once both the filed survey and the customer check are evidenced. */
    public function refreshStatus(): void
    {
        $done = $this->searchDone();
        $this->status = $this->survey_evidence_path && $done ? 'submitted'
            : ($this->survey_evidence_path || $this->search_evidence_path ? 'partial' : 'draft');
        if ($this->status === 'submitted' && !$this->submitted_at) $this->submitted_at = now();
        $this->save();
    }

    public function pendingUrls(): array
    {
        return collect($this->tfs_urls ?? [])
            ->where('status', 'pending')
            ->values()->toArray();
    }

    public function submittedCount(): int
    {
        return collect($this->tfs_urls ?? [])->where('status', 'submitted')->count();
    }

    public function totalUrls(): int
    {
        return count($this->tfs_urls ?? []);
    }

    public function statusBadge(): string
    {
        return match($this->status) {
            'submitted' => 'bg-green-100 text-green-700',
            'partial'   => 'bg-amber-100 text-amber-700',
            'screened'  => 'bg-blue-100 text-blue-700',
            default     => 'bg-gray-100 text-gray-500',
        };
    }

    public function responseBadge(): string
    {
        return match($this->selected_response ?? $this->recommended_response) {
            'no_match'        => 'bg-green-100 text-green-700',
            'confirmed_match' => 'bg-red-100 text-red-700',
            'partial_match'   => 'bg-amber-100 text-amber-700',
            default           => 'bg-gray-100 text-gray-500',
        };
    }

    public function responseLabel(): string
    {
        return match($this->selected_response ?? $this->recommended_response) {
            'no_match'        => 'No match identified',
            'confirmed_match' => 'Confirmed match',
            'partial_match'   => 'Partial match',
            default           => '—',
        };
    }
}
