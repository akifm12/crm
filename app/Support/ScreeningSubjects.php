<?php

namespace App\Support;

use App\Models\BullionClient;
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
                'summary' => SentinelService::summarise($res['data']),
            ];
        }
        return ['success' => true, 'results' => $results];
    }

    private static function key(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }
}
