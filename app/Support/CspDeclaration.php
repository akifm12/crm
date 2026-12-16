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
        $who = $individual ? 'I' : 'The Client';

        return [
            ['Accuracy', 'All information and documents provided to ' . $firm . ' are true, complete and current.'],
            ['Ownership and control', $individual
                ? 'I am acting on my own behalf. No other person owns, controls or benefits from this relationship unless I have disclosed them.'
                : 'Every beneficial owner (holding 25% or more directly or indirectly, or otherwise exercising control), director and authorised signatory has been disclosed. There are no undisclosed nominee arrangements.'],
            ['Source of funds and wealth', 'The funds and wealth involved come from lawful activities and are not the proceeds of any crime, including money laundering, corruption, fraud or tax evasion. They will not be used to finance terrorism or the proliferation of weapons.'],
            ['Politically exposed persons', $individual
                ? 'I am not a politically exposed person, nor a family member or close associate of one, except as disclosed in writing.'
                : 'None of the Client\'s owners, directors or signatories is a politically exposed person, or a family member or close associate of one, except as disclosed in writing.'],
            ['Sanctions', $individual
                ? 'I am not listed on the UAE Local Terrorist List, the UN Security Council Consolidated List or any other applicable sanctions list. I do not act for or on behalf of a listed person, and have no dealings with any listed person or entity.'
                : 'Neither the Client nor any of its beneficial owners, shareholders, directors or signatories is listed on the UAE Local Terrorist List, the UN Security Council Consolidated List or any other applicable sanctions list, or acts for or on behalf of a listed person. The Client has no dealings with any listed person or entity.'],
            ['Purpose of services', 'The services requested from ' . $firm . ' are for a lawful purpose and will not be used to conceal ownership, control or the origin of funds.'],
            ['Changes and further information', $who . ' will tell ' . $firm . ' promptly of any change to the above, and will provide further information or documents when asked.'],
        ];
    }

    /** The closing paragraph above the signatures. */
    public static function closing(string $firm): string
    {
        return 'I understand that ' . $firm . ' relies on this declaration to meet its obligations under UAE Federal Decree-Law No. (10) of 2025 on Anti-Money Laundering and Combating the Financing of Terrorism and Proliferation Financing, and Cabinet Resolution No. (134) of 2025. False or misleading information may be an offence, and may lead to the business relationship being ended and reports being made to the authorities.';
    }
}
