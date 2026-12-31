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

    /** True unless a person has filled in this client's assessment themselves. */
    public static function isAutomatic(BullionClient $client): bool
    {
        return empty($client->risk_assessment_data) || ($client->risk_assessment_data['source'] ?? null) === 'answers';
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

    /**
     * Saves the automatic assessment, in portals it has been switched on for (risk:assess --apply).
     * Leaves a person's own assessment alone. Company services portals are never included:
     * there the assessment is a step the staff complete.
     */
    public static function refresh(BullionClient $client): void
    {
        $client = $client->fresh();
        if (!$client) return;
        $tenant = $client->tenant;
        if (!$tenant || ClientWorkflow::enabled($tenant) || empty($tenant->settings['auto_risk']) || !self::isAutomatic($client)) return;

        self::save($client, self::assess($client, false));
    }

    /** A person chose the rating: keep it, and stop recalculating this client. */
    public static function keepPersonsRating(BullionClient $client, string $by): void
    {
        $tenant = $client->tenant;
        if (!$tenant || ClientWorkflow::enabled($tenant)) return;

        $data = $client->risk_assessment_data ?: self::assess($client, false);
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
