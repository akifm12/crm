<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The result of checking one tenant's customers against one notice. */
class TfsScan extends Model
{
    protected $guarded = [];

    protected $casts = ['matches' => 'array', 'scanned_at' => 'datetime'];

    public const LABELS = [
        'no_match'     => ['No match', 'bg-green-100 text-green-700'],
        'possible'     => ['Possible match: review', 'bg-amber-100 text-amber-800'],
        'confirmed'    => ['Confirmed match', 'bg-red-100 text-red-700'],
        'not_screened' => ['Not screened', 'bg-gray-200 text-gray-700'],
        'incomplete'   => ['Incomplete', 'bg-gray-200 text-gray-700'],
    ];

    public function notice() { return $this->belongsTo(TfsNotice::class, 'tfs_notice_id'); }
    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function label(): string { return self::LABELS[$this->result][0] ?? $this->result; }
    public function badge(): string { return self::LABELS[$this->result][1] ?? 'bg-gray-100 text-gray-600'; }

    /** What the automatic comparison found, in words. */
    public static function basis(array $m): string
    {
        $dob = $m['dob_check'] ?? 'unknown';
        $nat = $m['nat_check'] ?? 'unknown';
        if ($dob === 'same' && $nat === 'same') return 'Name, date of birth and nationality all match';

        $missing = array_keys(array_filter(['date of birth' => $dob, 'nationality' => $nat], fn ($c) => $c === 'unknown'));

        return 'Name matches' . ($missing ? '; ' . implode(' and ', $missing) . ' cannot be compared (not recorded)' : '');
    }

    public function pending(): int
    {
        return collect($this->matches ?? [])->whereNull('decision')->count();
    }

    /** True once the customer check has an answer: nothing left to review and nothing left unchecked. */
    public function isSettled(): bool
    {
        return in_array($this->result, ['no_match', 'confirmed'], true) && $this->pending() === 0;
    }
}
