<?php
// app/Support/RiskAssessor.php — the risk score, and the assessment worked out from a client's records.
// Used by the assessment screen's save and by the automatic assessment.

namespace App\Support;

use App\Models\BullionClient;

class RiskAssessor
{
    private const WEIGHTS = [
        'customer' => 0.30, 'geographic' => 0.25, 'product' => 0.20, 'service' => 0.20,
        'transaction' => 0.15, 'channel' => 0.05, 'supply_chain' => 0.05,
    ];

    /** Scores the answered factors. Unanswered ones are left out of the averages. */
    public static function score(array $factors): array
    {
        $categoryScores = [];
        $total = $weights = 0;

        foreach (self::WEIGHTS as $category => $weight) {
            $answered = array_filter($factors, fn ($k) => str_starts_with($k, $category . '_'), ARRAY_FILTER_USE_KEY);
            if (!$answered) continue;
            $avg = array_sum($answered) / count($answered);
            $categoryScores[$category] = round($avg, 2);
            $total   += $avg * $weight;
            $weights += $weight;
        }

        $weighted = $weights > 0 ? round($total / $weights, 2) : 0;
        [$floor, $reasons] = RiskRules::floor($factors);   // a serious factor sets a minimum
        $overall = max($weighted, $floor);

        return [
            'factors'          => $factors,
            'category_scores'  => $categoryScores,
            'overall_score'    => $overall,
            'weighted_score'   => $weighted,
            'minimum_reasons'  => $reasons,
            'suggested_rating' => $overall >= RiskRules::HIGH_SCORE ? 'high' : ($overall >= RiskRules::MEDIUM_SCORE ? 'medium' : 'low'),
        ];
    }

    private const RANK = ['low' => 1, 'medium' => 2, 'high' => 3];

    /** True unless a person has filled in this client's assessment themselves. */
    public static function isAutomatic(BullionClient $client): bool
    {
        $data = $client->risk_assessment_data;
        if (($data['source'] ?? null) === 'answers') return true;
        // a High given any other way was deliberate, so it is not lowered automatically
        if ($client->risk_rating === 'high') return false;
        return empty($data) || str_contains(strtolower($data['assessed_by'] ?? ''), 'automated');
    }

    /** A person's rating is only replaced by a higher one, so a new screening result is never lost. */
    public static function mayReplace(BullionClient $client, array $data): bool
    {
        return self::isAutomatic($client)
            || (self::RANK[$data['final_rating']] ?? 0) > (self::RANK[$client->risk_rating] ?? 0);
    }

    /** The assessment the records support, without saving it. */
    public static function assess(BullionClient $client, bool $isCsp): array
    {
        $client->loadMissing(['shareholders', 'ubos', 'tenant']);
        $factors = $basis = [];
        $applicable = 0;

        foreach (RiskFactors::sections($client, $isCsp) as $section) {
            foreach ($section['factors'] as [$key, , , $score, $why]) {
                $basis[$key] = $why;
                if ($score !== null) $factors[$key] = $score;
                if ($why !== 'Not applicable') $applicable++;
            }
        }

        // company services assessments do not ask about TFS, but a flag or match must still count
        if ($isCsp) {
            [$tfs, $why] = RiskFactors::answers($client)['supply_chain_tfs'];
            if ($tfs > 1) [$factors['supply_chain_tfs'], $basis['supply_chain_tfs']] = [$tfs, $why];
        }

        $result = self::score($factors);

        return $result + [
            'basis'        => $basis,
            'answered'     => count($factors),
            'applicable'   => $applicable,
            'source'       => 'answers',
            'final_rating' => $result['suggested_rating'],
            'assessed_by'  => 'Automated from client records',
            'assessed_at'  => now()->toDateTimeString(),
        ];
    }

    /** Brings the saved assessment up to date with the records. Runs for every portal. */
    public static function refresh(BullionClient $client): void
    {
        $client = $client->fresh();
        if (!$client || !$client->tenant) return;

        $data = self::assess($client, ClientWorkflow::enabled($client->tenant));
        if (self::mayReplace($client, $data)) self::save($client, $data);
    }

    /** A person chose the rating: keep it, and stop recalculating this client. */
    public static function keepPersonsRating(BullionClient $client, string $by): void
    {
        $tenant = $client->tenant;
        if (!$tenant) return;

        $data = $client->risk_assessment_data ?: self::assess($client, ClientWorkflow::enabled($tenant));
        $client->forceFill(['risk_assessment_data' => array_merge($data, [
            'source'       => 'manual',
            'final_rating' => $client->risk_rating,
            'assessed_by'  => $by,
            'assessed_at'  => now()->toDateTimeString(),
        ])])->saveQuietly();
    }

    public static function save(BullionClient $client, array $data): void
    {
        $rating = $data['final_rating'];
        $client->forceFill([
            'risk_rating'          => $rating,
            'cdd_type'             => RiskRules::cddType($rating),
            'next_review_date'     => $client->next_review_date ?? now()->addYears(['high' => 1, 'medium' => 2][$rating] ?? 3),
            'risk_assessment_data' => $data,
            'risk_assessed_at'     => now(),
        ])->saveQuietly();
    }
}
