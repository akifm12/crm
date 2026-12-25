<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Compares a customer's name with the names on a list notice. It errs towards raising a
 * possible match: a person always decides whether it is the same party.
 */
class TfsMatcher
{
    private const PARTICLES = ['al', 'el', 'bin', 'ibn', 'ben', 'bint', 'the', 'of', 'and'];
    private const LEGAL     = ['llc', 'fze', 'fzco', 'fzc', 'fz', 'ltd', 'limited', 'co', 'company', 'est', 'dmcc', 'inc', 'plc', 'sarl', 'sa', 'spc'];
    // Trade words many companies share; on their own they do not make two names alike
    private const GENERIC   = ['trading', 'general', 'gold', 'jewelry', 'jewelery', 'jewelers', 'jeweler', 'international', 'group', 'services', 'management', 'investment', 'comercial'];
    private const SAME      = [
        'mohamed' => 'muhamad', 'mohammed' => 'muhamad', 'mohammad' => 'muhamad', 'mohamad' => 'muhamad',
        'muhammad' => 'muhamad', 'muhammed' => 'muhamad', 'mohd' => 'muhamad', 'abd' => 'abdul', 'abdel' => 'abdul',
    ];

    /** @return string[] the words of a name, spelling variants folded together */
    public static function tokens(?string $name): array
    {
        $s = trim((string) $name);
        if (preg_match('/\p{Latin}/u', $s)) $s = Str::ascii($s);
        $s = mb_strtolower($s);
        $s = preg_replace('/\b([a-z])\.(?=[a-z]\b)/', '$1', $s);          // l.l.c → llc
        $s = str_replace(["'", '`', '’'], '', $s);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $s, -1, PREG_SPLIT_NO_EMPTY);

        $out = [];
        foreach ($words as $w) {
            if (in_array($w, self::PARTICLES, true) || in_array($w, self::LEGAL, true)) continue;
            $w = self::SAME[$w] ?? $w;
            if (preg_match('/^[a-z]+$/', $w)) $w = preg_replace('/(.)\1+/', '$1', str_replace('ou', 'u', $w));
            $out[$w] = true;
        }
        return array_map('strval', array_keys($out));
    }

    /** Words that differ by at most one letter count as the same, when long enough to be safe. */
    private static function near(string $a, string $b): bool
    {
        return $a === $b || (strlen($a) >= 5 && strlen($b) >= 5 && levenshtein($a, $b) <= 1);
    }

    /** @return int 0 for no match, otherwise how close it is (100 = same words) */
    public static function score(array $subject, array $listed): int
    {
        if (!$subject || !$listed) return 0;
        if (!array_diff($subject, $listed) && !array_diff($listed, $subject)) return 100;

        // A one-word list name (e.g. a group's short name) only matches a short name containing it
        if (count($listed) === 1) return count($subject) <= 2 && in_array($listed[0], $subject, true) ? 70 : 0;
        if (count($subject) === 1) return 0;

        $free = $subject;
        $matched = 0;
        $distinct = false;
        foreach ($listed as $word) {
            foreach ($free as $i => $other) {
                if (self::near($word, $other)) {
                    unset($free[$i]);
                    $matched++;
                    $distinct = $distinct || !in_array($word, self::GENERIC, true);
                    break;
                }
            }
        }

        if (!$distinct) return 0;

        $shorter = min(count($subject), count($listed));
        if ($matched === $shorter) return $shorter === 2 ? 85 : 90;

        return $shorter >= 3 && $matched >= $shorter - 1 ? 75 : 0;
    }
}
