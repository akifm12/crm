<?php

namespace App\Services;

use App\Models\BullionClient;
use App\Models\Tenant;
use App\Models\TfsNotice;
use App\Models\TfsScan;
use App\Models\TfsSubmission;
use App\Support\ScreeningSubjects;
use App\Support\TfsIdentity;
use App\Support\TfsMatcher;

/** Reads the list notices and checks each tenant's customers (archived ones too) against them. */
class TfsScanner
{
    /** @var array<int, array> subjects per tenant, built once per run */
    private array $subjects = [];

    /** Bring the notices exported by the server up to date. Returns how many are new or changed. */
    public function import(): int
    {
        $file = config('tfs.notices_file');
        $data = is_readable($file) ? json_decode(file_get_contents($file), true) : null;
        if (!is_array($data)) return 0;

        $changed = 0;
        foreach ($data as $n) {
            $notice = TfsNotice::firstOrNew(['source_id' => $n['id']]);
            $notice->fill([
                'title'        => mb_substr(trim(preg_replace('/\s+/', ' ', (string) $n['title'])), 0, 500),
                'press_ref'    => $n['press_ref'],
                'link'         => $n['link'],
                'list_name'    => $n['list_name'],
                'notice_date'  => $n['notice_date'] ?: substr((string) $n['received_at'], 0, 10),
                'received_at'  => \Carbon\Carbon::parse($n['received_at'])->setTimezone(config('app.timezone')),
                'list_status'  => $n['status'],
                'entries'      => $n['entries'],
                'entries_hash' => sha1(json_encode($n['entries'])),
            ]);
            if (!$notice->exists || $notice->isDirty(['entries_hash', 'list_status'])) $changed++;
            $notice->save();
        }
        return $changed;
    }

    /** The tenant's result for a notice, checking it first if it is missing or out of date. */
    public function scanIfStale(TfsNotice $notice, Tenant $tenant): TfsScan
    {
        $scan = TfsScan::where('tfs_notice_id', $notice->id)->where('tenant_id', $tenant->id)->first();

        return $scan && $scan->entries_hash === $notice->entries_hash ? $scan : $this->scan($notice, $tenant);
    }

    public function scan(TfsNotice $notice, Tenant $tenant): TfsScan
    {
        $scan = TfsScan::firstOrNew(['tfs_notice_id' => $notice->id, 'tenant_id' => $tenant->id]);

        // A filed survey is a record of what was checked at the time: leave it as it was
        if ($scan->exists && $this->filed($notice, $tenant)) return $scan;

        [$subjects, $clients, $archived] = $this->subjects($tenant);

        $listed = [];
        $blank  = 0;
        foreach ($notice->entries as $e) {
            if (empty($e['names'])) { $blank++; continue; }
            $names = [];
            foreach ($e['names'] as $name) {
                $key = TfsMatcher::key($name);
                if ($key !== '') $names[$key] ??= $name;
            }
            $listed[] = [$e, $names, sha1(json_encode($e['names']))];
        }

        $earlier = collect($scan->matches ?? [])->keyBy('key');
        $matches = [];
        foreach ($subjects as $s) {
            foreach ($listed as [$e, $names, $hash]) {
                $alias = $names[$s['match']] ?? null;
                if ($alias === null) continue;

                $key  = sha1($s['client_id'] . '|' . mb_strtolower($s['name']) . '|' . $e['ref']);
                $old  = $earlier->get($key);
                $keep = $old && ($old['names_hash'] ?? null) === $hash;   // the listing changed → decide again
                // Same full name: now the date of birth and nationality must not contradict it
                $dobCheck = TfsIdentity::dob($s['born'], $e['dob'] ?? []);
                $natCheck = TfsIdentity::nationality($s['nationality'], $e['nationality'] ?? []);
                $differs  = array_keys(array_filter(['Date of birth' => $dobCheck, 'Nationality' => $natCheck], fn ($c) => $c === 'differs'));
                // A decision a person made stands; otherwise a contradiction rules the listing out
                $byPerson = $keep && !empty($old['decision']) && $old['decision'] !== 'ruled_out';
                $auto     = !$byPerson && $differs;

                $matches[] = [
                    'dob_check' => $dobCheck, 'nat_check' => $natCheck,
                    'key' => $key, 'names_hash' => $hash,
                    'client_id' => $s['client_id'], 'client' => $s['client'], 'archived' => $s['archived'],
                    'name' => $s['name'], 'role' => $s['role'], 'nationality' => $s['nationality'], 'dob' => $s['dob'],
                    'ref' => $e['ref'], 'listed' => $e['name'], 'alias' => $alias, 'action' => $e['action'],
                    'details' => $e['details'] ?? '',
                    'listed_dob' => $e['dob'] ?? [], 'listed_nationality' => $e['nationality'] ?? [], 'comments' => $e['comments'] ?? '',
                    'aliases' => collect($e['names'])->unique(fn ($n) => mb_strtolower($n))
                        ->reject(fn ($n) => mb_strtolower($n) === mb_strtolower($e['name']))->values()->all(),
                    'decision' => $byPerson ? $old['decision'] : ($auto ? 'ruled_out' : null),
                    'comment'  => $byPerson ? $old['comment'] : ($auto ? implode(' and ', $differs) . ' differ' . (count($differs) > 1 ? '' : 's') : null),
                    'by'       => $byPerson ? $old['by'] : ($auto ? 'automatic check' : null),
                    'at'       => $byPerson ? $old['at'] : ($auto ? now()->toDateTimeString() : null),
                ];
            }
        }
        // Those still needing a person first
        usort($matches, fn ($a, $b) => ($a['decision'] === 'ruled_out') <=> ($b['decision'] === 'ruled_out'));

        $scan->fill([
            'matches'          => $matches,
            'clients_checked'  => $clients,
            'archived_checked' => $archived,
            'records_checked'  => count($subjects),
            'entries_hash'     => $notice->entries_hash,
            'scanned_at'       => now(),
        ]);
        $scan->result = $this->resultFor($matches, count($subjects), $blank || !$listed);
        $scan->save();
        $this->refreshSubmission($scan);

        return $scan;
    }

