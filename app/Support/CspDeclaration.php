<?php
// app/Support/CspDeclaration.php — the one client declaration used by CSP portals.
// The same wording appears in the Word download, the KYC pack, the client page and the self-fill form.

namespace App\Support;

class CspDeclaration
{
    public const TITLE = 'Client Declaration';

    /**
     * @return array<int, array{0: string, 1: string}>  [heading, statement]
     */
    public static function clauses(bool $individual, string $firm): array
    {
        $who   = $individual ? 'I' : 'The Client';
        $verb  = $individual ? 'have' : 'has';
        $am    = $individual ? 'am' : 'is';

        return [
            ['Accuracy', 'All information and documents provided to ' . $firm . ' are true, complete and current.'],
            ['Ownership and control', $individual
                ? 'I am acting on my own behalf. No other person owns, controls or benefits from this relationship unless I have disclosed them.'
                : 'Every beneficial owner (holding 25% or more, or otherwise exercising control), director and authorised signatory has been disclosed. There are no undisclosed nominee arrangements.'],
            ['Source of funds and wealth', 'The funds and wealth involved come from lawful activities and are not the proceeds of any crime, including money laundering, corruption, fraud or tax evasion.'],
            ['Politically exposed persons', $individual
                ? 'I am not a politically exposed person, nor a family member or close associate of one, except as disclosed in writing.'
                : 'None of the Client\'s owners, directors or signatories is a politically exposed person, or a family member or close associate of one, except as disclosed in writing.'],
            ['Sanctions', $who . ' ' . $am . ' not listed on the UAE Local Terrorist List, the UN Security Council Consolidated List or any other applicable sanctions list, and ' . $verb . ' no dealings with any listed person or entity.'],
            ['Purpose of services', 'The services requested from ' . $firm . ' are for a lawful purpose and will not be used to conceal ownership, control or the origin of funds.'],
            ['Changes and records', $who . ' will tell ' . $firm . ' promptly of any change to the above, and will provide further information or documents when asked.'],
        ];
    }
}
