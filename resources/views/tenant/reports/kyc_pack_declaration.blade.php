<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 16mm 18mm; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #000; line-height: 1.45; margin: 0; }
    header { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-end; }
    header .co { font-size: 14pt; font-weight: bold; }
    header .meta { font-size: 8.5pt; text-align: right; }
    header img { max-height: 46px; max-width: 160px; margin-bottom: 4px; display: block; }
    h1 { font-size: 13pt; text-transform: uppercase; margin: 0 0 12px; }
    h2 { font-size: 10.5pt; margin: 14px 0 6px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    td, th { border: 1px solid #000; padding: 4px 7px; text-align: left; vertical-align: top; }
    th { font-size: 9pt; }
    td.k { width: 36%; font-weight: bold; }
    .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #000; margin-right: 7px; }
    .opt { margin: 2px 0; }
    .line { border-bottom: 1px solid #000; height: 20px; }
    .sign { margin-top: 14px; page-break-inside: avoid; }
    .sign td { height: 26px; }
    .sign td.tall { height: 48px; }
    ol { padding-left: 18px; margin: 6px 0; }
    li { margin-bottom: 4px; }
</style>
</head>
<body>
<header>
    <div>
        @if($logo)<img src="{{ $logo }}" alt="">@endif
        <div class="co">{{ $company['name'] }}</div>
    </div>
    <div class="meta">
        @if($company['licence'])Trade licence: {{ $company['licence'] }}<br>@endif
        @if($company['authority']){{ $company['authority'] }}<br>@endif
        @if($company['address']){{ $company['address'] }}@endif
    </div>
</header>

<h1>{{ $title }}</h1>

@if($owner)
<table>
    <tr><td class="k">Full name (as in passport)</td><td>{{ $owner->shareholder_name }}</td></tr>
    <tr><td class="k">Nationality</td><td>{{ $owner->nationality }}</td></tr>
    <tr><td class="k">Date of birth</td><td>{{ $owner->birthdate?->format('d F Y') }}</td></tr>
    <tr><td class="k">Passport number</td><td>{{ $owner->passport }}</td></tr>
    <tr><td class="k">Passport expiry</td><td>{{ $owner->passport_expiry?->format('d F Y') }}</td></tr>
    <tr><td class="k">Relationship to the company</td><td>Owner / shareholder{{ $owner->ownership_percentage !== null ? ' holding '.rtrim(rtrim(number_format((float) $owner->ownership_percentage, 2), '0'), '.').'%' : '' }}</td></tr>
</table>
@else
<table>
    <tr><td class="k">Company name</td><td>{{ $company['name'] }}</td></tr>
    <tr><td class="k">Trade licence number</td><td>{{ $company['licence'] }}</td></tr>
    <tr><td class="k">Licensing authority</td><td>{{ $company['authority'] }}</td></tr>
    <tr><td class="k">Registered address</td><td>{{ $company['address'] }}</td></tr>
    @if($company['trn'])<tr><td class="k">Tax registration number</td><td>{{ $company['trn'] }}</td></tr>@endif
</table>
@endif

@if($type === 'decl_sof')
    <p>I declare that the funds used by the company in its business come from the sources marked below.</p>
    @foreach(['Revenue from the company’s trading or services', 'Capital contributed by the owners or shareholders', 'Loans from owners, shareholders or related parties', 'Bank or other financial institution facilities', 'Proceeds from the sale of company assets'] as $option)
        <div class="opt"><span class="box"></span>{{ $option }}</div>
    @endforeach
    <div class="opt"><span class="box"></span>Other (describe below)</div>
    <h2>Details</h2>
    <div class="line"></div><div class="line"></div>
    <h2>Principal banks</h2>
    <table><tr><th>Bank name</th><th>Country</th><th>Account currency</th></tr><tr><td>&nbsp;</td><td></td><td></td></tr><tr><td>&nbsp;</td><td></td><td></td></tr></table>
    <p>I confirm that these funds are derived from lawful activities and are not connected with money laundering, terrorist financing, proliferation financing, sanctions evasion, tax evasion or any other offence.</p>

@elseif($type === 'decl_ubo')
    <p>I declare that the following natural persons ultimately own or control the company, directly or indirectly, through 25% or more of the ownership or voting rights, or otherwise exercise control over it. Where no natural person meets this test, the person holding the position of senior managing official is listed.</p>
    <table>
        <tr><th>Full name</th><th>Nationality</th><th>Passport number</th><th>Ownership %</th><th>Direct / indirect</th></tr>
        @forelse($ubos as $u)
            <tr><td>{{ $u->shareholder_name }}</td><td>{{ $u->nationality }}</td><td>{{ $u->passport }}</td><td>{{ $u->ownership_percentage !== null ? rtrim(rtrim(number_format((float) $u->ownership_percentage, 2), '0'), '.') : '' }}</td><td></td></tr>
        @empty
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
        @endforelse
    </table>
    <p>I confirm that no other person owns or controls 25% or more of the company, that no ownership interest is held by nominees on behalf of an undisclosed person, and that the company will report any change in ownership or control.</p>

@elseif($type === 'decl_wealth')
    <p>I declare that my personal wealth, including any capital I have put into the company, comes from the sources marked below.</p>
    @foreach(['Salary or employment income', 'Business profits or dividends', 'Sale of property, a business or investments', 'Investment income', 'Savings', 'Inheritance or gift'] as $option)
        <div class="opt"><span class="box"></span>{{ $option }}</div>
    @endforeach
    <div class="opt"><span class="box"></span>Other (describe below)</div>
    <h2>Details (occupation, employer or business, countries, approximate period)</h2>
    <div class="line"></div><div class="line"></div><div class="line"></div><div class="line"></div>
    <p>I confirm that my wealth has been obtained lawfully.</p>

@elseif($type === 'decl_pep')
    <p>A politically exposed person (PEP) is someone who holds or has held a prominent public function, such as a head of state or government, minister, member of parliament, senior judge, senior military officer, ambassador, senior executive of a state-owned enterprise, senior political party official or senior manager of an international organisation. Family members and close associates of such a person are treated the same way.</p>
    <h2>Mark one</h2>
    <div class="opt"><span class="box"></span>I am <strong>not</strong> a PEP, nor a family member or close associate of one.</div>
    <div class="opt"><span class="box"></span>I am a PEP.</div>
    <div class="opt"><span class="box"></span>I am a family member or close associate of a PEP.</div>
    <h2>If you marked the second or third box, give the name, position, country, relationship and dates</h2>
    <div class="line"></div><div class="line"></div>
    <p>I will tell the company promptly if this changes.</p>

@elseif($type === 'decl_residence')
    <p>I declare that my current residential address is as follows.</p>
    <table>
        <tr><td class="k">Flat / villa number and building</td><td>&nbsp;</td></tr>
        <tr><td class="k">Street and area</td><td>&nbsp;</td></tr>
        <tr><td class="k">City / emirate</td><td>&nbsp;</td></tr>
        <tr><td class="k">Country</td><td>&nbsp;</td></tr>
        <tr><td class="k">P.O. Box / postal code</td><td>&nbsp;</td></tr>
        <tr><td class="k">Resident at this address since</td><td>&nbsp;</td></tr>
        <tr><td class="k">Mobile number</td><td>&nbsp;</td></tr>
        <tr><td class="k">Email address</td><td>&nbsp;</td></tr>
    </table>
    <p>I will tell the company if my address changes.</p>
@endif

<p>I declare that the information given above is true, complete and correct.</p>

<div class="sign">
    <table>
        @if(!$owner)
            <tr><td class="k">Name of authorised signatory</td><td></td></tr>
            <tr><td class="k">Position</td><td></td></tr>
        @else
            <tr><td class="k">Name</td><td>{{ $owner->shareholder_name }}</td></tr>
        @endif
        <tr><td class="k">Signature</td><td class="tall"></td></tr>
        <tr><td class="k">Date</td><td></td></tr>
        @if(!$owner)<tr><td class="k">Company stamp</td><td class="tall"></td></tr>@endif
    </table>
</div>
</body>
</html>
