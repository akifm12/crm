<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Exact full-name comparison of a customer's name with a name on a list notice.
 * Only capitals, accents, punctuation, word order ("SURNAME, First") and a company's
 * legal-form ending (LLC, FZCO…) are ignored. No part-names and no spelling variants:
 * the list's own aliases are what cover alternative spellings.
 */
class TfsMatcher
{
    private const LEGAL = ['llc', 'fze', 'fzco', 'fzc', 'ltd', 'limited', 'dmcc', 'spc', 'plc', 'inc', 'sarl', 'fz'];

    /** The name reduced to a form that is equal only for the same full name. */
    public static function key(?string $name): string
    {
        $s = trim((string) $name);
        if (preg_match('/\p{Latin}/u', $s)) $s = Str::ascii($s);
        $s = mb_strtolower($s);
        $s = preg_replace('/\b([a-z])\.(?=[a-z]\b)/', '$1', $s);          // l.l.c → llc
        $s = str_replace(["'", '`', '’'], '', $s);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $s, -1, PREG_SPLIT_NO_EMPTY);
        while ($words && in_array(end($words), self::LEGAL, true)) array_pop($words);
        sort($words);

        return implode(' ', $words);
    }
}
