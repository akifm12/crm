<?php
// app/Support/RiskFactors.php — the questions on the risk assessment, shared by the
// assessment screen and the printed assessment so the two always match.

namespace App\Support;

use App\Models\BullionClient;
use App\Models\ScreeningLog;

class RiskFactors
{
    // Countries are stored as two-letter codes; names are kept for older records
    private const HIGH_RISK = ['AF','BY','BF','KY','CD','HT','IR','IQ','LY','ML','MM','NI','KP','PA','RU','SO','SS','SD','SY','UG','VU','YE','Afghanistan','Belarus','Burkina Faso','Cayman Islands','Democratic Republic of Congo','Haiti','Iran','Iraq','Libya','Mali','Myanmar','Nicaragua','North Korea','Panama','Russia','Somalia','South Sudan','Sudan','Syria','Uganda','Vanuatu','Yemen'];
    private const MEDIUM_RISK = ['AL','BB','BW','KH','GH','JM','JO','MA','PK','PH','SN','TR','Albania','Barbados','Botswana','Cambodia','Ghana','Jamaica','Jordan','Morocco','Pakistan','Philippines','Senegal','Turkey','UAE (certain exposure)'];

    /**
     * Sections with their factors: [key, label, [score => description], score or null, basis].
     * A score is only given when something on record supports it; the basis says what that is.
     */
    public static function sections(BullionClient $client, bool $isCsp): array
    {
        $a = self::answers($client);
        $f = fn (string $key, string $label, array $options) => [$key, $label, $options, ...($a[$key] ?? [null, 'Not provided'])];

        $customer = [
        'title'    => '1. Customer risk',
        'weight'   => '30%',
        'category' => 'customer',
        'color'    => 'blue',
        'factors'  => [
            $f('customer_type',        'Customer type',
                [1 => 'Regulated entity / Listed company', 2 => 'Individual / Private company / Partnership', 3 => 'Complex structure / Trust']),
            $f('customer_pep',         'PEP status',
                [1 => 'No PEP links', 2 => 'Former PEP or close associate', 3 => 'Current PEP or direct family']),
            $f('customer_nationality', 'Nationality / country of incorporation risk',
                [1 => 'Low risk country (FATF compliant)', 2 => 'Medium risk country (enhanced monitoring)', 3 => 'High risk / sanctioned country (FATF grey/black list)']),
            $f('customer_transparency', 'Ownership transparency',
                [1 => 'Clear, simple ownership — full UBO identified', 2 => 'Some complexity — multiple layers but disclosed', 3 => 'Complex / opaque — nominee, bearer shares, or unverified UBO']),
            $f('customer_adverse',     'Adverse media / prior issues',
                [1 => 'None found', 2 => 'Minor / historical issues', 3 => 'Significant adverse media or prior regulatory action']),
        ],
    ];
        $geographic = [
        'title'    => '2. Geographic risk',
        'weight'   => '25%',
        'category' => 'geographic',
        'color'    => 'purple',
        'factors'  => [
            $f('geographic_country',     'Country of incorporation / residence',
                [1 => 'UAE or FATF member state (low risk)', 2 => 'Medium risk jurisdiction (increased monitoring)', 3 => 'FATF grey/black list, sanctioned, or high-risk jurisdiction']),
            $f('geographic_transactions', 'Countries involved in transactions',
                [1 => 'UAE only', 2 => 'Other GCC / FATF member states', 3 => 'High-risk or sanctioned jurisdictions']),
            $f('geographic_exposure',    'Exposure to high-risk jurisdictions',
                [1 => 'No exposure', 2 => 'Limited / historical exposure', 3 => 'Regular transactions or strong connections']),
        ],
    ];
        $service = [
        'title'    => '3. Service risk',
        'weight'   => '20%',
        'category' => 'service',
        'color'    => 'amber',
        'factors'  => [
            $f('service_type',       'Services being provided',
                [1 => 'Company secretarial or compliance support', 2 => 'Company formation or registered address', 3 => 'Nominee director / shareholder, or control of client funds']),
            $f('service_purpose',    'Purpose of the company being served',
                [1 => 'Clear operating business with a UAE presence', 2 => 'Holding or investment structure with a clear rationale', 3 => 'Unclear purpose or no apparent commercial reason']),
            $f('service_anonymity',  'Scope for hiding ownership or control',
                [1 => 'Owners manage the company directly', 2 => 'Some layering, fully documented', 3 => 'Nominees, bearer instruments or unverified controllers']),
        ],
    ];
        $product = [
        'title'    => '3. Product / service risk',
        'weight'   => '20%',
        'category' => 'product',
        'color'    => 'amber',
        'factors'  => [
            $f('product_type',       'Type of precious metals / stones dealt',
                [1 => 'Finished jewellery / retail', 2 => 'Gold bars, coins, or mixed', 3 => 'Raw / unrefined gold or conflict minerals']),
            $f('product_purpose',    'Purpose of business relationship',
                [1 => 'Personal / retail use (small amounts)', 2 => 'Investment / trading (standard)', 3 => 'Large-scale trading / export / import']),
            $f('product_anonymity',  'Product anonymity risk',
                [1 => 'Low anonymity — full documentation required', 2 => 'Some anonymity — partial cash component', 3 => 'High anonymity — cash, bearer instruments, or no documentation']),
        ],
    ];
        $transaction = [
        'title'    => '4. Transaction risk',
        'weight'   => '15%',
        'category' => 'transaction',
        'color'    => 'orange',
        'factors'  => [
            $f('transaction_volume',    'Expected monthly volume',
                [1 => 'Low (under AED 50,000)', 2 => 'Medium (AED 50,000 – 500,000)', 3 => 'High (over AED 500,000)']),
            $f('transaction_frequency', 'Transaction frequency',
                [1 => '1–5 per month', 2 => '6–15 per month', 3 => 'More than 15 per month']),
            $f('transaction_cash',      'Cash component',
                [1 => 'No cash — bank transfers only', 2 => 'Occasional cash (below AED 55,000 threshold)', 3 => 'Frequent or large cash transactions']),
            $f('transaction_pattern',   'Transaction pattern consistency',
                [1 => 'Consistent with stated purpose', 2 => 'Minor deviations — explainable', 3 => 'Unusual / inconsistent with business profile']),
        ],
    ];
        $channel = [
        'title'    => '5. Channel / delivery risk',
        'weight'   => '5%',
        'category' => 'channel',
        'color'    => 'teal',
        'factors'  => [
            $f('channel_relationship', 'Business relationship channel',
                [1 => 'Face-to-face — identity verified in person', 2 => 'Mixed — some remote interaction', 3 => 'Entirely non-face-to-face']),
            $f('channel_intermediary', 'Intermediary involvement',
                [1 => 'Direct relationship — no intermediary', 2 => 'Regulated intermediary (lawyer, broker)', 3 => 'Unknown or unregulated intermediary']),
        ],
    ];
        $supply = [
        'title'    => '6. Supply chain risk (DNFBP specific)',
        'weight'   => '5%',
        'category' => 'supply_chain',
        'color'    => 'red',
        'factors'  => [
            $f('supply_chain_cahra',  'CAHRA exposure (Conflict-Affected & High-Risk Areas)',
                [1 => 'No CAHRA exposure — declared and verified', 2 => 'Possible CAHRA links — needs monitoring', 3 => 'CAHRA exposure confirmed or suspected']),
            $f('supply_chain_source', 'Gold / precious metal sourcing',
                [1 => 'UAE licensed supplier — documented supply chain', 2 => 'Mixed or partially documented supply chain', 3 => 'Undocumented, unknown, or high-risk origin']),
            $f('supply_chain_tfs',    'TFS (Targeted Financial Sanctions) exposure',
                [1 => 'No TFS links identified', 2 => 'Possible indirect exposure', 3 => 'Direct TFS exposure or confirmed sanctions link']),
        ],
    ];

        return $isCsp
            ? [$customer, $geographic, $service, $transaction, $channel]
            : [$customer, $geographic, $product, $transaction, $channel, $supply];
    }

