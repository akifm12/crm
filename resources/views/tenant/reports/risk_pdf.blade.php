@php
    $answers   = $assessment['factors'] ?? [];
    $basis     = $assessment['basis'] ?? [];
    $automatic = ($assessment['source'] ?? null) === 'answers';
    $names     = [1 => 'Low', 2 => 'Medium', 3 => 'High'];
    $rating    = $client->risk_rating;
    $suggested = $assessment['suggested_rating'] ?? null;
    $reasons   = $assessment['minimum_reasons'] ?? [];
    $cdd       = ['simplified' => 'Simplified (SDD)', 'standard' => 'Standard (CDD)', 'enhanced' => 'Enhanced (EDD)'][$client->cdd_type] ?? '—';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Risk Assessment — {{ $client->displayName() }}</title>
<style>
@page { size: A4; margin: 11mm 12mm; }
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #1a1a1a; }
header { display: flex; justify-content: space-between; border-bottom: 2px solid #0e4d8a; padding-bottom: 8px; margin-bottom: 14px; }
h1 { font-size: 15pt; color: #0e4d8a; }
.meta { font-size: 8.5pt; color: #555; text-align: right; line-height: 1.5; }
h2 { font-size: 9.5pt; color: #0e4d8a; text-transform: uppercase; letter-spacing: .4px; margin: 8px 0 3px; break-after: avoid; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #d5dbe3; padding: 2.5px 8px; text-align: left; vertical-align: top; }
th { background: #eef2f7; font-size: 8.5pt; }
tr { break-inside: avoid; }
.summary td:nth-child(odd) { width: 22%; background: #f8fafc; color: #555; }
.summary td:nth-child(even) { width: 28%; font-weight: bold; }
.l1 { color: #15803d; } .l2 { color: #b45309; } .l3 { color: #b91c1c; }
.note { border: 1px solid #d5dbe3; padding: 8px 10px; white-space: pre-line; }
.sign { display: flex; gap: 30px; margin-top: 24px; break-inside: avoid; }
.sign div { flex: 1; border-top: 1px solid #333; padding-top: 6px; font-size: 8.5pt; line-height: 1.6; }
.signoff { break-inside: avoid; }
.signoff .sign { margin-top: 40px; }
footer { margin-top: 10px; font-size: 7.5pt; color: #777; text-align: center; }
</style>
</head>
<body>
<header>
    <div>
        <h1>Client Risk Assessment</h1>
        <div>{{ $tenant->name }}</div>
    </div>
    <div class="meta">
        KYC-{{ str_pad($client->id, 5, '0', STR_PAD_LEFT) }}<br>
        Generated {{ now()->format('d M Y, H:i') }}
    </div>
</header>

<table class="summary">
    <tr>
        <td>Client</td><td>{{ $client->displayName() }}</td>
        <td>Risk rating</td><td class="{{ ['low' => 'l1', 'medium' => 'l2', 'high' => 'l3'][$rating] ?? '' }}">{{ $rating ? strtoupper($rating) : 'NOT ASSESSED' }}</td>
    </tr>
    <tr>
        <td>{{ $client->client_type === 'individual' ? 'Passport no.' : 'Trade licence' }}</td>
        <td>{{ ($client->client_type === 'individual' ? $client->passport_number : $client->trade_license_no) ?: '—' }}</td>
        <td>Due diligence level</td><td>{{ $rating ? $cdd : '—' }}</td>
    </tr>
    <tr>
        <td>Assessed on</td><td>{{ $client->risk_assessed_at?->format('d M Y') ?? '—' }}</td>
        <td>Next review due</td><td>{{ $client->next_review_date?->format('d M Y') ?? '—' }}</td>
    </tr>
    <tr>
        <td>Assessed by</td><td>{{ $assessment['assessed_by'] ?? '—' }}</td>
        <td>Weighted score</td><td>{{ isset($assessment['overall_score']) ? number_format($assessment['overall_score'], 2) . ' out of 3.00' : '—' }}</td>
    </tr>
</table>

@if($automatic)
<p style="margin-top:8px;">Calculated automatically from the client's records: {{ $assessment['answered'] }} of {{ $assessment['applicable'] }} factors have information. Factors marked "Not provided" or similar are not scored.</p>
@endif
@if($rating && $suggested && $suggested !== $rating)
<p style="margin-top:8px;">The factors below calculate to <strong>{{ strtoupper($suggested) }}</strong>. The rating on file was set to <strong>{{ strtoupper($rating) }}</strong> by the assessor{{ !empty($assessment['override_reason']) ? ': ' . $assessment['override_reason'] : '.' }}</p>
@endif
@if($reasons)
<p style="margin-top:8px;">Minimum rating applied because of: {{ implode(', ', $reasons) }}.</p>
@endif

@if($answers)
    @foreach($sections as $section)
    <h2>{{ $section['title'] }} — weight {{ $section['weight'] }}@if(isset($assessment['category_scores'][$section['category']])), score {{ number_format($assessment['category_scores'][$section['category']], 2) }}@endif</h2>
    <table>
        <tr><th style="width:34%">Factor</th><th>Answer</th><th style="width:12%">Level</th></tr>
        @foreach($section['factors'] as [$key, $label, $options])
        @php $score = (int) ($answers[$key] ?? 0); @endphp
        <tr>
            <td>{{ $label }}</td>
            <td>{{ $options[$score] ?? ($basis[$key] ?? 'Not answered') }}@if($score && isset($basis[$key]))<br><span style="color:#666;font-size:8pt;">{{ $basis[$key] }}</span>@endif</td>
            <td class="l{{ $score }}"><strong>{{ $names[$score] ?? '—' }}</strong></td>
        </tr>
        @endforeach
    </table>
    @endforeach
@else
    <p style="margin-top:14px;">No factor-by-factor assessment has been recorded for this client.</p>
@endif

@if($client->risk_notes)
<h2>Risk notes and observations</h2>
<div class="note">{{ $client->risk_notes }}</div>
@endif

@if($combined)
<section class="signoff">
    <h2>Sign-off for the screening and risk assessment</h2>
    <p>One sign-off covering the screening reports and the risk assessment in this file.</p>
    <div class="sign">
        <div><strong>MLRO / Compliance Officer</strong><br>Name: {{ $tenant->mlro_name }}<br>Date:</div>
        <div><strong>Senior Management</strong><br>Name:<br>Date:</div>
    </div>
</section>
@else
<div class="sign">
    <div><strong>MLRO / Compliance Officer</strong><br>Name: {{ $tenant->mlro_name ?? '' }}<br>Date:</div>
    <div><strong>Senior Management</strong><br>Name:<br>Date:</div>
</div>
@endif

<footer>Confidential — for AML/CFT compliance purposes only.</footer>
</body>
</html>
