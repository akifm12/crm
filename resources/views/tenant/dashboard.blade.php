@extends('layouts.tenant')
@section('title', 'Dashboard — ' . $tenant->name)
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Overview of your compliance portfolio')

@section('content')

@php
$total = $stats['total'];
$riskPct = fn($n) => $total > 0 ? round($n / $total * 100) : 0;

$expiryBadge = function($date, bool $missingIsAlert = false) {
    if (!$date) return $missingIsAlert
        ? ['bg-orange-100 text-orange-700', 'Missing']
        : ['bg-gray-100 text-gray-400', '—'];
    $d = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
    if ($d->isPast())                return ['bg-red-100 text-red-700',    'Expired'];
    if ($d->diffInDays(now()) <= 30) return ['bg-amber-100 text-amber-700', $d->format('d M Y')];
    return                                  ['bg-green-100 text-green-700', $d->format('d M Y')];
};
@endphp

@if(\App\Support\ClientWorkflow::enabled($tenant))
    @include('tenant._start_here')
@endif

{{-- ── TOP STAT CARDS ──────────────────────────────────────────────────── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">

    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">Total clients</p>
        <p class="text-3xl font-bold text-gray-900">{{ $stats['total'] }}</p>
        <p class="text-xs text-gray-400 mt-1">
            <span class="text-green-600 font-semibold">{{ $stats['active'] }} active</span>
            @if($stats['pending']) · {{ $stats['pending'] }} pending @endif
        </p>
    </div>

    <div class="bg-white rounded-xl border {{ $stats['reviewOverdue'] > 0 ? 'border-red-200 bg-red-50' : 'border-gray-200' }} p-4">
        <p class="text-xs font-semibold {{ $stats['reviewOverdue'] > 0 ? 'text-red-500' : 'text-gray-400' }} uppercase tracking-wide mb-1">KYC Reviews</p>
        <p class="text-3xl font-bold text-gray-900">{{ $stats['reviewOverdue'] + $stats['reviewDueSoon'] }}</p>
        <p class="text-xs mt-1">
            @if($stats['reviewOverdue'] > 0)<span class="text-red-600 font-semibold">{{ $stats['reviewOverdue'] }} overdue</span>@endif
            @if($stats['reviewDueSoon'] > 0)<span class="text-amber-600"> {{ $stats['reviewDueSoon'] }} due soon</span>@endif
            @if(!$stats['reviewOverdue'] && !$stats['reviewDueSoon'])<span class="text-green-600">All up to date</span>@endif
        </p>
    </div>

    @php
    $totalMissing  = $stats['licenceMissing'] + $stats['ejariMissing'] + $stats['licenceNoFile'] + $stats['ejariNoFile'] + $stats['eidNoFile'] + $stats['passportNoFile'];
    $totalExpired  = $stats['licenceExpired'] + $stats['ejariExpired'] + $stats['eidExpired'] + $stats['passportExpired'] + $stats['docsExpired'];
    $totalExpiring = $stats['licenceExpiring'] + $stats['ejariExpiring'] + $stats['eidExpiring'] + $stats['passportExpiring'] + $stats['docsExpiring'];
    $totalIssues   = $totalMissing + $totalExpired;
    @endphp
    <div class="bg-white rounded-xl border {{ $totalIssues > 0 ? 'border-red-200 bg-red-50' : ($totalExpiring > 0 ? 'border-amber-200 bg-amber-50' : 'border-gray-200') }} p-4">
        <p class="text-xs font-semibold {{ $totalIssues > 0 ? 'text-red-500' : 'text-gray-400' }} uppercase tracking-wide mb-1">Doc issues</p>
        <p class="text-3xl font-bold text-gray-900">{{ $totalIssues }}</p>
        <p class="text-xs mt-1 space-x-1">
            @if($stats['licenceMissing'])<span class="text-orange-600 font-semibold">{{ $stats['licenceMissing'] }} licence missing</span>@endif
            @if($stats['licenceExpired'])<span class="text-red-600 font-semibold">{{ $stats['licenceExpired'] }} licence expired</span>@endif
            @if($stats['ejariMissing'])<span class="text-orange-600 font-semibold">{{ $stats['ejariMissing'] }} ejari missing</span>@endif
            @if($stats['ejariExpired'])<span class="text-red-600 font-semibold">{{ $stats['ejariExpired'] }} ejari expired</span>@endif
            @if($stats['eidExpired'])<span class="text-red-600 font-semibold">{{ $stats['eidExpired'] }} EID expired</span>@endif
            @if($stats['passportExpired'])<span class="text-red-600 font-semibold">{{ $stats['passportExpired'] }} passport expired</span>@endif
            @if($stats['licenceNoFile'])<span class="text-orange-600 font-semibold">{{ $stats['licenceNoFile'] }} licence file missing</span>@endif
            @if($stats['ejariNoFile'])<span class="text-orange-600 font-semibold">{{ $stats['ejariNoFile'] }} ejari file missing</span>@endif
            @if($stats['passportNoFile'])<span class="text-orange-600 font-semibold">{{ $stats['passportNoFile'] }} passport file(s) missing</span>@endif
            @if($stats['eidNoFile'])<span class="text-orange-600 font-semibold">{{ $stats['eidNoFile'] }} EID file(s) missing</span>@endif
            @if($stats['docsExpired'])<span class="text-red-600 font-semibold">{{ $stats['docsExpired'] }} docs expired</span>@endif
            @if($totalIssues === 0 && $totalExpiring > 0)<span class="text-amber-600">{{ $totalExpiring }} expiring soon</span>@endif
            @if($totalIssues === 0 && $totalExpiring === 0)<span class="text-green-600">All documents current</span>@endif
        </p>
    </div>

    <div class="bg-white rounded-xl border {{ $stats['screeningMatch'] > 0 ? 'border-red-200 bg-red-50' : 'border-gray-200' }} p-4">
        <p class="text-xs font-semibold {{ $stats['screeningMatch'] > 0 ? 'text-red-500' : 'text-gray-400' }} uppercase tracking-wide mb-1">Screening</p>
        <p class="text-3xl font-bold text-gray-900">{{ $stats['unscreened'] }}</p>
        <p class="text-xs mt-1">
            <span class="text-gray-400">not screened</span>
            @if($stats['screeningMatch'] > 0)
            · <span class="text-red-600 font-semibold">{{ $stats['screeningMatch'] }} match(es)</span>
            @endif
        </p>
    </div>

</div>

{{-- ── MONITORING ALERT BANNER ───────────────────────────────────────────── --}}
@if($stats['monitoringAlerts'] > 0)
<div class="mb-5 flex items-start gap-3 px-4 py-3 bg-red-50 border border-red-200 rounded-xl">
    <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
    </svg>
    <div class="flex-1">
        <p class="text-sm font-semibold text-red-800">
            {{ $stats['monitoringAlerts'] }} monitoring alert{{ $stats['monitoringAlerts'] > 1 ? 's' : '' }} require review
        </p>
        <p class="text-xs text-red-600 mt-0.5">
            Ongoing monitoring detected potential matches during automatic re-screening. Review required before proceeding.
        </p>
    </div>
    <a href="{{ route('tenant.screening', $tenant->slug) }}?source=monitoring&status=match"
       class="flex-shrink-0 text-xs font-semibold text-red-700 border border-red-300 rounded-lg px-3 py-1.5 hover:bg-red-100 transition">
        Review →
    </a>
</div>
@elseif($stats['monitoringActive'] > 0)
<div class="mb-5 flex items-center gap-3 px-4 py-2.5 bg-blue-50 border border-blue-100 rounded-xl">
    <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
    </svg>
    <p class="text-xs text-blue-700">
        <span class="font-semibold">{{ $stats['monitoringActive'] }} client{{ $stats['monitoringActive'] > 1 ? 's' : '' }}</span>
        under ongoing monitoring — all clear.
    </p>
</div>
@endif

<div>

{{-- ── RISK + TYPE + GOAML ──────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 {{ \App\Support\ClientWorkflow::enabled($tenant) ? 'lg:grid-cols-2' : 'lg:grid-cols-3' }} gap-4 mb-5">

    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Risk breakdown</h3>
        @if($stats['total'] > 0)
        <div class="space-y-2">
            @foreach([['High','riskHigh','bg-red-500','text-red-700'],['Medium','riskMedium','bg-amber-400','text-amber-700'],['Low','riskLow','bg-green-500','text-green-700'],['Unrated','riskUnrated','bg-gray-300','text-gray-500']] as [$label,$key,$bar,$tc])
            <div>
                <div class="flex items-center justify-between text-xs mb-1">
                    <span class="{{ $tc }} font-medium">{{ $label }}</span>
                    <span class="font-mono text-gray-600">{{ $stats[$key] }} <span class="text-gray-400">({{ $riskPct($stats[$key]) }}%)</span></span>
                </div>
                <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="{{ $bar }} h-full rounded-full" style="width:{{ $riskPct($stats[$key]) }}%"></div>
                </div>
            </div>
            @endforeach
        </div>
        @if($stats['edd'] > 0)<p class="text-xs text-purple-600 font-semibold mt-3">{{ $stats['edd'] }} on Enhanced Due Diligence</p>@endif
        @else
        <p class="text-sm text-gray-400 mt-2">No clients yet.</p>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Client types</h3>
        @php
        $typeLabels = $sector['client_types'] ?? ['corporate_local'=>'Local','corporate_import'=>'Import','corporate_export'=>'Export','individual'=>'Individual'];
        $typeColors = ['corporate_foreign'=>'bg-purple-500','corporate_local'=>'bg-blue-500','corporate_import'=>'bg-purple-500','corporate_export'=>'bg-amber-500','individual'=>'bg-gray-400'];
        @endphp
        @if($stats['total'] > 0)
        <div class="space-y-2">
            @foreach($typeLabels as $key => $label)
            @php $count = $stats['typeBreakdown'][$key] ?? 0; @endphp
            <div>
                <div class="flex items-center justify-between text-xs mb-1">
                    <span class="text-gray-600">{{ $label }}</span>
                    <span class="font-mono text-gray-600">{{ $count }}</span>
                </div>
                <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="{{ $typeColors[$key] }} h-full rounded-full" style="width:{{ $riskPct($count) }}%"></div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-sm text-gray-400 mt-2">No clients yet.</p>
        @endif
    </div>

    @unless(\App\Support\ClientWorkflow::enabled($tenant))
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide">goAML reports</h3>
            <a href="{{ route('tenant.goaml', $tenant->slug) }}" class="text-xs text-blue-600 hover:underline">View all</a>
        </div>
        <p class="text-3xl font-bold text-gray-900 mb-1">{{ $stats['goamlTotal'] }}</p>
        <p class="text-xs text-gray-400 mb-4"><span class="text-blue-600 font-semibold">{{ $stats['goamlMonth'] }}</span> this month</p>
        @if($recent_goaml->count())
        <div class="space-y-1.5">
            @foreach($recent_goaml as $rpt)
            <div class="flex items-center justify-between">
                <span class="text-xs text-gray-600 truncate max-w-32">{{ $rpt->client_name }}</span>
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-bold px-1.5 py-0.5 rounded {{ $rpt->reportTypeBadgeColor() }}">{{ $rpt->report_type }}</span>
                    <span class="text-xs text-gray-400">{{ $rpt->created_at->format('d M') }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-xs text-gray-400">No reports filed yet.</p>
        @endif
    </div>
    @endunless
</div>

{{-- ── EXPIRY MONITORING ────────────────────────────────────────────────── --}}
<h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Expiry monitoring <span class="normal-case font-normal">(next 60 days)</span></h3>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">

    {{-- Trade licences --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-3 py-2 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-semibold text-gray-600">Trade licences</h2>
            <a href="{{ route('tenant.expiry', $tenant->slug) }}?tab=licence" class="text-xs text-blue-500 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($expiry_alerts as $client)
            @php [$cls, $label] = $expiryBadge($client->trade_license_expiry, true); @endphp
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $client->id]) }}"
               class="flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 transition">
                <p class="text-xs font-medium text-gray-800 truncate mr-2">{{ $client->displayName() }}</p>
                <span class="flex items-center gap-1 flex-shrink-0">@if(in_array($client->id, $licenceNoFileIds))<span class="text-xs font-semibold px-1.5 py-0.5 rounded-full bg-red-100 text-red-700">No file</span>@endif<span class="text-xs font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $cls }}">{{ $label }}</span></span>
            </a>
            @empty
            <div class="px-3 py-4 text-center">
                <span class="text-xs font-semibold bg-green-100 text-green-700 px-2 py-0.5 rounded-full">✓ All current</span>
            </div>
            @endforelse
        </div>
    </div>

    @unless(\App\Support\ClientWorkflow::enabled($tenant))
    {{-- Ejari --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-3 py-2 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-semibold text-gray-600">Ejari</h2>
            <a href="{{ route('tenant.expiry', $tenant->slug) }}?tab=ejari" class="text-xs text-blue-500 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($ejari_alerts as $client)
            @php [$cls, $label] = $expiryBadge($client->ejari_expiry, true); @endphp
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $client->id]) }}"
               class="flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 transition">
                <p class="text-xs font-medium text-gray-800 truncate mr-2">{{ $client->displayName() }}</p>
                <span class="flex items-center gap-1 flex-shrink-0">@if(in_array($client->id, $ejariNoFileIds))<span class="text-xs font-semibold px-1.5 py-0.5 rounded-full bg-red-100 text-red-700">No file</span>@endif<span class="text-xs font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $cls }}">{{ $label }}</span></span>
            </a>
            @empty
            <div class="px-3 py-4 text-center">
                <span class="text-xs font-semibold bg-green-100 text-green-700 px-2 py-0.5 rounded-full">✓ All current</span>
            </div>
            @endforelse
        </div>
    </div>
    @endunless

    {{-- Shareholder EIDs --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-3 py-2 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-semibold text-gray-600">Shareholder EIDs</h2>
            <a href="{{ route('tenant.expiry', $tenant->slug) }}?tab=eid" class="text-xs text-blue-500 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-gray-100">
            @foreach($eid_doc_gaps as $gap)
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $gap['client']->id]) }}"
               class="flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 transition">
                <div class="min-w-0 mr-2">
                    <p class="text-xs font-medium text-gray-800 truncate">{{ $gap['client']->displayName() }}</p>
                    <p class="text-xs text-gray-400 truncate">{{ $gap['uploaded'] }} of {{ $gap['expected'] }} EID files uploaded</p>
                </div>
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 bg-red-100 text-red-700">No file</span>
            </a>
            @endforeach
            @forelse($eid_alerts as $sh)
            @php [$cls, $label] = $expiryBadge($sh->eid_expiry); @endphp
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $sh->bullion_client_id]) }}"
               class="flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 transition">
                <div class="min-w-0 mr-2">
                    <p class="text-xs font-medium text-gray-800 truncate">{{ $sh->name }}</p>
                    <p class="text-xs text-gray-400 truncate">{{ $sh->client?->displayName() }}</p>
                </div>
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $cls }}">{{ $label }}</span>
            </a>
            @empty
            @if(!$has_shareholders)
            <div class="px-3 py-4 text-center"><span class="text-xs font-semibold bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">No shareholders on file</span></div>
            @elseif(count($eid_doc_gaps) === 0)
            <div class="px-3 py-4 text-center"><span class="text-xs font-semibold bg-green-100 text-green-700 px-2 py-0.5 rounded-full">&#10003; All current</span></div>
            @endif
            @endforelse
        </div>
    </div>

    {{-- Shareholder passports --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-3 py-2 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-semibold text-gray-600">Shareholder passports</h2>
            <a href="{{ route('tenant.expiry', $tenant->slug) }}?tab=passport" class="text-xs text-blue-500 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-gray-100">
            @foreach($passport_doc_gaps as $gap)
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $gap['client']->id]) }}"
               class="flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 transition">
                <div class="min-w-0 mr-2">
                    <p class="text-xs font-medium text-gray-800 truncate">{{ $gap['client']->displayName() }}</p>
                    <p class="text-xs text-gray-400 truncate">{{ $gap['uploaded'] }} of {{ $gap['expected'] }} passport files uploaded</p>
                </div>
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 bg-red-100 text-red-700">No file</span>
            </a>
            @endforeach
            @forelse($passport_alerts as $sh)
            @php [$cls, $label] = $expiryBadge($sh->passport_expiry); @endphp
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $sh->bullion_client_id]) }}"
               class="flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 transition">
                <div class="min-w-0 mr-2">
                    <p class="text-xs font-medium text-gray-800 truncate">{{ $sh->name }}</p>
                    <p class="text-xs text-gray-400 truncate">{{ $sh->client?->displayName() }}</p>
                </div>
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $cls }}">{{ $label }}</span>
            </a>
            @empty
            @if(!$has_shareholders)
            <div class="px-3 py-4 text-center"><span class="text-xs font-semibold bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">No shareholders on file</span></div>
            @elseif(count($passport_doc_gaps) === 0)
            <div class="px-3 py-4 text-center"><span class="text-xs font-semibold bg-green-100 text-green-700 px-2 py-0.5 rounded-full">&#10003; All current</span></div>
            @endif
            @endforelse
        </div>
    </div>
