@extends('layouts.tenant')

@php
$typeLabels   = $sector['client_types'];
$isCorporate  = $client->client_type !== 'individual';
$countryName = fn($code) => $code ? (\App\Models\Country::find($code)?->country_name ?? $code) : '—';
@endphp

@section('title', $client->displayName() . ' — ' . $tenant->name)
@section('page-title', $client->displayName())
@section('page-subtitle', ($typeLabels[$client->client_type] ?? ucfirst($client->client_type)) . ' · Added ' . ($client->created_at ? $client->created_at->format('d M Y') : '—'))

@section('content')

{{-- ── HEADER CARD ──────────────────────────────────────────────────────────── --}}
<div class="bg-white rounded-xl border border-gray-200 p-5 mb-5">
    <div class="flex flex-wrap items-start justify-between gap-4">

        {{-- Identity --}}
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-xl bg-blue-100 flex items-center justify-center text-xl font-bold text-blue-700 flex-shrink-0">
                {{ strtoupper(substr($client->displayName(), 0, 1)) }}
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900">{{ $client->displayName() }}</h2>
                @if($isCorporate)
                    <p class="text-sm text-gray-500">{{ $client->trade_license_no ?? 'No licence on file' }}
                        @if($client->legal_form) · {{ $client->legal_form }} @endif
                    </p>
                @else
                    <p class="text-sm text-gray-500">{{ $client->nationality ?? '' }}
                        @if($client->dob) · DOB {{ $client->dob->format('d M Y') }} @endif
                    </p>
                @endif
                <p class="text-xs text-gray-400 mt-0.5">{{ $client->email ?? '' }} {{ $client->phone ? '· '.$client->phone : '' }}</p>
            </div>
        </div>

        {{-- Badges + status update --}}
        <div class="flex flex-wrap gap-2 items-center">
            {{-- Type badge --}}
            @php
                $typeColor = ['corporate_local'=>'bg-blue-100 text-blue-700','corporate_import'=>'bg-purple-100 text-purple-700','corporate_export'=>'bg-amber-100 text-amber-700','individual'=>'bg-gray-100 text-gray-600'];
            @endphp
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $typeColor[$client->client_type] ?? 'bg-gray-100 text-gray-500' }}">
                {{ $typeLabels[$client->client_type] ?? $client->client_type }}
            </span>

            {{-- Status update --}}
            <form method="POST" action="{{ route('tenant.clients.status', [$tenant->slug, $client->id]) }}" class="flex items-center gap-2">
                @csrf @method('PATCH')
                <select name="status" class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-blue-500 bg-white">
                    @php
                        // Workflow portals approve through the progress bar, not this list
                        $statusOptions = ['active'=>'Active','pending'=>'Pending','inactive'=>'Inactive','suspended'=>'Suspended'];
                        if (\App\Support\ClientWorkflow::enabled($tenant) && $client->status !== 'active') unset($statusOptions['active']);
                    @endphp
                    @foreach($statusOptions as $v=>$l)
                    <option value="{{ $v }}" {{ $client->status===$v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 text-xs font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">Update</button>
            </form>

            @if($client->risk_rating)
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold {{ $client->riskBadgeColor() }}">
                {{ ucfirst($client->risk_rating) }} risk
            </span>
            @endif
            @if($client->cdd_type === 'enhanced')
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-purple-100 text-purple-700">EDD</span>
            @endif
            @if($client->isThirdPartyKyc())
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-700"
                  title="Identity verified by {{ $client->kyc_source_platform }} — ref: {{ $client->kyc_source_reference }}">
                Third-party KYC · {{ $client->kyc_source_platform }}
            </span>
            @endif
            @php $screenColors = ['clear'=>'bg-green-100 text-green-700','match'=>'bg-red-100 text-red-700','pending'=>'bg-amber-100 text-amber-700','not_screened'=>'bg-gray-100 text-gray-500']; @endphp
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold {{ $screenColors[$client->screening_status] ?? 'bg-gray-100 text-gray-500' }}">
                {{ ucfirst(str_replace('_', ' ', $client->screening_status)) }}
            </span>

            <a href="{{ route('tenant.clients.edit', [$tenant->slug, $client->id]) }}"
               class="ml-2 flex items-center gap-1.5 px-4 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Edit
            </a>
            <div x-data="{ open: false }">
                <button type="button" @click="open = true"
                        class="flex items-center gap-1.5 px-4 py-1.5 text-sm font-medium text-red-500 border border-red-200 rounded-lg hover:bg-red-50 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12"/></svg>
                    Archive
                </button>
                <div x-show="open" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="open = false" @keydown.escape.window="open = false">
                    <form method="POST" action="{{ route('tenant.clients.destroy', [$tenant->slug, $client->id]) }}" class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-3">
                        @csrf @method('DELETE')
                        <h3 class="text-sm font-semibold text-gray-800">Archive {{ $client->displayName() }}?</h3>
                        <p class="text-xs text-gray-500">This removes them from your client list. The record is retained for regulatory purposes.</p>
                        <label class="block text-xs font-medium text-gray-600">Reason for archiving <span class="text-red-500">*</span></label>
                        <textarea name="archive_reason" rows="3" required minlength="3" maxlength="1000"
                                  placeholder="e.g. Relationship ended, account closed, duplicate record"
                                  class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg"></textarea>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="open = false" class="px-3 py-2 text-sm text-gray-600">Cancel</button>
                            <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">Archive client</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Alert banners --}}
    @if($client->isLicenseExpired())
    <div class="mt-4 flex items-center gap-2 p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Trade licence expired on {{ $client->trade_license_expiry?->format('d M Y') ?? '—' }}. Renewal required.
    </div>
    @elseif($client->isLicenseExpiringSoon())
    <div class="mt-4 flex items-center gap-2 p-3 bg-orange-50 border border-orange-200 rounded-lg text-sm text-orange-700">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Trade licence expiring on {{ $client->trade_license_expiry?->format('d M Y') ?? '—' }}.
    </div>
    @endif
    @unless(\App\Support\ClientWorkflow::enabled($tenant))
    @if($client->isEjariExpired())
    <div class="mt-2 flex items-center gap-2 p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Ejari expired on {{ $client->ejari_expiry?->format('d M Y') ?? '—' }}. Renewal required.
    </div>
    @elseif($client->isEjariExpiringSoon())
    <div class="mt-2 flex items-center gap-2 p-3 bg-orange-50 border border-orange-200 rounded-lg text-sm text-orange-700">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Ejari expiring on {{ $client->ejari_expiry?->format('d M Y') ?? '—' }}.
    </div>
    @endif
    @endunless
    @if($client->isReviewDue())
    <div class="mt-2 flex items-center gap-2 p-3 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-700">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        KYC review {{ $client->next_review_date?->isPast() ? 'was due on' : 'due' }} {{ $client->next_review_date?->format('d M Y') ?? '—' }}.
    </div>
    @endif
    @if($client->client_type === 'individual')
        @if($client->isPassportExpired())
        <div class="mt-2 flex items-center gap-2 p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            Passport expired on {{ $client->passport_expiry?->format('d M Y') ?? '—' }}. Updated copy required.
        </div>
        @elseif($client->isPassportExpiringSoon())
        <div class="mt-2 flex items-center gap-2 p-3 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-700">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            Passport expiring on {{ $client->passport_expiry?->format('d M Y') ?? '—' }}.
        </div>
        @endif
    @endif
</div>

@if(\App\Support\ClientWorkflow::enabled($tenant))
    @include('tenant.clients._workflow')
@endif

{{-- ── TABS ─────────────────────────────────────────────────────────────────── --}}
<div x-data="{ tab: new URLSearchParams(window.location.search).get('tab') || 'overview' }">

    <div class="flex items-center gap-1 bg-white rounded-xl border border-gray-200 p-1 mb-5 overflow-x-auto">
        @foreach([
            ['overview',     'Overview'],
            ['profile',      'Profile'],
            ['transactions', 'Transactions ('.($client->transactions->count()).')'],
            ['documents',    'Documents ('.$documents->count().')'],
            ['screening',    'Screening'],
            ['risk',         'Risk & CDD'],
            ['undertaking',  'Undertaking'],
            ['declarations', 'Declarations'],
        ] as [$key, $label])
        <button type="button" @click="tab='{{ $key }}'"
                :class="tab==='{{ $key }}' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-all whitespace-nowrap flex-shrink-0">
            {{ $label }}
        </button>
        @endforeach

        <div class="flex-1"></div>

        {{-- Action links in tab bar --}}
        <a href="{{ route('tenant.clients.assessment.pdf', [$tenant->slug, $client->id]) }}"
           x-data="{ busy: false }" @click="busy = true; setTimeout(() => busy = false, 20000)"
           title="Screening reports and risk assessment in one PDF, with MLRO and senior management sign-off"
           class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition whitespace-nowrap flex-shrink-0">
            <span x-text="busy ? 'Preparing…' : 'Screening + Risk PDF'">Screening + Risk PDF</span>
        </a>
        <a href="{{ route('tenant.clients.kyc.pdf', [$tenant->slug, $client->id]) }}"
           class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-indigo-700 border border-indigo-200 rounded-lg hover:bg-indigo-50 transition whitespace-nowrap flex-shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            KYC PDF
        </a>
        <a href="{{ route('tenant.clients.kyc.docx', [$tenant->slug, $client->id]) }}"
           class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-blue-800 border border-blue-300 rounded-lg hover:bg-blue-50 transition whitespace-nowrap flex-shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            KYC Word
        </a>
        <a href="{{ route('tenant.goaml.create', $tenant->slug) }}?client={{ $client->id }}"
           class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition whitespace-nowrap flex-shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            {{ \App\Support\ClientWorkflow::enabled($tenant) ? 'File STR / SAR' : 'File DPMSR' }}
        </a>
    </div>

    {{-- ── OVERVIEW ──────────────────────────────────────────────────────────── --}}
    <div x-show="tab==='overview'">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

            <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-700">Key details</h3>
                </div>
                <div class="p-5">
                    <dl class="grid grid-cols-2 gap-4">
                        @if($isCorporate)
                            @foreach([
                                ['Company name',     $client->company_name],
                                ['Trade licence',    $client->trade_license_no],
                                ['Licence issue',    $client->trade_license_issue?->format('d M Y')],
                                ['Licence expiry',   $client->trade_license_expiry?->format('d M Y')],
                                ['Legal form',       $client->legal_form],
                                ['Country',          $countryName($client->country_of_incorporation)],
                                ['Business activity',$client->business_activity],
                                ['TRN',              $client->trn_number],
                                ...(\App\Support\ClientWorkflow::enabled($tenant) ? [] : [['Ejari', $client->ejari_number], ['Ejari expiry', $client->ejari_expiry?->format('d M Y')]]),
                                ['Email',            $client->email],
                                ['Phone',            $client->phone],
                                ['Website',          $client->website],
                            ] as [$k,$v])
                            <div><dt class="text-xs font-medium text-gray-400">{{ $k }}</dt><dd class="text-sm text-gray-800 mt-0.5">{{ $v ?? '—' }}</dd></div>
                            @endforeach
                        @else
                            @foreach([
                                ['Full name',        $client->full_name],
                                ['Arabic name',      $client->name_arabic],
                                ['Nationality',      $countryName($client->nationality)],
                                ['Date of birth',    $client->dob?->format('d M Y')],
                                ['Passport no.',     $client->passport_number],
                                ['Passport expiry',  $client->passport_expiry?->format('d M Y')],
                                ['Emirates ID',      $client->eid_number],
                                ['EID expiry',       $client->eid_expiry?->format('d M Y')],
                                ['Occupation',       $client->occupation],
                                ['Employer',         $client->employer_name],
                                ['Email',            $client->email],
                                ['Phone',            $client->phone],
                            ] as [$k,$v])
                            <div><dt class="text-xs font-medium text-gray-400">{{ $k }}</dt><dd class="text-sm text-gray-800 mt-0.5">{{ $v ?? '—' }}</dd></div>
                            @endforeach
                        @endif
                    </dl>
                    @if($client->registered_address)
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <dt class="text-xs font-medium text-gray-400 mb-1">Registered address</dt>
                        <dd class="text-sm text-gray-800">{{ $client->registered_address }}</dd>
                    </div>
                    @endif
                </div>
            </div>

            <div class="space-y-4">
                {{-- Compliance snapshot --}}
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Compliance snapshot</h3>
                    <div class="space-y-2.5">
                        @foreach([
                            ['Risk rating',  ucfirst($client->risk_rating ?? 'Unrated'),  $client->risk_rating ? $client->riskBadgeColor() : 'bg-gray-100 text-gray-500'],
                            ['CDD type',     ucfirst($client->cdd_type ?? '—'),            'bg-gray-100 text-gray-600'],
                            ['Screening',    ucfirst(str_replace('_',' ',$client->screening_status)), $screenColors[$client->screening_status] ?? 'bg-gray-100 text-gray-500'],
                            ['Next review',  $client->next_review_date?->format('d M Y') ?? 'Not set', $client->isReviewDue() ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600'],
                            ['Declarations', $client->allDeclarationsSigned() ? 'All complete' : 'Incomplete', $client->allDeclarationsSigned() ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'],
                            ['Master decl.', $client->decl_master_signed ? 'Signed' : 'Pending', $client->decl_master_signed ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'],
                        ] as [$label, $value, $cls])
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-gray-500">{{ $label }}</span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $cls }}">{{ $value }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Documents --}}
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-1">Documents</h3>
                    <p class="text-2xl font-bold text-gray-900">{{ $documents->count() }}</p>
                    <p class="text-xs text-gray-400">files on record</p>
                    @if($documents->filter(fn($d) => $d->isExpired())->count() > 0)
                    <p class="text-xs text-red-600 mt-1 font-semibold">{{ $documents->filter(fn($d) => $d->isExpired())->count() }} expired</p>
                    @endif
                </div>

                {{-- Meta --}}
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-1">Added by</h3>
                    <p class="text-sm text-gray-800">{{ $client->creator?->name ?? '—' }}</p>
                    <p class="text-xs text-gray-400">{{ $client->created_at?->format('d M Y, H:i') ?? '—' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PROFILE ───────────────────────────────────────────────────────────── --}}
    <div x-show="tab==='profile'" x-cloak>
        <div class="space-y-5">

            @if($isCorporate && ($client->signatories ?? collect())->count())
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-sm font-semibold text-gray-700">Authorised signatories</h3></div>
                <div class="divide-y divide-gray-100">
                    @foreach($client->signatories as $sig)
                    <div class="px-5 py-3 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-sm">
                        <div><span class="text-xs text-gray-400 block">Name</span>{{ $sig->full_name }}</div>
                        <div><span class="text-xs text-gray-400 block">Position</span>{{ $sig->position ?? '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">Nationality</span>{{ $countryName($sig->nationality) }}</div>
                        <div><span class="text-xs text-gray-400 block">Date of birth</span>
                            {{ $sig->dob ? $sig->dob->format('d M Y') : '—' }}
                        </div>
                        <div><span class="text-xs text-gray-400 block">Passport</span>{{ $sig->passport_number ?? '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">Passport expiry</span>
                            @if($sig->passport_expiry)
                                <span class="{{ $sig->passport_expiry->isPast() ? 'text-red-600 font-semibold' : '' }}">
                                    {{ $sig->passport_expiry?->format('d M Y') ?? '—' }}
                                </span>
                            @else —
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($isCorporate && ($client->shareholders ?? collect())->count())
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-sm font-semibold text-gray-700">Shareholders</h3></div>
                <div class="divide-y divide-gray-100">
                    @foreach($client->shareholders as $sh)
                    <div class="px-5 py-3 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-sm">
                        <div><span class="text-xs text-gray-400 block">Name</span>{{ $sh->name }}</div>
                        <div><span class="text-xs text-gray-400 block">Type</span>{{ ucfirst($sh->shareholder_type) }}</div>
                        <div><span class="text-xs text-gray-400 block">Nationality</span>{{ $countryName($sh->nationality) }}</div>
                        <div><span class="text-xs text-gray-400 block">Date of birth</span>
                            {{ $sh->dob ? $sh->dob->format('d M Y') : '—' }}
                        </div>
                        <div><span class="text-xs text-gray-400 block">Passport no.</span>{{ $sh->passport_number ?? '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">Passport expiry</span>
                            @if($sh->passport_expiry)
                                @php $pExp = $sh->passport_expiry; @endphp
                                <span class="@if($pExp->isPast()) text-red-600 font-semibold @elseif($pExp->diffInDays(now()) <= 90) text-amber-600 font-medium @endif">
                                    {{ $pExp->format('d M Y') }}
                                    @if($pExp->isPast()) <span class="text-xs">(Expired)</span>
                                    @elseif($pExp->diffInDays(now()) <= 90) <span class="text-xs">({{ $pExp->diffInDays(now()) }}d)</span>
                                    @endif
                                </span>
                            @else —
                            @endif
                        </div>
                        <div><span class="text-xs text-gray-400 block">Ownership</span>{{ $sh->ownership_percentage ? $sh->ownership_percentage.'%' : '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">UBO</span>
                            @if($sh->is_ubo)<span class="text-xs bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded font-medium">Yes</span>@else <span class="text-gray-400">No</span>@endif
                        </div>
                    </div>
                    @if($sh->is_resident)
                    <div class="px-5 pb-3 grid grid-cols-3 gap-3 text-sm bg-green-50/50">
                        <div><span class="text-xs text-gray-400 block">UAE resident</span><span class="text-xs bg-green-100 text-green-700 px-1.5 py-0.5 rounded font-medium">Yes</span></div>
                        <div><span class="text-xs text-gray-400 block">Emirates ID</span>{{ $sh->eid_number ?? '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">EID expiry</span>
                            @if($sh->eid_expiry)
                            <span class="{{ $sh->eid_expiry?->isPast() ? 'text-red-600 font-semibold' : '' }}">{{ $sh->eid_expiry?->format('d M Y') ?? '—' }}</span>
                            @else —
                            @endif
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            @if(($client->ubos ?? collect())->count())
            <div class="bg-white rounded-xl border border-amber-200">
                <div class="px-5 py-4 border-b border-amber-100 bg-amber-50 rounded-t-xl">
                    <h3 class="text-sm font-semibold text-amber-800">Ultimate Beneficial Owners (UBOs)</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    @foreach($client->ubos as $ubo)
                    <div class="px-5 py-3 grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                        <div><span class="text-xs text-gray-400 block">Name</span>{{ $ubo->full_name }}</div>
                        <div><span class="text-xs text-gray-400 block">Nationality</span>{{ $ubo->nationality ?? '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">Ownership</span>{{ $ubo->ownership_percentage ? $ubo->ownership_percentage.'%' : '—' }}</div>
                        <div><span class="text-xs text-gray-400 block">PEP</span>
                            @if($ubo->pep_status ?? false)<span class="text-xs bg-red-100 text-red-700 px-1.5 py-0.5 rounded font-medium">PEP</span>@else <span class="text-gray-400">No</span>@endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Sector extra fields --}}
            @if(!empty($sector['extra_fields']) && !empty($client->extra_data))
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-sm font-semibold text-gray-700">{{ $sector['label'] }} details</h3></div>
                <div class="p-5 grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    @foreach($sector['extra_fields'] as $fieldKey => $fieldConfig)
                    @php $val = $client->extra_data[$fieldKey] ?? null; @endphp
                    @if($val)
                    <div>
                        <span class="text-xs text-gray-400 block">{{ $fieldConfig['label'] }}</span>
                        @if($fieldConfig['type'] === 'select')
                        {{ $fieldConfig['options'][$val] ?? $val }}
                        @elseif($fieldKey === 'property_value')
                        AED {{ number_format($val) }}
                        @else
                        {{ $val }}
                        @endif
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            {{-- AML/CDD --}}
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-sm font-semibold text-gray-700">AML / CDD details</h3></div>
                <div class="p-5 grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    @php
                        $sof = is_array($client->source_of_funds) ? $client->source_of_funds : (json_decode($client->source_of_funds, true) ?? []);
                        $sow = is_array($client->source_of_wealth) ? $client->source_of_wealth : (json_decode($client->source_of_wealth, true) ?? []);
                    @endphp
                    <div><span class="text-xs text-gray-400 block">Source of funds</span>
                        {{ $sof ? implode(', ', array_map(fn($s) => ucfirst(str_replace('_',' ',$s)), $sof)) : '—' }}
                    </div>
                    <div><span class="text-xs text-gray-400 block">Source of wealth</span>
                        {{ $sow ? implode(', ', array_map(fn($s) => ucfirst(str_replace('_',' ',$s)), $sow)) : '—' }}
                    </div>
                    <div><span class="text-xs text-gray-400 block">Purpose of relationship</span>{{ $client->purpose_of_relationship ?? '—' }}</div>
                    <div><span class="text-xs text-gray-400 block">Expected monthly volume</span>{{ $client->expected_monthly_volume ? 'AED '.number_format($client->expected_monthly_volume) : '—' }}</div>
                    <div><span class="text-xs text-gray-400 block">Transaction frequency</span>{{ $client->expected_monthly_frequency ?? '—' }}</div>
                    <div><span class="text-xs text-gray-400 block">Countries involved</span>
                        {{ $client->countries_involved ? implode(', ', $client->countries_involved) : '—' }}
                    </div>
                    @if($client->pep_status)
                    <div class="col-span-full">
                        <span class="text-xs text-gray-400 block">PEP details</span>
                        <span class="text-sm text-red-700">{{ $client->pep_details ?? 'PEP confirmed' }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── TRANSACTIONS ──────────────────────────────────────────────────── --}}
    <div x-show="tab==='transactions'" x-cloak>
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-700">Transaction history</h3>
                    @if($client->transactions->count())
                    <p class="text-xs text-gray-400 mt-0.5">
                        {{ $client->transactions->count() }} visits ·
                        Total: AED {{ number_format($client->transactions->sum('invoice_amount'), 2) }}
                    </p>
                    @endif
                </div>
                @if($tenant->hasModule('bullion_accounting') || $tenant->hasModule('general_accounting') || $tenant->hasModule('real_estate_accounting'))
                <a href="{{ route('tenant.accounting.reports.client-statement', $tenant->slug) }}?client_id={{ $client->id }}"
                   class="px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 whitespace-nowrap">
                    View statement
                </a>
                @endif
                @if($tenant->hasModule('bullion_accounting'))
                <a href="{{ route('tenant.accounting.invoices.create', $tenant->slug) }}?client_id={{ $client->id }}"
                   class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 whitespace-nowrap">
                    + New invoice
                </a>
                @endif
            </div>

            {{-- Add transaction form — only for tenants without the accounting module, where
                 this is the only way to log a transaction for AML/goAML purposes. Tenants
                 with accounting enabled get transactions automatically from real invoices. --}}
            @unless($tenant->hasModule('bullion_accounting'))
            <div class="px-5 py-4 bg-gray-50 border-b border-gray-100">
                <p class="text-xs font-semibold text-gray-500 mb-3">Add transaction</p>
                <form method="POST" action="{{ route('tenant.clients.transactions.store', [$tenant->slug, $client->id]) }}"
                      class="grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Date <span class="text-red-500">*</span></label>
                        <input type="date" name="visit_date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Invoice #</label>
                        <input type="text" name="invoice_number"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Amount (AED)</label>
                        <input type="number" step="0.01" name="invoice_amount"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Type</label>
                        <select name="transaction_type"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">— Select —</option>
                            @foreach($sector['transaction_types'] ?? ['buy'=>'Buy','sell'=>'Sell','exchange'=>'Exchange','other'=>'Other'] as $ttKey => $ttLabel)
                            <option value="{{ $ttKey }}">{{ $ttLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    @unless(\App\Support\ClientWorkflow::enabled($tenant))
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Mode of payment <span class="text-red-500">*</span></label>
                        <select name="payment_method" required
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">— Select —</option>
                            @foreach(\App\Models\ClientTransaction::PAYMENT_METHODS as $pmKey => $pmLabel)
                            <option value="{{ $pmKey }}" @selected(old('payment_method') === $pmKey)>{{ $pmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endunless
                    <div>
                        <button type="submit"
                                class="w-full py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                            Add
                        </button>
                    </div>
                    <div class="col-span-2 md:col-span-6">
                        <input type="text" name="notes" placeholder="Notes (optional)"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </form>
            </div>
            @endunless

            {{-- Transaction list --}}
            @if($client->transactions->count())
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Invoice #</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Type</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Payment</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Amount (AED)</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Notes</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($client->transactions as $txn)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3 text-gray-800">{{ $txn->visit_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3 font-mono text-gray-600">{{ $txn->invoice_number ?? '—' }}</td>
                            <td class="px-5 py-3">
                                @if($txn->transaction_type)
                                <span class="text-xs px-2 py-0.5 rounded-full
                                    {{ $txn->transaction_type === 'buy' ? 'bg-green-100 text-green-700' : ($txn->transaction_type === 'sell' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600') }}">
                                    {{ ucfirst($txn->transaction_type) }}
                                </span>
                                @else —
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-600 text-xs whitespace-nowrap">{{ $txn->paymentLabel() ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-gray-800">
                                {{ $txn->invoice_amount ? 'AED '.number_format($txn->invoice_amount, 2) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-500 text-xs">{{ $txn->notes ?? '' }}</td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    @if($txn->needsDpmsr() && ! \App\Support\ClientWorkflow::enabled($tenant))
                                    <a href="{{ route('tenant.goaml.create', $tenant->slug) }}?client={{ $client->id }}&invoice={{ urlencode($txn->invoice_number ?? '') }}&amount={{ $txn->invoice_amount }}&date={{ $txn->visit_date?->format('Y-m-d') }}&type={{ $txn->transaction_type }}"
                                       class="text-xs px-2 py-1 rounded bg-green-600 text-white hover:bg-green-700 whitespace-nowrap">
                                        File DPMSR
                                    </a>
                                    @endif
                                    @if($invoiceId = ($invoiceIdByTransactionId[$txn->id] ?? null))
                                    <a href="{{ route('tenant.accounting.invoices.show', [$tenant->slug, $invoiceId]) }}" class="text-xs text-blue-600 hover:underline whitespace-nowrap">
                                        View invoice
                                    </a>
                                    @else
                                    <form method="POST"
                                          action="{{ route('tenant.clients.transactions.delete', [$tenant->slug, $client->id, $txn->id]) }}"
                                          onsubmit="return confirm('Delete this transaction?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-600 text-xs">Delete</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="4" class="px-5 py-3 text-xs font-semibold text-gray-500">Total</td>
                            <td class="px-5 py-3 text-right font-bold text-gray-800">
                                AED {{ number_format($client->transactions->sum('invoice_amount'), 2) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @else
            <div class="px-5 py-12 text-center text-gray-400 text-sm">No transactions recorded yet.</div>
            @endif
        </div>
    </div>

    {{-- ── DOCUMENTS ─────────────────────────────────────────────────────────── --}}
    <div x-show="tab==='documents'" x-cloak>

        {{-- Missing mandatory docs alert --}}
        @php
            $docTypeKey     = $isCorporate ? 'corporate_doc_types' : 'individual_doc_types';
            $mandatoryTypes = collect($sector[$docTypeKey] ?? [])->where('mandatory', true);
            $uploadedTypes  = $documents->pluck('document_type')->unique();
            // Bulk upload and imports use plain passport / Emirates ID types; count them for the role-specific ones.
            if ($uploadedTypes->contains('passport')) {
                $uploadedTypes = $uploadedTypes->merge(['shareholder_passport', 'signatory_passport']);
            }
            if ($uploadedTypes->intersect(['emirates_id', 'eid'])->isNotEmpty()) {
                $uploadedTypes = $uploadedTypes->merge(['shareholder_eid', 'signatory_eid']);
            }
            $missingDocs    = $mandatoryTypes->filter(fn($d) => !$uploadedTypes->contains($d['type']));
        @endphp
        @if($missingDocs->count() > 0 && $client->status === 'active' && ! \App\Support\ClientWorkflow::enabled($tenant))
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-5 py-3 mb-4 flex items-start gap-3">
            <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <p class="text-xs font-semibold text-amber-700">{{ $missingDocs->count() }} mandatory document(s) missing</p>
                <p class="text-xs text-amber-600 mt-0.5">{{ $missingDocs->pluck('label')->join(', ') }}</p>
            </div>
        </div>
        @endif
        <div class="bg-white rounded-xl border border-blue-200 mb-4 overflow-hidden">
            <div class="px-5 py-4 border-b border-blue-100 bg-blue-50">
                <h3 class="text-sm font-semibold text-blue-800">Bulk upload</h3>
                <p class="text-xs text-blue-500 mt-0.5">Drop multiple files — system auto-detects type from filename</p>
            </div>
            <form method="POST" action="{{ route('tenant.docs.bulk', [$tenant->slug, $client->id]) }}"
                  enctype="multipart/form-data" class="p-5"
                  x-data="{ files: [], dragging: false }"
                  @dragover.prevent="dragging=true"
                  @dragleave.prevent="dragging=false"
                  @drop.prevent="dragging=false; files=[...$event.dataTransfer.files]; $refs.bulkInput.files=$event.dataTransfer.files">
                @csrf
                <div :class="dragging ? 'border-blue-400 bg-blue-50' : 'border-gray-200 bg-gray-50'"
                     class="border-2 border-dashed rounded-xl p-8 text-center transition cursor-pointer"
                     @click="$refs.bulkInput.click()">
                    <svg class="w-8 h-8 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                    <p class="text-sm text-gray-500">Drag & drop files here or <span class="text-blue-600 font-medium">browse</span></p>
                    <p class="text-xs text-gray-400 mt-1">PDF, JPG, PNG — up to 20MB each</p>
                    <input type="file" name="files[]" multiple x-ref="bulkInput" class="hidden"
                           @change="files=[...$event.target.files]">
                </div>

                {{-- File preview --}}
                <template x-if="files.length > 0">
                    <div class="mt-4 space-y-2">
                        <p class="text-xs font-semibold text-gray-500" x-text="files.length + ' file(s) selected'"></p>
                        <template x-for="f in files" :key="f.name">
                            <div class="flex items-center gap-3 p-2.5 bg-gray-50 rounded-lg text-sm">
                                <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span class="flex-1 text-gray-700 truncate" x-text="f.name"></span>
                                <span class="text-xs text-gray-400" x-text="(f.size/1024/1024).toFixed(1)+'MB'"></span>
                            </div>
                        </template>
                        <button type="submit"
                                class="w-full mt-3 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 transition">
                            Upload all files
                        </button>
                    </div>
                </template>
            </form>
        </div>

        {{-- Document list --}}
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-700">Documents</h3>
                <button type="button" onclick="document.getElementById('upload-modal').classList.remove('hidden')"
                        class="flex items-center gap-2 px-3 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Upload
                </button>
            </div>

            @if($documents->count())
            <div class="divide-y divide-gray-100">
                @foreach($documents as $doc)
                <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800">{{ $doc->document_label }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $doc->file_name }} · {{ $doc->fileSizeFormatted() }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        @if($doc->expiry_date)
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full
                            {{ $doc->isExpired() ? 'bg-red-100 text-red-700' : ($doc->isExpiringSoon() ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-500') }}">
                            {{ $doc->isExpired() ? 'Expired' : 'Exp.' }} {{ $doc->expiry_date?->format('d M Y') ?? '—' }}
                        </span>
                        @endif
                        <a href="{{ route('tenant.docs.download', [$tenant->slug, $doc->id]) }}"
                           class="text-blue-600 hover:text-blue-700 text-xs font-medium">Download</a>
                        <form method="POST" action="{{ route('tenant.docs.delete', [$tenant->slug, $doc->id]) }}" class="inline"
                              onsubmit="return confirm('Delete this document?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-400 hover:text-red-600 text-xs">Delete</button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div class="px-5 py-12 text-center text-gray-400 text-sm">No documents uploaded yet.</div>
            @endif
        </div>

        {{-- Scan history --}}
        @if($scanLogs->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-3.5 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700">Auto-scan history</h3>
                <p class="text-xs text-gray-400 mt-0.5">Fields populated automatically from uploaded documents. Revert any entry to undo.</p>
            </div>
            <div class="divide-y divide-gray-100">
            @foreach($scanLogs as $log)
            @php
                $statusColor = match($log->status) {
                    'applied'    => 'bg-green-100 text-green-700',
                    'reverted'   => 'bg-gray-100 text-gray-500',
                    'no_changes' => 'bg-blue-100 text-blue-600',
                    'failed'     => 'bg-red-100 text-red-600',
                    default      => 'bg-gray-100 text-gray-500',
                };
                $statusLabel = match($log->status) {
                    'applied'    => 'Applied',
                    'reverted'   => 'Reverted',
                    'no_changes' => 'No changes',
                    'failed'     => 'Failed',
                    default      => $log->status,
                };
                $fieldLabels = [
                    'trade_license_no'      => 'Trade licence no.',
                    'trade_license_expiry'  => 'Trade licence expiry',
                    'ejari_number'          => 'Ejari number',
                    'ejari_expiry'          => 'Ejari expiry',
                    'company_name'          => 'Company name',
                    'full_name'             => 'Full name',
                    'name'                  => 'Shareholder name',
                    'nationality'           => 'Nationality',
                    'dob'                   => 'Date of birth',
                    'passport_number'       => 'Passport no.',
                    'passport_expiry'       => 'Passport expiry',
                    'eid_number'            => 'EID number',
                    'eid_expiry'            => 'EID expiry',
                ];
            @endphp
            <div class="px-5 py-3.5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $statusColor }}">{{ $statusLabel }}</span>
                            @if($log->document_type_detected)
                            <span class="text-xs text-gray-500 capitalize">{{ str_replace('_', ' ', $log->document_type_detected) }}</span>
                            @endif
                            @if($log->document)
                            <span class="text-xs text-gray-400">from <em>{{ $log->document->file_name }}</em></span>
                            @endif
                            <span class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                        </div>

                        @if($log->status === 'failed')
                        <p class="text-xs text-red-500 mt-1">This document could not be read automatically. Please check the details manually.</p>
                        @elseif(count($log->changes ?? []) > 0)
                        <div class="mt-2 space-y-1">
                            @foreach($log->changes as $change)
                            <div class="text-xs text-gray-600 flex items-center gap-1.5">
                                <span class="font-medium text-gray-700">{{ $fieldLabels[$change['field']] ?? $change['field'] }}</span>
                                <span class="text-gray-300">→</span>
                                <span class="font-mono text-gray-800">{{ $change['new_value'] ?? '—' }}</span>
                                @if($change['old_value'])
                                <span class="text-gray-300">(was: {{ $change['old_value'] }})</span>
                                @endif
                                @if($change['model'] === 'shareholder')
                                <span class="text-purple-500 text-[10px] font-medium px-1 py-0.5 bg-purple-50 rounded">shareholder</span>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @elseif($log->status === 'no_changes')
                        <p class="text-xs text-gray-400 mt-1">All fields already populated — nothing to update.</p>
                        @endif
                    </div>

                    @if($log->status === 'applied' && count($log->changes ?? []) > 0)
                    <form method="POST" action="{{ route('tenant.scan.revert', [$tenant->slug, $log->id]) }}"
                          onsubmit="return confirm('Revert all {{ count($log->changes) }} change(s) from this scan?')">
                        @csrf
                        <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-medium whitespace-nowrap">
                            Undo
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
            </div>
        </div>
        @endif

        {{-- Upload modal --}}
        <div id="upload-modal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
            <div class="bg-white rounded-2xl shadow-xl p-6 w-full max-w-md mx-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800">Upload document</h3>
                    <button type="button" onclick="document.getElementById('upload-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('tenant.docs.upload', [$tenant->slug, $client->id]) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Document type</label>
                        <select name="document_type" required class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @php
                                $allDocs = \App\Support\ClientWorkflow::enabled($tenant)
                                    ? collect($sector[$isCorporate ? 'corporate_doc_types' : 'individual_doc_types'])->where('type', '!=', 'other')
                                    : ($isCorporate ? \App\Models\ClientDocument::corporateDocTypes() : \App\Models\ClientDocument::individualDocTypes());
                            @endphp
                            @foreach($allDocs as $d)
                            <option value="{{ $d['type'] }}">{{ $d['label'] }}</option>
                            @endforeach
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Document label</label>
                        <input type="text" name="document_label" required class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">File</label>
                        <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.docx"
                               class="w-full text-sm text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Expiry date (if applicable)</label>
                        <input type="date" name="expiry_date" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="flex-1 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">Upload</button>
                        <button type="button" onclick="document.getElementById('upload-modal').classList.add('hidden')" class="flex-1 py-2 text-sm text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── SCREENING ─────────────────────────────────────────────────────────── --}}
    <div x-show="tab==='screening'" x-cloak>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

            {{-- Screen now panel --}}
            <div class="space-y-4">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Screening status</h3>
                    @php $scrColor = ['clear'=>'bg-green-100 text-green-700','match'=>'bg-red-100 text-red-700','pending'=>'bg-amber-100 text-amber-700','not_screened'=>'bg-gray-100 text-gray-500']; @endphp
                    <span class="inline-flex px-2.5 py-1 rounded-full text-sm font-semibold {{ $scrColor[$client->screening_status] ?? 'bg-gray-100 text-gray-500' }}">
                        {{ ucfirst(str_replace('_', ' ', $client->screening_status)) }}
                    </span>
                    @if($client->screening_date)
                    <p class="text-xs text-gray-400 mt-2">Last screened: {{ $client->screening_date?->format('d M Y, H:i') ?? '—' }}</p>
                    @if($client->screening_reference)<p class="text-xs text-gray-400">Ref: {{ $client->screening_reference }}</p>@endif
                    @else
                    <p class="text-xs text-gray-400 mt-2">Not yet screened</p>
                    @endif
                </div>

                {{-- Ongoing monitoring panel --}}
                <div class="bg-white rounded-xl border border-gray-200 p-4"
                     x-data="{ enabled: {{ $client->monitoring_enabled ? 'true' : 'false' }}, freq: '{{ $client->monitoring_frequency ?? 'monthly' }}' }">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-semibold text-gray-700">Ongoing monitoring</h3>
                        <button type="button" @click="enabled = !enabled"
                                class="relative inline-flex h-5 w-9 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none"
                                :class="enabled ? 'bg-blue-600' : 'bg-gray-200'">
                            <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                                  :class="enabled ? 'translate-x-4' : 'translate-x-0'"></span>
                        </button>
                    </div>

                    <div x-show="enabled" x-cloak class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Re-screen frequency</label>
                            <select x-model="freq"
                                    class="w-full px-3 py-1.5 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="half_yearly">Every 6 months</option>
                                <option value="annually">Annually</option>
                            </select>
                        </div>
                        @if($client->monitoring_last_screened_at)
                        <p class="text-xs text-gray-400">Last run: {{ $client->monitoring_last_screened_at->format('d M Y') }}</p>
                        @endif
                        @if($client->monitoring_next_due_at)
                        <p class="text-xs text-gray-400">Next due: <span class="{{ $client->monitoring_next_due_at->isPast() ? 'text-red-600 font-semibold' : '' }}">{{ $client->monitoring_next_due_at->format('d M Y') }}</span></p>
                        @endif
                    </div>

                    <div x-show="!enabled" x-cloak>
                        <p class="text-xs text-gray-400">Toggle on to schedule automatic re-screening.</p>
                    </div>

                    <form method="POST" action="{{ route('tenant.clients.monitoring.update', [$tenant->slug, $client->id]) }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="monitoring_enabled" :value="enabled ? '1' : '0'">
                        <input type="hidden" name="monitoring_frequency" :value="freq">
                        <button type="submit"
                                class="w-full py-1.5 text-xs font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                            Save monitoring settings
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-2">Screen this client</h3>
                    <p class="text-xs text-gray-400 mb-3">{{ $client->displayName() }}</p>

                    @php
                        $subjectList = array_map(
                            fn ($s) => ['type' => $s['kind'], 'name' => $s['name'], 'role' => $s['role']],
                            \App\Support\ScreeningSubjects::for($client));
                    @endphp

                    <div x-data="screeningProgress({
                        subjects: {{ json_encode($subjectList) }},
                        screenUrl: '{{ route('tenant.clients.screen.subject', [$tenant->slug, $client->id]) }}',
                        saveUrl: '{{ route('tenant.clients.screen.save', [$tenant->slug, $client->id]) }}',
                        csrf: '{{ csrf_token() }}'
                    })">

                        {{-- Start button --}}
                        <button type="button" @click="start()"
                                x-show="!running && !done"
                                class="w-full flex items-center justify-center gap-2 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            Screen now ({{ count($subjectList) }} subject{{ count($subjectList) > 1 ? 's' : '' }})
                        </button>

                        {{-- Error state --}}
                        <div x-show="screenError" x-cloak class="p-3 bg-orange-50 border border-orange-200 rounded-lg">
                            <p class="text-xs text-orange-700 font-medium" x-text="screenError"></p>
                            <button type="button" @click="reset()" class="mt-2 text-xs text-orange-600 underline hover:no-underline">Try again</button>
                        </div>

                        {{-- Progress --}}
                        <div x-show="running || done" x-cloak class="space-y-2">
                            <template x-for="(subject, i) in subjects" :key="i">
                                <div class="flex items-center gap-3 p-2.5 rounded-lg border"
                                     :class="results[i] ? (results[i].summary.status === 'match' ? 'border-red-200 bg-red-50' : 'border-green-200 bg-green-50') : (currentIndex === i ? 'border-blue-200 bg-blue-50' : 'border-gray-100 bg-gray-50')">
                                    {{-- Status icon --}}
                                    <div class="w-5 h-5 flex-shrink-0 flex items-center justify-center">
                                        <template x-if="results[i] && results[i].summary.status === 'match'">
                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                        </template>
                                        <template x-if="results[i] && results[i].summary.status !== 'match'">
                                            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        </template>
                                        <template x-if="!results[i] && currentIndex === i">
                                            <svg class="w-4 h-4 text-blue-500 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        </template>
                                        <template x-if="!results[i] && currentIndex !== i">
                                            <div class="w-3 h-3 rounded-full bg-gray-300"></div>
                                        </template>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-semibold text-gray-800 truncate" x-text="subject.name"></p>
                                        <p class="text-xs text-gray-400" x-text="subject.role"></p>
                                    </div>
                                    <div x-show="results[i]" class="text-xs font-semibold"
                                         :class="results[i]?.summary?.status === 'match' ? 'text-red-600' : 'text-green-600'"
                                         x-text="results[i]?.summary?.status === 'match' ? (results[i]?.summary?.total_hits + ' hit(s)') : 'Clear'"></div>
                                </div>
                            </template>

                            {{-- Overall result --}}
                            <div x-show="done" x-cloak class="mt-3 p-3 rounded-lg text-center"
                                 :class="overallMatch ? 'bg-red-50 border border-red-200' : 'bg-green-50 border border-green-200'">
                                <p class="text-sm font-semibold" :class="overallMatch ? 'text-red-700' : 'text-green-700'"
                                   x-text="overallMatch ? '⚠ Match found — review required' : '✓ All clear'"></p>
                            </div>

                            {{-- Re-screen button --}}
                            <button type="button" @click="reset()"
                                    x-show="done" x-cloak
                                    class="w-full mt-2 py-1.5 text-xs text-gray-500 border border-gray-200 rounded-lg hover:bg-gray-50">
                                Re-screen
                            </button>
                        </div>
                    </div>

                    @php
                        // Latest flagged screening of each person, with its review state
                        $flagged = \App\Models\ScreeningLog::where('bullion_client_id', $client->id)->latest('id')->get()
                            ->filter(fn ($l) => !empty($l->result['case_id']) && !empty($l->result['flag_reason']))
                            ->unique(fn ($l) => mb_strtolower($l->result['subject_name'] ?? $l->query));
                    @endphp
                    @if($flagged->isNotEmpty())
                    <div class="mt-3 space-y-1">
                        <p class="text-xs font-semibold text-gray-500">Matches for MLRO review</p>
                        @foreach($flagged as $l)
                        <a href="{{ route('tenant.screening.log.review', [$tenant->slug, $l->id]) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg border text-xs {{ $l->status === 'match' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-gray-200 text-gray-600' }} hover:underline">
                            <span class="truncate">{{ $l->result['subject_name'] ?? $l->query }}</span>
                            <span class="font-semibold whitespace-nowrap">{{ $l->status === 'match' ? ($l->eddStatus() === 'confirmed_match' ? 'Confirmed' : 'Review') : 'Cleared' }}</span>
                        </a>
                        @endforeach
                    </div>
                    @endif

                    <a href="{{ route('tenant.screening', $tenant->slug) }}?client={{ $client->id }}"
                       class="mt-2 w-full flex items-center justify-center gap-2 py-2 text-sm font-medium text-blue-600 border border-blue-200 rounded-lg hover:bg-blue-50 transition">
                        Advanced screening
                    </a>
                    @if($client->screening_result)
                    <a href="{{ route('tenant.clients.screening.pdf', [$tenant->slug, $client->id]) }}" target="_blank"
                       class="mt-2 w-full flex items-center justify-center gap-2 py-2 text-sm font-medium text-gray-600 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        Download screening report
                    </a>
                    @endif
                </div>
            </div>

            {{-- Results panel --}}
            <div class="lg:col-span-2">
                @if($client->screening_result && isset($client->screening_result['hits']))
                @php $coHits = count($client->screening_result['hits'] ?? []); @endphp
                <div class="bg-white rounded-xl border {{ $coHits > 0 ? 'border-red-200' : 'border-gray-200' }}">
                    <div class="px-5 py-4 border-b {{ $coHits > 0 ? 'bg-red-50 border-red-100' : 'bg-gray-50 border-gray-100' }} rounded-t-xl flex items-center justify-between">
                        <h3 class="text-sm font-semibold {{ $coHits > 0 ? 'text-red-700' : 'text-gray-700' }}">
                            Screening results — {{ $client->displayName() }}
                        </h3>
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $coHits > 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $coHits > 0 ? $coHits . ' hit(s)' : 'Clear' }}
                        </span>
                    </div>
                    @include('partials.pep_links', ['links' => $client->screening_result['pep_links'] ?? []])
                    @if(!empty($client->screening_result['hits']))
                    <div class="divide-y divide-gray-100">
                        @foreach($client->screening_result['hits'] as $hit)
                        <div class="px-5 py-3">
                            <p class="text-sm font-semibold text-gray-800">{{ $hit['name'] ?? 'Unknown' }}</p>
                            <div class="flex flex-wrap gap-1.5 mt-1">
                                @if(!empty($hit['type']))<span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">{{ $hit['type'] }}</span>@endif
                                @if(!empty($hit['riskLevel']))<span class="text-xs px-2 py-0.5 rounded-full {{ $hit['riskLevel']==='CRITICAL'?'bg-red-100 text-red-700':($hit['riskLevel']==='HIGH'?'bg-orange-100 text-orange-700':'bg-amber-100 text-amber-700') }}">{{ $hit['riskLevel'] }}</span>@endif
                                @if(!empty($hit['list']['name']))<span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $hit['list']['name'] }}</span>@endif
                                @if(!empty($hit['matchScore']))<span class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full">{{ $hit['matchScore'] }}% match</span>@endif
                                @if(!empty($hit['note']))<span class="text-xs bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full">{{ $hit['note'] }}</span>@endif
                            </div>
                            @if(!empty($hit['programs']) && is_array($hit['programs']))<p class="text-xs text-gray-500 mt-1">{{ implode(', ', $hit['programs']) }}</p>@endif
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="px-5 py-8 text-center">
                        <p class="text-sm text-green-600 font-medium">✓ No matches found</p>
                        <p class="text-xs text-gray-400 mt-0.5">No sanctions, PEP or adverse media hits</p>
                    </div>
                    @endif
                </div>

                {{-- Shareholder results --}}
                @if(!empty($client->screening_result['shareholders']))
                @foreach($client->screening_result['shareholders'] as $shResult)
                @php $shMatch = ($shResult['summary']['status'] ?? '') === 'match'; @endphp
                <div class="bg-white rounded-xl border {{ $shMatch ? 'border-red-200' : 'border-gray-200' }} mt-4">
                    <div class="px-5 py-3 border-b {{ $shMatch ? 'bg-red-50 border-red-100' : 'bg-gray-50 border-gray-100' }} rounded-t-xl flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold {{ $shMatch ? 'text-red-700' : 'text-gray-700' }}">{{ $shResult['name'] }}</p>
                            <p class="text-xs text-gray-400">{{ $shResult['role'] }}</p>
                        </div>
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $shMatch ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $shMatch ? ($shResult['summary']['total_hits'] ?? 0).' hit(s)' : 'Clear' }}
                        </span>
                    </div>
                    @if($shMatch && !empty($shResult['summary']['hits']))
                    <div class="divide-y divide-gray-100">
                        @foreach($shResult['summary']['hits'] as $hit)
                        <div class="px-5 py-3">
                            <p class="text-sm font-semibold text-gray-800">{{ $hit['name'] ?? 'Unknown' }}</p>
                            <div class="flex flex-wrap gap-1.5 mt-1">
                                @if(!empty($hit['type']))<span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">{{ $hit['type'] }}</span>@endif
                                @if(!empty($hit['riskLevel']))<span class="text-xs px-2 py-0.5 rounded-full bg-orange-100 text-orange-700">{{ $hit['riskLevel'] }}</span>@endif
                                @if(!empty($hit['list']['name']))<span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $hit['list']['name'] }}</span>@endif
                                @if(!empty($hit['matchScore']))<span class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full">{{ $hit['matchScore'] }}% match</span>@endif
                                @if(!empty($hit['note']))<span class="text-xs bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full">{{ $hit['note'] }}</span>@endif
                            </div>
                            @if(!empty($hit['reason']))<p class="text-xs text-gray-500 mt-1">{{ $hit['reason'] }}</p>@endif
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="px-5 py-4 text-center">
                        <p class="text-sm text-green-600 font-medium">✓ No matches found</p>
                    </div>
                    @endif
                </div>
                @endforeach
                @endif
                @else
                <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
                    <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <p class="text-gray-400 text-sm">No screening results yet.</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── RISK & CDD ────────────────────────────────────────────────────────── --}}
    <div x-show="tab==='risk'" x-cloak>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

            {{-- Current rating display --}}
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">Current risk rating</h3>
                <div class="grid grid-cols-3 gap-3 mb-5">
                    @foreach(['low'=>['Low','border-green-300 bg-green-50','text-green-700'],'medium'=>['Medium','border-amber-300 bg-amber-50','text-amber-700'],'high'=>['High','border-red-300 bg-red-50','text-red-700']] as $r=>[$label,$border,$textcls])
                    <div class="border rounded-xl p-3 text-center {{ $client->risk_rating===$r ? $border : 'border-gray-200' }}">
                        <p class="text-sm font-semibold {{ $client->risk_rating===$r ? $textcls : 'text-gray-400' }}">
                            {{ $label }}@if($client->risk_rating===$r) ✓@endif
                        </p>
                    </div>
                    @endforeach
                </div>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-xs text-gray-400">CDD type</dt><dd class="font-medium mt-0.5">{{ $client->cdd_type ? ucfirst($client->cdd_type) : '—' }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Next review</dt>
                        <dd class="font-medium mt-0.5 {{ $client->isReviewDue() ? 'text-red-600' : '' }}">{{ $client->next_review_date?->format('d M Y') ?? '—' }}</dd>
                    </div>
                </dl>
                @if($client->risk_notes)
                <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                    <p class="text-xs text-gray-400 mb-1">Risk notes</p>
                    <p class="text-sm text-gray-700">{{ $client->risk_notes }}</p>
                </div>
                @endif
            </div>

            {{-- Update risk form --}}
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-700">Update risk assessment</h3>
                    @if($client->risk_rating)
                    <a href="{{ route('tenant.clients.risk.pdf', [$tenant->slug, $client->id]) }}"
                       class="ml-auto mr-2 px-3 py-1.5 text-xs font-medium text-indigo-700 border border-indigo-200 rounded-lg hover:bg-indigo-50">Print (PDF)</a>
                    @endif
                    <a href="{{ route('tenant.risk.assess', [$tenant->slug, $client->id]) }}"
                       class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        Full assessment form →
                    </a>
                </div>
                <form method="POST" action="{{ route('tenant.clients.risk', [$tenant->slug, $client->id]) }}" class="space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Risk rating</label>
                        <select name="risk_rating" required class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            @foreach(['low'=>'Low','medium'=>'Medium','high'=>'High'] as $v=>$l)
                            <option value="{{ $v }}" {{ $client->risk_rating===$v ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">CDD type</label>
                        <select name="cdd_type" required class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="simplified" {{ $client->cdd_type==='simplified' ? 'selected' : '' }}>Simplified Due Diligence (SDD)</option>
                            <option value="standard" {{ $client->cdd_type==='standard' ? 'selected' : '' }}>Standard CDD</option>
                            <option value="enhanced" {{ $client->cdd_type==='enhanced' ? 'selected' : '' }}>Enhanced Due Diligence (EDD)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Next review date</label>
                        <input type="date" name="next_review_date" value="{{ $client->next_review_date?->format('Y-m-d') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Risk notes</label>
                        <textarea name="risk_notes" rows="3"
                                  class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ $client->risk_notes }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        Save risk assessment
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── UNDERTAKING ───────────────────────────────────────────────────────── --}}
    <div x-show="tab==='undertaking'" x-cloak>
    @php
        $q   = $client->questionnaire ?? [];
        $qa  = fn($key, $default = null) => $q[$key] ?? $default;

        // Helper: returns true/false or null if never answered
        $ans = fn($key) => array_key_exists($key, $q) ? (bool)$q[$key] : null;

        $isGoldSector = in_array($tenant->business_type ?? 'gold', ['gold','bullion','precious_metals']);

        $euQuestions = [
            ['eu_no_regulator_action',  'Our organization has not received communication from law enforcement or regulatory authorities concerning non-compliance with the laws and regulations of the UAE or any other international regulator.'],
            ['eu_aml_compliant',        'Our organization has complied with all UAE Federal laws relating to AML/CFT and is not aware of any violations or possible violations that may have regulatory implications.'],
            ['eu_no_pep_directors',     'Our organization\'s shareholders, directors, officers, or senior employees are not senior officials in government, political organizations, or government-owned organizations, nor relatives or close associates of such officials.'],
            ['eu_no_litigation',        'Our organization is not currently a party to any litigation that is in progress or expected.'],
            ['eu_no_disciplinary',      'Our organization has not been subject to any disciplinary action by a court, professional body, or regulatory agency within the past five years.'],
            ['eu_anti_bribery',         'Our organization upholds anti-bribery and anti-corruption standards and has implemented policies to prevent unethical behavior.'],
            ['eu_code_of_conduct',      'Our organization has an internal code of conduct to guide employees in ethical and lawful behavior.'],
            ['eu_compliance_audits',    'Our organization conducts regular compliance audits to ensure adherence to relevant laws and regulations.'],
            ['eu_transparency',         'Our organization maintains transparency in its operations and accurately reports information to stakeholders and regulatory authorities.'],
            ['eu_human_rights',         'Our organization is committed to conducting its business in compliance with human rights, labor, and environmental standards.'],
            ['eu_remediation_policy',   'Our organization has a policy of promptly addressing and correcting any instances of non-compliance identified within its operations.'],
            ['eu_cooperates',           'Our organization actively cooperates with regulatory authorities and law enforcement agencies during investigations or inquiries.'],
        ];

        $ddQuestions = array_filter([
            $isGoldSector ? ['dd_oecd',                 'Does your organization comply with the OECD Due Diligence Guidance for Responsible Supply Chains of Minerals from Conflict-Affected and High-Risk Areas?'] : null,
            $isGoldSector ? ['dd_lbma_dmcc',            'Is your organization complying with LBMA, DMCC, or MOE industry initiatives regarding responsible sourcing of precious metals?'] : null,
            ['dd_subject_to_aml',           'Is your organization subject to AML/CFT laws and regulations?'],
            ['dd_aml_program',              'Has your organization established an AML/CFT conformity program with policies and procedures per applicable laws and international standards?'],
            ['dd_anti_bribery_policy',      'Does your organization have an anti-bribery and anti-corruption policy in place?'],
            ['dd_bribery_charges',          'Has your organization or its senior management ever been charged with violation of applicable anti-bribery laws or regulations?'],
            ['dd_data_protection_policy',   'Does your organization have a Data Protection Policy?'],
            ['dd_dpo',                      'Does your organization have a designated Data Protection Officer (DPO)?'],
            ['dd_secure_data',              'Does your organization maintain a secure data storage or information management system?'],
            ['dd_whistleblowing',           'Does your organization have a whistleblowing mechanism through which employees may raise concerns?'],
            ['dd_compliance_officer',       'Does your organization have a designated Compliance Officer responsible for AML/CFT matters?'],
            ['dd_tfs_program',              'Has your organization implemented a Targeted Financial Sanctions (TFS) Compliance Program?'],
            ['dd_risk_assessments',         'Does your organization conduct regular risk assessments to identify potential compliance vulnerabilities?'],
            ['dd_customer_risk',            'Does your organization classify customers by risk level (low, medium, or high)?'],
            ['dd_background_checks',        'Does your organization have a policy for conducting background checks on employees and key personnel?'],
            ['dd_policy_updates',           'Does your organization regularly review and update its compliance policies to reflect changes in legislation?'],
            ['dd_training',                 'Does your organization provide ongoing AML/CFT compliance training to its employees?'],
        ]);

        $cpYnQuestions = array_filter([
            ['cp_smelting',       'Does the company have any smelting or refining facilities?'],
            ['cp_manufacturing',  'Does the company have its own manufacturing facilities?'],
            $isGoldSector ? ['cp_jewelry', 'Does the company produce its own jewelry?'] : null,
            $isGoldSector ? ['cp_mines',   'Does the company work directly with mines, refineries, or third-party suppliers?'] : null,
            ['cp_overseas',       'Do you have offices or partnerships outside the UAE?'],
            ['cp_export_docs',    'Do you verify and obtain complete export documentation from your suppliers, including source of origin?'],
            ['cp_services',       'Does your company offer additional services such as storage, transportation, or product certification?'],
            ['cp_high_value',     'Are your typical transactions high-value?'],
            ['cp_outsourcing',    'Do you outsource any of your operations to third parties?'],
        ]);

        $answeredCount = count(array_filter($q, fn($v) => $v !== null));
        $totalCount    = count($euQuestions) + count($ddQuestions) + count($cpYnQuestions) + 3; // +3 text fields

        // Company service providers answer one short set instead
        $isCspQ = \App\Support\ClientWorkflow::enabled($tenant);
        if ($isCspQ) {
            $euQuestions   = \App\Support\CspQuestionnaire::rows();
            $ddQuestions   = [];
            $answeredCount = count(array_intersect_key($q, \App\Support\CspQuestionnaire::QUESTIONS));
            $totalCount    = count($euQuestions);
        }
    @endphp

    <form method="POST" action="{{ route('tenant.clients.questionnaire', [$tenant->slug, $client->id]) }}">
        @csrf @method('PATCH')

        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-700">Compliance Undertaking Questionnaire</h3>
                @if($answeredCount > 0)
                <p class="text-xs text-gray-400 mt-0.5">{{ $answeredCount }} of {{ $totalCount }} questions answered · Last saved automatically</p>
                @else
                <p class="text-xs text-gray-400 mt-0.5">No answers saved yet</p>
                @endif
            </div>
            <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                Save answers
            </button>
        </div>

        @if(!$isCorporate)
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-5 py-4 text-sm text-amber-800">
            This questionnaire applies to corporate clients only. It is not required for individual clients.
        </div>
        @else

        {{-- ── PART A: ENTITY UNDERTAKING ─────────────────────────────────── --}}
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide">{{ $isCspQ ? 'Undertaking' : 'A — Entity Undertaking' }}</p>
                <p class="text-xs text-gray-400 mt-0.5">Select Yes or No for each statement. These form part of the signed KYC pack.</p>
            </div>
            <div class="divide-y divide-gray-100">
            @foreach($euQuestions as $i => [$key, $label])
            @php $val = $ans($key); @endphp
            <div class="flex items-start gap-4 px-5 py-3.5 {{ $i % 2 === 1 ? 'bg-gray-50/50' : '' }}">
                <p class="flex-1 text-sm text-gray-700 leading-relaxed">{{ $label }}</p>
                <div class="flex gap-1 shrink-0 mt-0.5">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="{{ $key }}" value="yes" {{ $val === true ? 'checked' : '' }}
                               class="accent-blue-600 w-3.5 h-3.5">
                        <span class="text-xs font-medium {{ $val === true ? 'text-blue-700' : 'text-gray-500' }}">Yes</span>
                    </label>
                    <span class="text-gray-300 text-xs self-center px-1">/</span>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="{{ $key }}" value="no" {{ $val === false ? 'checked' : '' }}
                               class="accent-red-500 w-3.5 h-3.5">
                        <span class="text-xs font-medium {{ $val === false ? 'text-red-600' : 'text-gray-500' }}">No</span>
                    </label>
                </div>
            </div>
            @endforeach
            </div>
        </div>

        @if($ddQuestions)
        {{-- ── PART B: AML/CFT & COMPLIANCE PROGRAM ───────────────────────── --}}
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide">B — AML/CFT &amp; Compliance Program</p>
            </div>
            <div class="divide-y divide-gray-100">
            @foreach($ddQuestions as $i => [$key, $label])
            @php $val = $ans($key); @endphp
            <div class="flex items-start gap-4 px-5 py-3.5 {{ $i % 2 === 1 ? 'bg-gray-50/50' : '' }}">
                <p class="flex-1 text-sm text-gray-700 leading-relaxed">{{ $label }}</p>
                <div class="flex gap-1 shrink-0 mt-0.5">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="{{ $key }}" value="yes" {{ $val === true ? 'checked' : '' }}
                               class="accent-blue-600 w-3.5 h-3.5">
                        <span class="text-xs font-medium {{ $val === true ? 'text-blue-700' : 'text-gray-500' }}">Yes</span>
                    </label>
                    <span class="text-gray-300 text-xs self-center px-1">/</span>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="{{ $key }}" value="no" {{ $val === false ? 'checked' : '' }}
                               class="accent-red-500 w-3.5 h-3.5">
                        <span class="text-xs font-medium {{ $val === false ? 'text-red-600' : 'text-gray-500' }}">No</span>
                    </label>
                </div>
            </div>
            @endforeach
            </div>
        </div>
        @endif

        @unless(\App\Support\ClientWorkflow::enabled($tenant))
        {{-- ── PART C: COUNTERPARTY & BUSINESS PROFILE ────────────────────── --}}
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide">C — Counterparty &amp; Business Profile</p>
            </div>
            <div class="divide-y divide-gray-100">

                {{-- Profile of counterparties --}}
                <div class="flex items-start gap-4 px-5 py-3.5">
                    <p class="flex-1 text-sm text-gray-700">What is the profile of your major counterparties?</p>
                    <div class="flex gap-3 shrink-0">
                        @foreach(['Entities','Individuals','Both'] as $opt)
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="cp_profile" value="{{ $opt }}"
                                   {{ ($qa('cp_profile') === $opt) ? 'checked' : '' }}
                                   class="accent-blue-600 w-3.5 h-3.5">
                            <span class="text-xs font-medium text-gray-600">{{ $opt }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Locations text --}}
                <div class="flex items-start gap-4 px-5 py-3.5 bg-gray-50/50">
                    <p class="flex-1 text-sm text-gray-700">What are the main locations of your major counterparties?</p>
                    <input type="text" name="cp_locations"
                           value="{{ $qa('cp_locations', $client->countries_involved ? implode(', ', $client->countries_involved) : '') }}"
                           placeholder="e.g. UAE, Switzerland, India"
                           class="w-48 text-sm border border-gray-200 rounded-lg px-2.5 py-1 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                {{-- Yes/No questions --}}
                @foreach($cpYnQuestions as $i => [$key, $label])
                @php $val = $ans($key); $shade = ($i + 2) % 2 === 0; @endphp
                <div class="flex items-start gap-4 px-5 py-3.5 {{ $shade ? 'bg-gray-50/50' : '' }}">
                    <p class="flex-1 text-sm text-gray-700 leading-relaxed">{{ $label }}</p>
                    <div class="flex gap-1 shrink-0 mt-0.5">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="{{ $key }}" value="yes" {{ $val === true ? 'checked' : '' }}
                                   class="accent-blue-600 w-3.5 h-3.5">
                            <span class="text-xs font-medium {{ $val === true ? 'text-blue-700' : 'text-gray-500' }}">Yes</span>
                        </label>
                        <span class="text-gray-300 text-xs self-center px-1">/</span>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="{{ $key }}" value="no" {{ $val === false ? 'checked' : '' }}
                                   class="accent-red-500 w-3.5 h-3.5">
                            <span class="text-xs font-medium {{ $val === false ? 'text-red-600' : 'text-gray-500' }}">No</span>
                        </label>
                    </div>
                </div>
                @endforeach

                @if($isGoldSector)
                {{-- Metals for refining text --}}
                <div class="flex items-start gap-4 px-5 py-3.5">
                    <p class="flex-1 text-sm text-gray-700">What metals does the company send for refining?</p>
                    <input type="text" name="cp_metals"
                           value="{{ $qa('cp_metals', 'Gold') }}"
                           placeholder="e.g. Gold, Silver"
                           class="w-48 text-sm border border-gray-200 rounded-lg px-2.5 py-1 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                @endif

            </div>
        </div>
        @endunless

        @endif {{-- end isCorporate --}}
    </form>
    </div>

    {{-- ── DECLARATIONS ──────────────────────────────────────────────────────── --}}
    <div x-show="tab==='declarations'" x-cloak>
    @if(\App\Support\ClientWorkflow::enabled($tenant))
    <form method="POST" action="{{ route('tenant.clients.declarations', [$tenant->slug, $client->id]) }}" class="bg-white rounded-xl border border-gray-200 p-5">
        @csrf @method('PATCH')
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h3 class="text-sm font-semibold text-gray-800">{{ \App\Support\CspDeclaration::TITLE }}</h3>
            <a href="{{ route('tenant.clients.declaration.combined', [$tenant->slug, $client->id]) }}"
               class="px-4 py-2 text-sm font-semibold text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-50">Download for signature</a>
        </div>
        <ol class="list-decimal pl-5 space-y-2 text-sm text-gray-600">
            @foreach(\App\Support\CspDeclaration::clauses(! $isCorporate, $tenant->name) as [$heading, $text])
            <li><span class="font-semibold text-gray-800">{{ $heading }}.</span> {{ $text }}</li>
            @endforeach
        </ol>
        <p class="mt-4 text-sm text-gray-600">{{ \App\Support\CspDeclaration::closing($tenant->name) }}</p>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
            <label class="flex items-center gap-2 text-sm font-medium text-gray-800 cursor-pointer">
                <input type="checkbox" name="decl_master_signed" value="1" class="w-5 h-5 rounded border-gray-300 text-blue-600" {{ $client->decl_master_signed ? 'checked' : '' }}>
                Signed declaration received
            </label>
            <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">Save</button>
        </div>
    </form>
    @else
        <form method="POST" action="{{ route('tenant.clients.declarations', [$tenant->slug, $client->id]) }}">
            @csrf @method('PATCH')
            <div class="bg-white rounded-xl border border-gray-200 mb-5">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-700">Declaration checklist</h3>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        Save declarations
                    </button>
                </div>
                <div class="px-5 py-3 bg-blue-50 border-b border-blue-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-blue-800">Combined declaration (recommended)</p>
                        <p class="text-xs text-blue-600">
                            @php $declCount = count($isCorporate ? ($sector['declarations_corporate'] ?? []) : ($sector['declarations_individual'] ?? [])); @endphp
                            All {{ $declCount }} declarations in one document — single signature
                        </p>
                    </div>
                    <a href="{{ route('tenant.clients.declaration.combined', [$tenant->slug, $client->id]) }}"
                       class="flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Download combined declaration
                    </a>
                </div>
                <div class="px-5 py-2 border-b border-gray-100">
                    <p class="text-xs text-gray-400 mb-2">Or download individual declarations:</p>
                    <div class="flex flex-wrap gap-2">
                        @php
                        $declLabels = ['pep'=>'PEP','supply_chain'=>'Supply Chain','cahra'=>'CAHRA','source_of_funds'=>'Source of Funds','sanctions'=>'Sanctions','ubo'=>'UBO','property'=>'Property','beneficial_ownership'=>'Beneficial Ownership','client_funds'=>'Client Funds'];
                        $activeLinks = $isCorporate
                            ? ($sector['declarations_corporate'] ?? ['pep','source_of_funds','sanctions','ubo'])
                            : ($sector['declarations_individual'] ?? ['pep','source_of_funds','sanctions']);
                        @endphp
                        @foreach($activeLinks as $dt)
                        <a href="{{ route('tenant.clients.declaration', [$tenant->slug, $client->id, $dt]) }}"
                           class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                            <svg class="w-3 h-3 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            {{ $declLabels[$dt] ?? $dt }}
                        </a>
                        @endforeach
                    </div>
                </div>
                </div>
                <div class="divide-y divide-gray-100">
                @php
                $allDeclarations = [
                    'pep'            => ['PEP declaration',                    'Politically Exposed Person declaration'],
                    'supply_chain'   => ['Declaration — Gold supply chain',    'Supply chain sourcing declaration'],
                    'cahra'          => ['Declaration — No CAHRA imports',     'Conflict-affected areas declaration'],
                    'source_of_funds'=> ['Declaration — Source of funds',      'Source of funds & wealth declaration'],
                    'sanctions'      => ['Declaration — Sanctions compliance', 'Sanctions compliance declaration'],
                    'ubo'            => ['Declaration — Beneficial ownership', 'UBO disclosure declaration'],
                    'property'       => ['Declaration — Property transaction', 'Real estate transaction declaration'],
                    'beneficial_ownership' => ['Declaration — Beneficial ownership structure', 'Ownership disclosure declaration'],
                    'client_funds'   => ['Declaration — Client funds handling', 'Client monies declaration'],
                ];
                $activeDecls = $isCorporate
                    ? ($sector['declarations_corporate'] ?? ['pep','source_of_funds','sanctions','ubo'])
                    : ($sector['declarations_individual'] ?? ['pep','source_of_funds','sanctions']);
                @endphp
                @foreach($activeDecls as $dt)
                @php
                    $field = 'decl_' . $dt;
                    [$title, $desc] = $allDeclarations[$dt] ?? [ucfirst($dt) . ' declaration', ''];
                @endphp
                <label class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-gray-50 transition">
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-gray-800">{{ $title }}</p>
                        <p class="text-xs text-gray-400">{{ $desc }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($client->$field ?? false)
                        <span class="text-xs font-semibold text-green-700 bg-green-100 px-2.5 py-1 rounded-full">Received</span>
                        @else
                        <span class="text-xs font-semibold text-amber-700 bg-amber-100 px-2.5 py-1 rounded-full">Pending</span>
                        @endif
                        <input type="checkbox" name="{{ $field }}" value="1" {{ ($client->$field ?? false) ? 'checked' : '' }}
                               class="w-5 h-5 rounded border-gray-300 text-blue-600 cursor-pointer">
                    </div>
                </label>
                @endforeach

                    {{-- Master declaration --}}
                    <label class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-gray-50 bg-gray-50 transition">
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-gray-800">Master declaration — physical signature</p>
                            <p class="text-xs text-gray-400">Signed physical copy must be obtained and uploaded</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if($client->decl_master_signed)
                            <span class="text-xs font-semibold text-green-700 bg-green-100 px-2.5 py-1 rounded-full">Signed</span>
                            @else
                            <span class="text-xs font-semibold text-red-700 bg-red-100 px-2.5 py-1 rounded-full">Not received</span>
                            @endif
                            <input type="checkbox" name="decl_master_signed" value="1" {{ $client->decl_master_signed ? 'checked' : '' }}
                                   class="w-5 h-5 rounded border-gray-300 text-blue-600 cursor-pointer">
                        </div>
                    </label>
                </div>
            </div>
        </form>
    @endif
    </div>

</div>{{-- end tabs --}}

@push('scripts')
<script>
function screeningProgress({ subjects, screenUrl, saveUrl, csrf }) {
    return {
        subjects,
        screenUrl,
        saveUrl,
        csrf,
        running: false,
        done: false,
        currentIndex: -1,
        results: [],
        overallMatch: false,
        screenError: null,

        async start() {
            this.running = true;
            this.done = false;
            this.results = [];
            this.overallMatch = false;
            this.screenError = null;

            for (let i = 0; i < this.subjects.length; i++) {
                this.currentIndex = i;
                const subject = this.subjects[i];

                // 1 second delay between subjects
                if (i > 0) await new Promise(r => setTimeout(r, 1000));

                try {
                    const resp = await fetch(this.screenUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                        body: JSON.stringify({ type: subject.type, name: subject.name }),
                    });
                    const data = await resp.json();
                    if (data.success) {
                        this.results[i] = { name: subject.name, role: subject.role, summary: data.summary };
                        if (data.summary.status === 'match') this.overallMatch = true;
                    } else {
                        this.running = false;
                        this.screenError = 'Screening service unavailable for ' + subject.name + '. Please try again.';
                        return;
                    }
                } catch(e) {
                    this.running = false;
                    this.screenError = 'Network error while screening ' + subject.name + '. Please try again.';
                    return;
                }
                // Force Alpine reactivity
                this.results = [...this.results];
            }

            // Save combined results
            const saveResp = await fetch(this.saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                body: JSON.stringify({ all_results: this.results }),
            });
            const saveData = await saveResp.json();
            if (!saveData.success) {
                this.running = false;
                this.screenError = saveData.error || 'Failed to save screening results. Please try again.';
                return;
            }

            this.running = false;
            this.done = true;

            // Reload page after 2 seconds to show updated results
            setTimeout(() => {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', 'screening');
                window.location.href = url.toString();
            }, 2000);
        },

        reset() {
            this.running = false;
            this.done = false;
            this.currentIndex = -1;
            this.results = [];
            this.overallMatch = false;
            this.screenError = null;
        }
    }
}
</script>
@endpush

@endsection

