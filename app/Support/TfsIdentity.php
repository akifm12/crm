<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Whether a same-named listed party can be the customer, going by exact date of birth and
 * nationality. Each comparison is 'same', 'differs' or 'unknown' (not recorded on one side).
 */
class TfsIdentity
{
    private const OTHER_NAMES = [
        'united kingdom of great britain and northern ireland' => 'GB', 'uae' => 'AE', 'usa' => 'US', 'united states of america' => 'US', 'uk' => 'GB', 'great britain' => 'GB',
        'iran islamic republic of' => 'IR', 'syrian arab republic' => 'SY', 'russian federation' => 'RU',
        'democratic republic of the congo' => 'CD', 'democratic peoples republic of korea' => 'KP',
        'republic of korea' => 'KR', 'united republic of tanzania' => 'TZ', 'viet nam' => 'VN', 'turkiye' => 'TR',
        'state of libya' => 'LY', 'state of palestine' => 'PS', 'palestinian' => 'PS', 'somali' => 'SO',
        'saudi' => 'SA', 'pakistani' => 'PK', 'indian' => 'IN', 'yemeni' => 'YE', 'iraqi' => 'IQ', 'afghan' => 'AF',
    ];

    /** @param string[] $listed  "1968-04-11", a year "1968", or a range of years "1968-1970" */
    public static function dob(?string $ours, array $listed): string
    {
        $listed = array_filter($listed);
        if (!$ours || !$listed) return 'unknown';

        $year = (int) substr($ours, 0, 4);
        $maybe = false;
        foreach ($listed as $d) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                if ($d === $ours) return 'same';
            } elseif (preg_match('/^(\d{4})(?:-(\d{4}))?$/', $d, $m)) {
                // Only the year is listed: it can rule a person out, but it is never an exact match
                if ($year >= (int) $m[1] && $year <= (int) ($m[2] ?? $m[1])) $maybe = true;
            } else {
                $maybe = true;   // a form we cannot read must not rule anyone out
            }
        }
        return $maybe ? 'unknown' : 'differs';
    }

    /** @param string[] $listed  country names as the list writes them */
    public static function nationality(?string $ours, array $listed): string
    {
        $mine = self::code($ours);
        $theirs = array_map([self::class, 'code'], array_filter($listed));
        if (!$mine || !$theirs) return 'unknown';
        if (in_array($mine, $theirs, true)) return 'same';

        return in_array(null, $theirs, true) ? 'unknown' : 'differs';
    }

    /** Two-letter country code, or null when the text is not a country we recognise. */
    public static function code(?string $country): ?string
    {
        static $names = null;
        $s = trim((string) $country);
        if (preg_match('/^[A-Za-z]{2}$/', $s)) return strtoupper($s);

        if ($names === null) {
            $names = [];
            foreach (range('A', 'Z') as $a) {
                foreach (range('A', 'Z') as $b) {
                    $name = \Locale::getDisplayRegion('-' . $a . $b, 'en');
                    if ($name !== $a . $b && $name !== '') $names[self::fold($name)] ??= $a . $b;
                }
            }
            $names = self::OTHER_NAMES + $names;
        }
        return $names[self::fold($s)] ?? null;
    }

    private static function fold(string $s): string
    {
        $s = str_replace(['&', "'", '’'], ['and', '', ''], mb_strtolower(Str::ascii($s)));

        return trim(preg_replace('/[^a-z]+/', ' ', $s));
    }
}
