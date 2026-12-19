<?php

namespace App\Support;

use App\Models\BullionClient;
use App\Models\ScreeningLog;
use App\Services\SentinelService;

/**
 * Everyone who has to be screened for a client: the client itself and, for companies,
 * every shareholder, signatory and UBO. All screening paths use this list, so that a
 * re-screen never drops a person who was screened before.
 */
class ScreeningSubjects
{
    /** @return array<int, array{name:string, role:string, kind:string, record:mixed}> */
    public static function for(BullionClient $client): array
    {
        $isCorporate = $client->client_type !== 'individual';
        $subjects = [[
            'name'   => (string) ($isCorporate ? $client->company_name : $client->full_name),
            'role'   => $isCorporate ? 'Company' : 'Individual',
            'kind'   => $isCorporate ? 'entity' : 'individual',
            'record' => $client,
        ]];
        if (!$isCorporate) return $subjects;

        $seen = [self::key($subjects[0]['name']) => true];
        $add = function ($name, string $role, string $kind, $record) use (&$subjects, &$seen) {
            $key = self::key($name);
            if ($key === '' || isset($seen[$key])) return;   // one screening per person
            $seen[$key] = true;
            $subjects[] = ['name' => (string) $name, 'role' => $role, 'kind' => $kind, 'record' => $record];
        };

        foreach ($client->shareholders as $sh) {
            $add($sh->name, $sh->is_ubo ? 'Shareholder / UBO' : 'Shareholder',
                 $sh->shareholder_type === 'corporate' ? 'entity' : 'individual', $sh);
        }
        foreach ($client->signatories as $s) $add($s->full_name, 'Signatory', 'individual', $s);
        foreach ($client->ubos as $u)        $add($u->full_name, 'UBO', 'individual', $u);

        return $subjects;
    }

    public static function find(BullionClient $client, ?string $name): ?array
    {
        foreach (self::for($client) as $subject) {
            if (self::key($subject['name']) === self::key($name)) return $subject;
        }
        return null;
    }

    public static function screen(SentinelService $sentinel, array $subject): array
    {
        $r = $subject['record'];

        if ($r instanceof BullionClient) {
            return $subject['kind'] === 'entity'
                ? $sentinel->screenEntity([
                    'query'   => $subject['name'],
                    'country' => (string) ($r->country_of_incorporation ?? 'UAE'),
                ])
                : $sentinel->screenIndividual([
                    'query'       => $subject['name'],
                    'country'     => (string) ($r->nationality ?? 'UAE'),
                    'nationality' => (string) ($r->nationality ?? ''),
                    'dob'         => $r->dob?->format('Y-m-d') ?? '',
                ]);
        }

        if ($subject['kind'] === 'entity') {
            return $sentinel->screenEntity(['query' => $subject['name'], 'country' => (string) ($r->nationality ?: 'UAE')]);
        }

        return $sentinel->screenIndividual([
            'query'       => $subject['name'],
            'country'     => (string) ($r->nationality ?? 'UAE'),
            'nationality' => (string) ($r->nationality ?? ''),
            'dob'         => $r->dob?->format('Y-m-d') ?? '',
        ]);
    }

    /**
     * Screen every subject. If any one fails, the whole run fails, so that a client is
     * never saved as clear with somebody left unscreened.
     *
     * @return array{success:bool, error?:string, results?:array}
     */
    public static function screenAll(SentinelService $sentinel, BullionClient $client): array
    {
        $results = [];
        foreach (self::for($client) as $subject) {
            $res = self::screen($sentinel, $subject);
            if (!$res['success']) {
                return ['success' => false, 'error' => $subject['name'] . ': ' . ($res['error'] ?? 'unknown error')];
            }
            $results[] = [
                'name'    => $subject['name'],
                'role'    => $subject['role'],
                'kind'    => $subject['kind'],
                'summary' => self::keepClearance($client, $subject['name'], SentinelService::summarise($res['data'])),
            ];
        }
        return ['success' => true, 'results' => $results];
    }

    /**
     * A match that a reviewer already cleared stays cleared when a later scan finds nothing new.
     * The later scan is still recorded as its own case with its own date. 'sentinel_status' is
     * left as it is, so a later decision on that case in Sentinel still syncs and takes over.
     */
    public static function keepClearance(BullionClient $client, string $name, array $summary): array
    {
        if (($summary['status'] ?? null) !== 'match') return $summary;

        // The latest flagged screening of this person decides. Carried-over ones that nobody
        // has since reviewed are skipped, to reach the reviewer's own decision.
        $last = ScreeningLog::where('bullion_client_id', $client->id)->latest('id')->get()->first(function ($log) use ($name) {
            $r = $log->result ?? [];
            return self::key($r['subject_name'] ?? $log->query) === self::key($name)
                && !empty($r['flag_reason'])
                && !(isset($r['carried_from']) && ($r['sentinel_status'] ?? null) === 'MARKED_FOR_EDD');
        });

        if (!$last || ($last->result['sentinel_status'] ?? null) !== 'MARKED_AS_CLEAR') return $summary;
        if (!self::nothingNew($summary, $last->result)) return $summary;

        return array_merge($summary, [
            'status'       => 'clear',
            'carried_from' => ['case_id' => $last->result['case_id'] ?? null, 'screened_on' => $last->created_at?->toDateString()],
        ]);
    }

    /** True when every flagged list entry and news item was already there when it was cleared. */
    public static function nothingNew(array $now, array $then): bool
    {
        if (($now['pep_detected'] ?? false) && !($then['pep_detected'] ?? false)) return false;
        if (array_diff(self::hitKeys($now), self::hitKeys($then))) return false;

        if (($now['media_hits'] ?? 0) > 0) {
            // Without a record of what the reviewer saw, news has to be treated as new
            if (empty($now['media_keys']) || empty($then['media_keys'])) return false;
            if (array_diff($now['media_keys'], $then['media_keys'])) return false;
        }
        return true;
    }

    /** List and name of each match above the flag threshold (row ids change with list imports). */
    private static function hitKeys(array $summary): array
    {
        $threshold = $summary['flag_threshold'] ?? 95;
        $keys = [];
        foreach ($summary['raw']['results'] ?? $summary['hits'] ?? [] as $hit) {
            $family = !empty($hit['familyCheck']);   // a new question, even for an entry cleared before
            if (!$family && ($hit['matchScore'] ?? 0) <= $threshold) continue;
            $list = $hit['list'] ?? '';
            $keys[] = self::key(is_array($list) ? ($list['name'] ?? '') : $list) . '|' . self::key($hit['name'] ?? '') . ($family ? '|family' : '');
        }
        return $keys;
    }

    private static function key(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }
}