    /** What the records say about each factor: key => [score or null, basis]. */
    public static function answers(BullionClient $client): array
    {
        $none = fn (string $why = 'Not provided') => [null, $why];
        $na   = [null, 'Not applicable'];
        $x    = $client->extra_data ?? [];
        $q    = $client->questionnaire ?? [];
        $individual = $client->client_type === 'individual';
        $goldIndividual = $individual && $client->tenant?->business_type === 'gold';

        // Nationality or country of incorporation
        $country = $individual ? $client->nationality : ($client->country_of_incorporation ?: $client->nationality);
        $countryAnswer = $country
            ? [in_array($country, self::HIGH_RISK) ? 3 : (in_array($country, self::MEDIUM_RISK) ? 2 : 1), ($individual ? 'Nationality: ' : 'Incorporated in: ') . self::countryName($country)]
            : $none();

        // Screening: a match counts only once a reviewer has confirmed it
        $status    = $client->screening_status;
        $screened  = $client->screening_date ? ' on ' . $client->screening_date->format('d M Y') : '';
        $confirmed = $status === 'match' ? self::confirmedMatch($client) : null;
        $media     = data_get($client->screening_result, 'media_checked')
            || collect(data_get($client->screening_result, 'all_results', []))->contains(fn ($r) => data_get($r, 'summary.media_checked'));
        $tfs = match (true) {
            $confirmed !== null && $confirmed !== 'adverse_media' => [3, 'Sanctions match confirmed in screening review'],
            $confirmed === 'adverse_media' => [1, 'Reviewed: match concerns adverse media, not sanctions'],
            $status === 'clear' => [1, 'Screening clear' . $screened],
            $status === 'match' => [2, 'Flagged at screening, awaiting review'],
            default => [1, 'No screening flag on record'],
        };
        $adverse = match (true) {
            in_array($confirmed, ['adverse_media', 'sanctions_and_media'], true) => [3, 'Adverse media confirmed in screening review'],
            $status === 'clear' && $media => [1, 'Media screening clear' . $screened],
            $status === 'match' && $confirmed === null => $none('Screening match awaiting review'),
            default => $none('No media screening on record'),
        };

        $pep = match (true) {
            $client->pep_status || $client->ubos->contains('pep_status', true) => [3, 'Recorded as a politically exposed person'],
            (bool) ($client->decl_pep || $client->decl_master_signed) => [1, 'Signed declaration: not a PEP'],
            $status === 'clear' => [1, 'No PEP link found at screening' . $screened],
            default => $none('No PEP declaration or screening'),
        };

        // Owners: shareholders and UBOs on file
        $companies = $client->shareholders->where('shareholder_type', 'corporate')->count();
        $people    = $client->ubos->count() + $client->shareholders->where('shareholder_type', '!=', 'corporate')->count();
        $owners    = match (true) {
            $individual => [1, 'Individual acting in own name'],
            $people > 0 && $companies === 0 => [1, 'Owners recorded: ' . $people],
            $people > 0 => [2, 'Individual owners recorded, with corporate layers'],
            default => $none('No individual owners recorded'),
        };

        // Countries dealt with
        $where = trim(implode(', ', array_filter([
            $x['transaction_countries'] ?? null, $q['cp_locations'] ?? null,
            implode(', ', (array) ($client->countries_involved ?? [])),
        ])));
        [$geoTx, $geoExposure] = self::countryList($where);
        // Individuals: UAE only unless other countries are on record; exposure follows nationality
        if ($individual) {
            if ($geoTx[0] === null) $geoTx = [1, 'Individual: UAE only unless recorded otherwise'];
            if (($countryAnswer[0] ?? 0) > ($geoExposure[0] ?? 0)) $geoExposure = $countryAnswer;
        }

        $volume = (float) $client->expected_monthly_volume;
        $frequency = $client->expected_monthly_frequency;

        $methods = $client->transactions()->whereNotNull('payment_method')->get(['payment_method', 'invoice_amount']);
        $largeCash = $methods->where('payment_method', 'cash')->where('invoice_amount', '>=', \App\Models\ClientTransaction::DPMSR_THRESHOLD)->isNotEmpty();
        $mode = $x['payment_mode'] ?? null;
        $cash = match (true) {
            $largeCash => [3, 'Cash transaction of AED 55,000 or more on record'],
            $mode === 'mostly_cash' => [3, 'Client answer: mainly cash'],
            $mode === 'mixed' => [2, 'Client answer: bank and some cash'],
            $methods->contains('payment_method', 'cash') => [2, 'Cash transaction on record'],
            $mode === 'bank' => [1, 'Client answer: bank transfer or card only'],
            default => $none(),
        };

        // Individuals are low anonymity unless cash is on record
        $anonymity = $individual && $cash[0] === null ? [1, 'Individual: identity documented, no cash on record'] : $cash;

        // What is bought or sold, and why
        $purpose = trim((string) $client->purpose_of_relationship);
        $said = fn (string $pattern) => (bool) preg_match($pattern, $purpose);
        $dealt = $x['dealt_in'] ?? null;
        $product = match (true) {
            $dealt === 'raw' => [3, 'Client answer: raw or unrefined gold, scrap'],
            $dealt === 'bullion' => [2, 'Client answer: bars, coins or mixed'],
            $dealt === 'jewellery' => [1, 'Client answer: finished jewellery'],
            $said('/scrap|unrefined|raw gold|dore/i') => [3, 'Stated purpose: ' . $purpose],
            $said('/bullion|\\bbars?\\b|coin/i') => [2, 'Stated purpose: ' . $purpose],
            $said('/jewel/i') => [1, 'Stated purpose: ' . $purpose],
            default => $none(),
        };
        $productPurpose = match (true) {
            $said('/export|import|wholesale/i') => [3, 'Stated purpose: ' . $purpose],
            $said('/trad|invest|bullion/i') => [2, 'Stated purpose: ' . $purpose],
            $said('/personal|retail|jewel/i') => [1, 'Stated purpose: ' . $purpose],
            default => $none($purpose ? 'Stated purpose does not show the scale: ' . $purpose : 'Not provided'),
        };

        $sourcing = match (true) {
            $goldIndividual => $na,
            ($q['cp_export_docs'] ?? null) === false => [2, 'Questionnaire: export documents not always obtained'],
            ($q['dd_oecd'] ?? null) === true && ($q['cp_export_docs'] ?? null) === true => [1, 'Questionnaire: OECD due diligence and export documents'],
            default => $none(),
        };

        $service = $x['service_type'] ?? null;
        $reason  = trim((string) ($x['ultimate_purpose'] ?? ''));

        return [
            'customer_type'           => [2, $individual ? 'Client is an individual' : 'Client is a company'],
            'customer_pep'            => $pep,
            'customer_nationality'    => $countryAnswer,
            'customer_transparency'   => $owners,
            'customer_adverse'        => $adverse,
            'geographic_country'      => $countryAnswer,
            'geographic_transactions' => $geoTx,
            'geographic_exposure'     => $geoExposure,
            'product_type'            => $product,
            'product_purpose'         => $productPurpose,
            'product_anonymity'       => $anonymity,
            'transaction_volume'      => $volume > 0 ? [$volume < 50000 ? 1 : ($volume < 500000 ? 2 : 3), 'AED ' . number_format($volume) . ' a month expected'] : $none(),
            'transaction_frequency'   => $frequency ? [match ($frequency) { '1-5' => 1, '6-15' => 2, default => 3 }, $frequency . ' transactions a month expected'] : $none(),
            'transaction_cash'        => $cash,
            'transaction_pattern'     => $none('Not reviewed'),
            'channel_relationship'    => match ($x['id_verification'] ?? null) {
                'in_person' => [1, 'Identity verified in person'], 'mixed' => [2, 'Partly remote'], 'remote' => [3, 'Not face-to-face'], default => $none() },
            'channel_intermediary'    => match ($x['intermediary'] ?? null) {
                'none' => [1, 'No intermediary'], 'regulated' => [2, 'Regulated intermediary'], 'unregulated' => [3, 'Unregulated or unknown intermediary'], default => $none() },
            'supply_chain_cahra'      => match (true) {
                $goldIndividual => [1, 'Individual selling personally owned gold'],
                (bool) $client->decl_cahra => [1, 'Signed CAHRA declaration'],
                default => $none('No CAHRA declaration') },
            'supply_chain_source'     => $sourcing,
            'supply_chain_tfs'        => $tfs,
            'service_type'            => $service ? [match ($service) { 'secretarial' => 1, 'nominee' => 3, default => 2 }, 'Service: ' . str_replace('_', ' ', $service)] : $none(),
            'service_purpose'         => match (true) {
                (bool) preg_match('/hold|invest/i', $reason) => [2, 'Stated purpose: ' . $reason],
                (bool) preg_match('/trad|operat|consult|business/i', $reason) => [1, 'Stated purpose: ' . $reason],
                default => $none() },
            'service_anonymity'       => $service === 'nominee' ? [3, 'Nominee service'] : ($individual ? $na : $owners),
        ];
    }

