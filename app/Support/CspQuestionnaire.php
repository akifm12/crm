<?php
// app/Support/CspQuestionnaire.php — the compliance undertaking for company service provider portals.
// Every statement is worded so that "Yes" is the compliant answer.

namespace App\Support;

class CspQuestionnaire
{
    public const QUESTIONS = [
        'csp_aml_law'            => 'We comply with the UAE AML/CFT laws that apply to us and are not aware of any breach.',
        'csp_no_regulatory_issue'=> 'In the past five years, no regulator, law enforcement agency, court or professional body has taken action or raised non-compliance against the company or its senior management.',
        'csp_no_litigation'      => 'The company is not a party to any litigation, and does not expect any.',
        'csp_no_bribery_charges' => 'Neither the company nor its senior management has ever been charged with bribery or corruption.',
        'csp_no_pep'             => 'No shareholder, director, officer or senior employee is a senior government official, or a relative or close associate of one.',
        'csp_aml_program'        => 'We have written AML/CFT policies and procedures, and update them when the law changes.',
        'csp_compliance_officer' => 'We have a designated Compliance Officer for AML/CFT matters.',
        'csp_risk_assessment'    => 'We carry out regular compliance risk assessments and audits, and rate our customers by risk.',
        'csp_sanctions'          => 'We screen against sanctions lists and follow a Targeted Financial Sanctions programme.',
        'csp_staff'              => 'We train employees on AML/CFT and run background checks on key personnel.',
        'csp_ethics'             => 'We have an anti-bribery and anti-corruption policy and a code of conduct.',
        'csp_whistleblowing'     => 'Employees can report concerns confidentially, and breaches are corrected promptly.',
        'csp_data_protection'    => 'We have a data protection policy, secure records and a person responsible for data protection.',
        'csp_cooperation'        => 'We report accurately to the authorities and cooperate with their inquiries.',
    ];

    /** [[field name, statement], ...] as the forms list them. $format wraps the key, e.g. 'questionnaire[%s]'. */
    public static function rows(string $format = '%s'): array
    {
        return array_map(
            fn ($key, $text) => [sprintf($format, $key), $text],
            array_keys(self::QUESTIONS), self::QUESTIONS
        );
    }
}
