<?php
// app/Support/RiskFactors.php — the questions on the risk assessment, shared by the
// assessment screen and the printed assessment so the two always match.

namespace App\Support;

use App\Models\BullionClient;

class RiskFactors
{
    // Countries are stored as two-letter codes; names are kept for older records
    private const HIGH_RISK = ['AF','BY','BF','KY','CD','HT','IR','IQ','LY','ML','MM','NI','KP','PA','RU','SO','SS','SD','SY','UG','VU','YE','Afghanistan','Belarus','Burkina Faso','Cayman Islands','Democratic Republic of Congo','Haiti','Iran','Iraq','Libya','Mali','Myanmar','Nicaragua','North Korea','Panama','Russia','Somalia','South Sudan','Sudan','Syria','Uganda','Vanuatu','Yemen'];
    private const MEDIUM_RISK = ['AL','BB','BW','KH','GH','JM','JO','MA','PK','PH','SN','TR','Albania','Barbados','Botswana','Cambodia','Ghana','Jamaica','Jordan','Morocco','Pakistan','Philippines','Senegal','Turkey','UAE (certain exposure)'];

    /** Sections with their factors: [key, label, [score => description], default score]. */
    public static function sections(BullionClient $client, bool $isCsp): array
    {
        $isCorporate = $client->client_type !== 'individual';
        $country     = $client->country_of_incorporation ?? $client->nationality ?? '';
        $countryRisk = in_array($country, self::HIGH_RISK) ? 3 : (in_array($country, self::MEDIUM_RISK) ? 2 : 1);

        $customer = [
        'title'    => '1. Customer risk',
        'weight'   => '30%',
        'category' => 'customer',
        'color'    => 'blue',
        'factors'  => [
            ['customer_type',        'Customer type',
                [1 => 'Regulated entity / Listed company', 2 => 'Private company / Partnership', 3 => 'Individual / Complex structure / Trust'],
                $isCorporate ? ($client->legal_form === 'LLC' ? 2 : 2) : 3
            ],
            ['customer_pep',         'PEP status',
                [1 => 'No PEP links', 2 => 'Former PEP or close associate', 3 => 'Current PEP or direct family'],
                ($client->pep_status || $client->ubos->contains('pep_status', true)) ? 3 : 1
            ],
            ['customer_nationality', 'Nationality / country of incorporation risk',
                [1 => 'Low risk country (FATF compliant)', 2 => 'Medium risk country (enhanced monitoring)', 3 => 'High risk / sanctioned country (FATF grey/black list)'],
                $countryRisk
            ],
            ['customer_transparency','Ownership transparency',
                [1 => 'Clear, simple ownership — full UBO identified', 2 => 'Some complexity — multiple layers but disclosed', 3 => 'Complex / opaque — nominee, bearer shares, or unverified UBO'],
                2
            ],
            ['customer_adverse',     'Adverse media / prior issues',
                [1 => 'None found', 2 => 'Minor / historical issues', 3 => 'Significant adverse media or prior regulatory action'],
                1
            ],
        ],
    ];
        $geographic = [
        'title'    => '2. Geographic risk',
        'weight'   => '25%',
        'category' => 'geographic',
        'color'    => 'purple',
        'factors'  => [
            ['geographic_country',     'Country of incorporation / residence',
                [1 => 'UAE or FATF member state (low risk)', 2 => 'Medium risk jurisdiction (increased monitoring)', 3 => 'FATF grey/black list, sanctioned, or high-risk jurisdiction'],
                $countryRisk
            ],
            ['geographic_transactions','Countries involved in transactions',
                [1 => 'UAE only', 2 => 'Other GCC / FATF member states', 3 => 'High-risk or sanctioned jurisdictions'],
                1
            ],
            ['geographic_exposure',    'Exposure to high-risk jurisdictions',
                [1 => 'No exposure', 2 => 'Limited / historical exposure', 3 => 'Regular transactions or strong connections'],
                1
            ],
        ],
    ];
        $service = [
        'title'    => '3. Service risk',
        'weight'   => '20%',
        'category' => 'service',
        'color'    => 'amber',
        'factors'  => [
            ['service_type',       'Services being provided',
                [1 => 'Company secretarial or compliance support', 2 => 'Company formation or registered address', 3 => 'Nominee director / shareholder, or control of client funds'],
                match($client->extra_data['service_type'] ?? null) { 'secretarial' => 1, 'nominee' => 3, default => 2 }
            ],
            ['service_purpose',    'Purpose of the company being served',
                [1 => 'Clear operating business with a UAE presence', 2 => 'Holding or investment structure with a clear rationale', 3 => 'Unclear purpose or no apparent commercial reason'],
                2
            ],
            ['service_anonymity',  'Scope for hiding ownership or control',
                [1 => 'Owners manage the company directly', 2 => 'Some layering, fully documented', 3 => 'Nominees, bearer instruments or unverified controllers'],
                1
            ],
        ],
    ];
        $product = [
        'title'    => '3. Product / service risk',
        'weight'   => '20%',
        'category' => 'product',
        'color'    => 'amber',
        'factors'  => [
            ['product_type',       'Type of precious metals / stones dealt',
                [1 => 'Finished jewellery / retail', 2 => 'Gold bars, coins, or mixed', 3 => 'Raw / unrefined gold or conflict minerals'],
                2
            ],
            ['product_purpose',    'Purpose of business relationship',
                [1 => 'Personal / retail use (small amounts)', 2 => 'Investment / trading (standard)', 3 => 'Large-scale trading / export / import'],
                $isCorporate ? 2 : 1
            ],
            ['product_anonymity',  'Product anonymity risk',
                [1 => 'Low anonymity — full documentation required', 2 => 'Some anonymity — partial cash component', 3 => 'High anonymity — cash, bearer instruments, or no documentation'],
                1
            ],
        ],
    ];
        $transaction = [
        'title'    => '4. Transaction risk',
        'weight'   => '15%',
        'category' => 'transaction',
        'color'    => 'orange',
        'factors'  => [
            ['transaction_volume',    'Expected monthly volume',
                [1 => 'Low (under AED 50,000)', 2 => 'Medium (AED 50,000 – 500,000)', 3 => 'High (over AED 500,000)'],
                $client->expected_monthly_volume ? ($client->expected_monthly_volume < 50000 ? 1 : ($client->expected_monthly_volume < 500000 ? 2 : 3)) : 1
            ],
            ['transaction_frequency', 'Transaction frequency',
                [1 => '1–5 per month', 2 => '6–15 per month', 3 => 'More than 15 per month'],
                match($client->expected_monthly_frequency) { '1-5' => 1, '6-15' => 2, null => $isCsp ? 1 : 3, default => 3 }
            ],
            ['transaction_cash',      'Cash component',
                [1 => 'No cash — bank transfers only', 2 => 'Occasional cash (below AED 55,000 threshold)', 3 => 'Frequent or large cash transactions'],
                1
            ],
            ['transaction_pattern',   'Transaction pattern consistency',
                [1 => 'Consistent with stated purpose', 2 => 'Minor deviations — explainable', 3 => 'Unusual / inconsistent with business profile'],
                1
            ],
        ],
    ];
        $channel = [
        'title'    => '5. Channel / delivery risk',
        'weight'   => '5%',
        'category' => 'channel',
        'color'    => 'teal',
        'factors'  => [
            ['channel_relationship', 'Business relationship channel',
                [1 => 'Face-to-face — identity verified in person', 2 => 'Mixed — some remote interaction', 3 => 'Entirely non-face-to-face'],
                1
            ],
            ['channel_intermediary', 'Intermediary involvement',
                [1 => 'Direct relationship — no intermediary', 2 => 'Regulated intermediary (lawyer, broker)', 3 => 'Unknown or unregulated intermediary'],
                1
            ],
        ],
    ];
        $supply = [
        'title'    => '6. Supply chain risk (DNFBP specific)',
        'weight'   => '5%',
        'category' => 'supply_chain',
        'color'    => 'red',
        'factors'  => [
            ['supply_chain_cahra',  'CAHRA exposure (Conflict-Affected & High-Risk Areas)',
                [1 => 'No CAHRA exposure — declared and verified', 2 => 'Possible CAHRA links — needs monitoring', 3 => 'CAHRA exposure confirmed or suspected'],
                // gold individuals sell personally owned gold and sign no CAHRA declaration
                $client->decl_cahra || ($client->client_type === 'individual' && $client->tenant?->business_type === 'gold') ? 1 : 2
            ],
            ['supply_chain_source', 'Gold / precious metal sourcing',
                [1 => 'UAE licensed supplier — documented supply chain', 2 => 'Mixed or partially documented supply chain', 3 => 'Undocumented, unknown, or high-risk origin'],
                1
            ],
            ['supply_chain_tfs',    'TFS (Targeted Financial Sanctions) exposure',
                [1 => 'No TFS links identified', 2 => 'Possible indirect exposure', 3 => 'Direct TFS exposure or confirmed sanctions link'],
                $client->screening_status === 'match' ? 3 : 1
            ],
        ],
    ];

        return $isCsp
            ? [$customer, $geographic, $service, $transaction, $channel]
            : [$customer, $geographic, $product, $transaction, $channel, $supply];
    }
}