    /** The flag reason of a match a reviewer has confirmed, or null if none is confirmed. */
    private static function confirmedMatch(BullionClient $client): ?string
    {
        $latest = ScreeningLog::where('bullion_client_id', $client->id)->latest('id')->get()->unique('query');
        $hit = $latest->first(fn ($log) => $log->eddStatus() === 'confirmed_match');
        return $hit ? ($hit->result['flag_reason'] ?? 'sanctions') : null;
    }

    private static function countryName(string $code): string
    {
        return strlen($code) === 2 && class_exists(\Locale::class) ? (\Locale::getDisplayRegion('-' . $code, 'en') ?: $code) : $code;
    }

    /** Scores a typed list of countries: [countries in transactions, exposure to high-risk ones]. */
    private static function countryList(string $text): array
    {
        if ($text === '') return [[null, 'Not provided'], [null, 'Not provided']];
        $parts = array_filter(array_map('trim', preg_split('#[,;/&]|\band\b#i', $text)));
        $isIn = fn (string $p, array $list) => collect($list)->contains(fn ($c) => strcasecmp($c, $p) === 0);
        $basis = 'Countries given: ' . $text;
        if (collect($parts)->contains(fn ($p) => $isIn($p, self::HIGH_RISK))) return [[3, $basis], [3, $basis]];
        $uaeOnly = collect($parts)->every(fn ($p) => preg_match('/^(uae|u\.a\.e\.?|united arab emirates|ae|dubai|abu dhabi|sharjah)$/i', $p));
        return [[$uaeOnly ? 1 : 2, $basis], [1, $basis]];
    }
}
