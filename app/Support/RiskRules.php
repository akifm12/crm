<?php
// app/Support/RiskRules.php — serious factors set a minimum rating, so averaging cannot hide them.
// Used by both the live score on the assessment page and the saved result.

namespace App\Support;

class RiskRules
{
    /** Lowest score that counts as each rating. */
    public const MEDIUM_SCORE = 1.7;
    public const HIGH_SCORE   = 2.4;

    /** Level of due diligence each rating calls for. */
    public static function cddType(string $rating): string
    {
        return match ($rating) {
            'high'  => 'enhanced',
            'low'   => 'simplified',
            default => 'standard',
        };
    }

    public const FLAGGED = 'screening flag awaiting review';

    /** Rated High, any one of these makes the client High risk. */
    public const FORCES_HIGH = [
        'customer_pep'         => 'current PEP',
        'customer_nationality' => 'high-risk nationality or country',
        'geographic_country'   => 'high-risk jurisdiction',
        'supply_chain_tfs'     => 'sanctions exposure',
    ];

    /** Rated High, one of these makes the client at least Medium; two or more make it High. */
    public const FORCES_MEDIUM = [
        'customer_adverse'        => 'significant adverse media',
        'customer_transparency'   => 'opaque ownership',
        'geographic_transactions' => 'high-risk countries in transactions',
        'geographic_exposure'     => 'strong high-risk jurisdiction links',
        'transaction_cash'        => 'large or frequent cash',
        'service_type'            => 'nominee service or control of client funds',
        'service_anonymity'       => 'nominees or unverified controllers',
        'supply_chain_cahra'      => 'CAHRA exposure',
        'supply_chain_source'     => 'undocumented or high-risk sourcing',
    ];

    /**
     * The minimum score these answers allow, and why.
     *
     * @return array{0: float, 1: string[]}
     */
    public static function floor(array $factors): array
    {
        $isHigh = fn (string $key) => (int) ($factors[$key] ?? 0) === 3;
        $high   = array_filter(self::FORCES_HIGH, $isHigh, ARRAY_FILTER_USE_KEY);
        $medium = array_filter(self::FORCES_MEDIUM, $isHigh, ARRAY_FILTER_USE_KEY);
        $reasons = array_values(array_merge($high, $medium));

        if ($high || count($medium) >= 2) return [self::HIGH_SCORE, $reasons];
        if ($medium)                      return [self::MEDIUM_SCORE, $reasons];

        // a client flagged by screening is not Low until the match has been reviewed
        if ((int) ($factors['supply_chain_tfs'] ?? 0) === 2) return [self::MEDIUM_SCORE, [self::FLAGGED]];
        return [0.0, []];
    }
}