</div>

{{-- ── KYC REVIEWS + CLIENT DOCS + RECENTLY ADDED ──────────────────────── --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- KYC reviews due --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-700">KYC reviews due</h2>
            <span class="text-xs text-gray-400">Next 30 days</span>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($review_alerts as $client)
            @php [$cls, $label] = $expiryBadge($client->next_review_date); @endphp
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $client->id]) }}"
               class="flex items-center justify-between px-4 py-3 hover:bg-gray-50 transition">
                <div class="min-w-0 mr-2">
                    <p class="text-sm font-medium text-gray-800 truncate">{{ $client->displayName() }}</p>
                    <span class="inline-block text-xs px-1.5 py-0.5 rounded {{ $client->riskBadgeColor() }}">{{ ucfirst($client->risk_rating ?? 'unrated') }}</span>
                </div>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full flex-shrink-0 {{ $cls }}">{{ $label }}</span>
            </a>
            @empty
            <div class="px-4 py-6 text-center">
                <span class="text-xs font-semibold bg-green-100 text-green-700 px-2 py-1 rounded-full">✓ No reviews due</span>
            </div>
            @endforelse
        </div>
    </div>

    {{-- Client documents --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-700">Client documents</h2>
            <span class="text-xs text-gray-400">Next 30 days</span>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($doc_alerts as $doc)
            @php [$cls, $label] = $expiryBadge($doc->expiry_date); @endphp
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $doc->bullion_client_id]) }}"
               class="flex items-center justify-between px-4 py-3 hover:bg-gray-50 transition">
                <div class="min-w-0 mr-2">
                    <p class="text-sm font-medium text-gray-800 truncate">{{ $doc->client?->displayName() ?? '—' }}</p>
                    <p class="text-xs text-gray-400 truncate">{{ $doc->document_label }}</p>
                </div>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full flex-shrink-0 {{ $cls }}">{{ $label }}</span>
            </a>
            @empty
            <div class="px-4 py-6 text-center">
                <span class="text-xs font-semibold bg-green-100 text-green-700 px-2 py-1 rounded-full">✓ All current</span>
            </div>
            @endforelse
        </div>
    </div>

    {{-- Recently added --}}
    <div class="bg-white rounded-xl border border-gray-200">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-700">Recently added</h2>
            <a href="{{ route('tenant.clients.index', $tenant->slug) }}" class="text-xs text-blue-600 hover:underline">All</a>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($recent as $client)
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $client->id]) }}"
               class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 transition">
                <div class="w-7 h-7 rounded-full bg-blue-100 flex items-center justify-center text-xs font-bold text-blue-700 flex-shrink-0">
                    {{ strtoupper(substr($client->displayName(), 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800 truncate">{{ $client->displayName() }}</p>
                    <p class="text-xs text-gray-400">{{ $client->created_at->diffForHumans() }}</p>
                </div>
                <span class="text-xs px-1.5 py-0.5 rounded-full {{ $client->statusBadgeColor() }} flex-shrink-0">
                    {{ ucfirst($client->status) }}
                </span>
            </a>
            @empty
            <div class="px-4 py-8 text-center">
                <p class="text-gray-400 text-sm mb-2">No clients yet</p>
                <a href="{{ route('tenant.clients.create', $tenant->slug) }}" class="text-sm text-blue-600 hover:underline">Add your first client</a>
            </div>
            @endforelse
        </div>
    </div>
</div>

@endsection