    public function decide(TfsScan $scan, string $key, string $decision, string $comment, string $by): void
    {
        $matches = $scan->matches ?? [];
        foreach ($matches as &$m) {
            if ($m['key'] !== $key) continue;
            [$m['decision'], $m['comment'], $m['by'], $m['at']] = [$decision, $comment, $by, now()->toDateTimeString()];
        }
        unset($m);
        $scan->matches = $matches;
        $scan->result  = $this->resultFor($matches, $scan->records_checked, $scan->result === 'incomplete');
        $scan->save();
        $this->refreshSubmission($scan);
    }

    private function resultFor(array $matches, int $records, bool $incomplete): string
    {
        $matches = collect($matches);

        return match (true) {
            $matches->contains('decision', 'confirmed') => 'confirmed',
            $matches->contains(fn ($m) => empty($m['decision'])) => 'possible',
            $records === 0 => 'not_screened',   // nothing to check is not the same as no match
            $incomplete    => 'incomplete',
            default        => 'no_match',
        };
    }

    private function filed(TfsNotice $notice, Tenant $tenant): bool
    {
        return TfsSubmission::where('tfs_notice_id', $notice->id)->where('tenant_id', $tenant->id)
            ->where('status', 'submitted')->exists();
    }

    private function refreshSubmission(TfsScan $scan): void
    {
        TfsSubmission::where('tfs_notice_id', $scan->tfs_notice_id)->where('tenant_id', $scan->tenant_id)
            ->get()->each->refreshStatus();
    }

    private function subjects(Tenant $tenant): array
    {
        if (isset($this->subjects[$tenant->id])) return $this->subjects[$tenant->id];

        $clients = BullionClient::withTrashed()->where('tenant_id', $tenant->id)
            ->with(['shareholders', 'signatories', 'ubos'])->get();

        $out = [];
        foreach ($clients as $c) {
            $top = null;
            foreach (ScreeningSubjects::for($c) as $s) {
                $top ??= $s['name'];
                $r = $s['record'];
                // the Arabic name, when held, is checked against the list's Arabic-script names too
                foreach (array_filter([$s['name'], $r === $c ? $c->name_arabic : null]) as $name) {
                    $out[] = [
                        'client_id' => $c->id, 'client' => $top, 'archived' => (bool) $c->deleted_at,
                        'name' => $name, 'role' => $s['role'], 'match' => TfsMatcher::key($name),
                        'nationality' => $r === $c && $s['kind'] === 'entity' ? $c->country_of_incorporation : ($r->nationality ?? null),
                        'dob' => ($r->dob ?? null) ? \Carbon\Carbon::parse($r->dob)->format('d M Y') : null,
                        'born' => ($r->dob ?? null) ? \Carbon\Carbon::parse($r->dob)->format('Y-m-d') : null,
                    ];
                }
            }
        }

        return $this->subjects[$tenant->id] = [$out, $clients->count(), $clients->filter->deleted_at->count()];
    }
}
