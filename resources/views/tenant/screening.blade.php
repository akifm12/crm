@extends('layouts.tenant')
@section('title', 'Screening — ' . $tenant->name)
@section('page-title', 'Screening')
@section('page-subtitle', 'AML & sanctions screening via Blue Arrow Sentinel')

@section('content')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- ── SEARCH FORM ──────────────────────────────────────────────────── --}}
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl border border-gray-200 p-5" x-data="{ type: '{{ old('entity_type', $client && $client->client_type === 'individual' ? 'individual' : ($client ? 'entity' : 'individual')) }}', number: @js(old('id_number', $client ? ($client->client_type !== 'individual' ? $client->trade_license_no : ($client->passport_number ?: $client->eid_number)) : '') ?? '') }">

            <h2 class="text-sm font-semibold text-gray-700 mb-4">Run screening</h2>

            {{-- Pre-loaded client notice --}}
            @if($client)
            <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                <p class="text-xs font-semibold text-blue-700 mb-1">Pre-loaded client</p>
                <p class="text-sm text-gray-800 font-medium">{{ $client->displayName() }}</p>
                <p class="text-xs text-gray-500 mt-0.5">
                    Result will be saved to this client's profile.
                    <a href="{{ route('tenant.clients.show', [$tenant->slug, $client->id]) }}" class="text-blue-600 hover:underline ml-1">View profile →</a>
                </p>
            </div>
            @endif

            <form method="POST" action="{{ route('tenant.screening.run', $tenant->slug) }}" class="space-y-4">
                @csrf

                @if($client)
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                @endif

                {{-- Same fields as the Sentinel app's screening form --}}
                @php
                    $entityDoc = $client && $client->client_type !== 'individual';
                    $personDoc = $client && $client->client_type === 'individual';
                    $usePassport = $personDoc && $client->passport_number;
                    $docNumber = $entityDoc ? $client->trade_license_no : ($usePassport ? $client->passport_number : ($personDoc ? $client->eid_number : ''));
                    $docExpiry = $entityDoc ? $client->trade_license_expiry : ($usePassport ? $client->passport_expiry : ($personDoc ? $client->eid_expiry : null));
                    $selectedCountry = old('country', $client ? ($client->country_of_incorporation ?? $client->nationality ?? 'United Arab Emirates') : '');
                    $input = 'w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white';
                    $label = 'block text-xs font-medium text-gray-600 mb-1';
                @endphp
                <div>
                    <label class="{{ $label }}">Type</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        @foreach(['individual' => 'Individual', 'entity' => 'Entity / Company', 'vessel' => 'Ship / Vessel', 'crypto' => 'Crypto wallet'] as $key => $text)
                        <button type="button" @click="type='{{ $key }}'"
                                :class="type==='{{ $key }}' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                                class="py-2 text-sm font-medium border rounded-lg transition">{{ $text }}</button>
                        @endforeach
                    </div>
                    <input type="hidden" name="entity_type" :value="type">
                </div>

                <div>
                    <label class="{{ $label }}">
                        <span x-text="{individual:'Full name', entity:'Company / entity name', vessel:'Ship name', crypto:'Wallet address'}[type]"></span>
                        <span class="text-red-500" x-show="type!=='vessel'">*</span>
                    </label>
                    <input type="text" name="search_query" :required="type!=='vessel'"
                           value="{{ old('search_query', $client ? ($client->client_type !== 'individual' ? $client->company_name : $client->full_name) : '') }}"
                           class="{{ $input }}">
                </div>

                <div x-show="type!=='crypto'">
                    <label class="{{ $label }}">
                        <span x-text="{individual:'Nationality', entity:'Country of incorporation', vessel:'Flag (optional)', crypto:''}[type]"></span>
                        <span class="text-red-500" x-show="type==='individual' || type==='entity'">*</span>
                    </label>
                    <select name="country" :required="type==='individual' || type==='entity'" class="{{ $input }}">
                        <option value="">Select country…</option>
                        @foreach($countries as $name)
                            <option value="{{ $name }}" {{ $selectedCountry === $name ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <fieldset x-show="type==='individual'" :disabled="type!=='individual'" class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Date of birth (optional)</label>
                        <input type="date" name="dob" value="{{ old('dob', $client?->dob?->format('Y-m-d') ?? '') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Passport / national ID (optional)</label>
                        <input type="text" name="id_number" x-model="number" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">ID expiry date <span class="text-red-500" x-show="number">*</span><span class="text-gray-400 font-normal" x-show="!number">(needed with a number)</span></label>
                        <input type="date" name="id_expiry" :required="type==='individual' && number" value="{{ old('id_expiry', $personDoc ? $docExpiry?->format('Y-m-d') : '') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Country of residence (optional)</label>
                        <select name="residence" class="{{ $input }}">
                            <option value="">Select country of residence…</option>
                            @foreach($countries as $name)
                                <option value="{{ $name }}" {{ old('residence') === $name ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                </fieldset>

                <fieldset x-show="type==='entity'" :disabled="type!=='entity'" class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Trade licence / incorporation no. (optional)</label>
                        <input type="text" name="id_number" x-model="number" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Licence expiry date <span class="text-red-500" x-show="number">*</span><span class="text-gray-400 font-normal" x-show="!number">(needed with a number)</span></label>
                        <input type="date" name="id_expiry" :required="type==='entity' && number" value="{{ old('id_expiry', $entityDoc ? $docExpiry?->format('Y-m-d') : '') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Date of incorporation (optional)</label>
                        <input type="date" name="dob" value="{{ old('dob') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Industry / sector (optional)</label>
                        <select name="industry" class="{{ $input }}">
                            <option value="">Select industry…</option>
                            @foreach(['Agriculture & Food Production','Automotive & Transportation','Aviation & Aerospace','Banking & Financial Services','Capital Markets & Investment','Chemicals & Petrochemicals','Construction & Real Estate','Consulting & Professional Services','Consumer Goods & Retail','Cryptocurrency & Digital Assets','Defence & Military','Education & Research','Energy — Oil & Gas','Energy — Renewables & Utilities','Engineering & Manufacturing','Entertainment & Media','Gaming & Gambling','Government & Public Sector','Healthcare & Pharmaceuticals','Hospitality & Tourism','Import / Export & Trading','Information Technology & Software','Insurance','Legal Services','Logistics & Supply Chain','Maritime & Shipping','Mining & Metals','Non-Governmental Organisation (NGO)','Private Equity & Venture Capital','Real Estate Investment','Telecommunications','Textiles & Apparel','Weapons & Arms Trade','Other'] as $industry)
                                <option value="{{ $industry }}" {{ old('industry') === $industry ? 'selected' : '' }}>{{ $industry }}</option>
                            @endforeach
                        </select>
                    </div>
                </fieldset>

                <fieldset x-show="type==='vessel'" :disabled="type!=='vessel'" class="space-y-1">
                    <label class="{{ $label }}">IMO number (best match)</label>
                    <input type="text" name="id_number" inputmode="numeric" value="{{ old('id_number') }}" placeholder="7 digits, e.g. 9288693" class="{{ $input }}">
                    <p class="text-xs text-gray-400">Enter the ship name, the IMO number, or both.</p>
                </fieldset>

                <div x-data="{ threshold: {{ (int) old('threshold', 65) }} }">
                    <label class="{{ $label }}">Match threshold: <span class="font-bold text-blue-600" x-text="threshold + '%'"></span></label>
                    <input type="range" name="threshold" min="40" max="95" x-model="threshold" class="w-full">
                </div>

                <button type="submit"
                        class="w-full py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    Run screening
                </button>
            </form>

            @if(session('error'))
            <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-lg text-xs text-red-700">
                {{ session('error') }}
            </div>
            @endif
        </div>
    </div>

    {{-- ── RESULTS ───────────────────────────────────────────────────────── --}}
    <div class="lg:col-span-2">

        @if(isset($result))

        {{-- Result header --}}
        <div class="rounded-xl border p-5 mb-5 {{ $result['status'] === 'match' ? 'bg-red-50 border-red-200' : 'bg-green-50 border-green-200' }}">
            <div class="flex items-center gap-3">
                @if($result['status'] === 'match')
                <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    @php $flag = $result['flag_reason'] ?? 'sanctions'; @endphp
                    <p class="font-bold text-red-800">
                        {{ ['adverse_media' => 'Adverse media found', 'pep_family' => 'Possible PEP family member'][$flag] ?? 'Potential match found' }}
                    </p>
                    <p class="text-sm text-red-600">
                        @if($flag === 'adverse_media')
                            {{ $result['media_hits'] }} adverse media article(s) for "{{ $query }}" — no sanctions list match
                        @elseif($flag === 'pep_family')
                            "{{ $query }}" may be related to a politically exposed person
                        @elseif($flag === 'sanctions_and_media')
                            {{ $result['total_hits'] }} sanctions hit(s) and {{ $result['media_hits'] }} adverse media article(s) for "{{ $query }}"
                        @else
                            {{ $result['total_hits'] }} hit(s) for "{{ $query }}"
                        @endif
                        — under review by Blue Arrow compliance
                    </p>
                    @if($client)
                    <p class="text-xs text-red-500 mt-0.5">Result saved to {{ $client->displayName() }}'s profile</p>
                    @endif
                </div>
                @else
                <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <p class="font-bold text-green-800">Clear — no matches found</p>
                    <p class="text-sm text-green-600">No sanctions, PEP or adverse media hits for "{{ $query }}"</p>
                    @if($client)
                    <p class="text-xs text-green-600 mt-0.5">Result saved to {{ $client->displayName() }}'s profile</p>
                    @endif
                </div>
                @endif
            </div>
        </div>

        {{-- Hits list --}}
        @include('partials.pep_links', ['links' => $result['pep_links'] ?? []])
        @if(!empty($result['hits']))
        <div class="bg-white rounded-xl border border-gray-200 mb-5">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700">Screening hits ({{ count($result['hits']) }})</h3>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach($result['hits'] as $hit)
                <div class="px-5 py-4">
                    <p class="font-semibold text-gray-800">{{ $hit['name'] ?? 'Unknown' }}</p>
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        @if(!empty($hit['type']))
                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">{{ $hit['type'] }}</span>
                        @endif
                        @if(!empty($hit['riskLevel']))
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $hit['riskLevel']==='CRITICAL' ? 'bg-red-100 text-red-700' : ($hit['riskLevel']==='HIGH' ? 'bg-orange-100 text-orange-700' : 'bg-amber-100 text-amber-700') }}">
                            {{ $hit['riskLevel'] }}
                        </span>
                        @endif
                        @if(!empty($hit['list']['name']))
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $hit['list']['name'] }}</span>
                        @endif
                        @if(!empty($hit['matchScore']))
                        <span class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full">{{ $hit['matchScore'] }}% match</span>
                        @endif
                        @if(!empty($hit['note']))<span class="text-xs bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full">{{ $hit['note'] }}</span>@endif
                        @if(!empty($hit['matchType']))
                        <span class="text-xs bg-purple-50 text-purple-600 px-2 py-0.5 rounded-full">{{ ucfirst($hit['matchType']) }}</span>
                        @endif
                    </div>
                    @if(!empty($hit['programs']) && is_array($hit['programs']))
                    <p class="text-xs text-gray-500 mt-1">{{ implode(', ', $hit['programs']) }}</p>
                    @endif
                    @if(!empty($hit['reason']))
                    <p class="text-xs text-gray-400 mt-0.5">{{ $hit['reason'] }}</p>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Action buttons --}}
        <div class="flex flex-wrap gap-3 mt-2">
            @if($client)
            <a href="{{ route('tenant.clients.screening.pdf', [$tenant->slug, $client->id]) }}"
               target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Download screening report
            </a>
            <a href="{{ route('tenant.clients.show', [$tenant->slug, $client->id]) }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-blue-600 border border-blue-200 rounded-lg hover:bg-blue-50 transition">
                ← Back to {{ $client->displayName() }}'s profile
            </a>
            @elseif(isset($logId))
                @if($result['status'] === 'match')
                <span class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-amber-800 bg-amber-50 border border-amber-200 rounded-lg">
                    EDD — under review by Blue Arrow compliance
                </span>
                @endif
                <a href="{{ route('tenant.screening.log.pdf', [$tenant->slug, $logId]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Download screening report
                </a>
            @endif
        </div>

        @else

        {{-- Empty state --}}
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-16 text-center">
            <div class="w-16 h-16 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <p class="text-gray-500 font-medium mb-1">No screening run yet</p>
            <p class="text-sm text-gray-400">Enter a name and run a screening to see results here.</p>
            <p class="text-xs text-gray-400 mt-3">Screens against UN, OFAC, EU, UAE and other sanctions lists.</p>
        </div>

        @endif
    </div>
</div>

{{-- ── SCREENING HISTORY ─────────────────────────────────────────────── --}}
<div class="mt-8">
    <div class="bg-white rounded-xl border border-gray-200">

        {{-- Header + filters --}}
        <div class="px-5 py-4 border-b border-gray-100">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1">
                    <h2 class="text-sm font-semibold text-gray-700">Screening history</h2>
                    <p class="text-xs text-gray-400 mt-0.5">All KYC and ad-hoc screenings in one place</p>
                </div>
                <form method="GET" action="{{ route('tenant.screening', $tenant->slug) }}"
                      class="flex flex-wrap gap-2 items-center">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name..."
                           class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 w-44">
                    <select name="status"
                            class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All statuses</option>
                        <option value="clear"  {{ request('status') === 'clear'  ? 'selected' : '' }}>Clear</option>
                        <option value="match"  {{ request('status') === 'match'  ? 'selected' : '' }}>Match</option>
                    </select>
                    <select name="source"
                            class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All sources</option>
                        <option value="adhoc" {{ request('source') === 'adhoc' ? 'selected' : '' }}>Ad-hoc</option>
                        <option value="kyc"   {{ request('source') === 'kyc'   ? 'selected' : '' }}>KYC</option>
                    </select>
                    <button type="submit"
                            class="px-3 py-1.5 text-xs font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        Filter
                    </button>
                    @if(request('search') || request('status') || request('source'))
                    <a href="{{ route('tenant.screening', $tenant->slug) }}"
                       class="px-3 py-1.5 text-xs text-gray-500 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                        Clear
                    </a>
                    @endif
                </form>
            </div>
        </div>

        @if(isset($logs) && $logs->isEmpty())
        <div class="px-5 py-12 text-center text-sm text-gray-400">
            No screenings recorded yet. Run a screening above to start building history.
        </div>
        @elseif(isset($logs))

        {{-- Log table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 bg-gray-50 border-b border-gray-100">
                        <th class="px-5 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Name screened</th>
                        <th class="px-4 py-3 font-medium">Client</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Source</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Hits</th>
                        <th class="px-4 py-3 font-medium">Reference</th>
                        <th class="px-4 py-3 font-medium">By</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($logs as $log)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-5 py-3 text-xs text-gray-500 whitespace-nowrap">
                            {{ $log->created_at->format('d M Y') }}<br>
                            <span class="text-gray-400">{{ $log->created_at->format('H:i') }}</span>
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-800 max-w-[200px] truncate">
                            {{ $log->query }}
                            @if($log->source === 'kyc' && !empty($log->result['subject_name']) && $log->result['subject_name'] !== $log->query)
                            <br><span class="text-xs font-normal text-gray-400">{{ $log->result['subject_name'] }} ({{ $log->result['subject_role'] ?? '' }})</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            @if($log->client)
                            <a href="{{ route('tenant.clients.show', [$tenant->slug, $log->client->id]) }}"
                               class="text-blue-600 hover:underline">
                                {{ $log->client->displayName() }}
                            </a>
                            @else
                            <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500 capitalize">{{ $log->entity_type }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium
                                {{ $log->source === 'kyc' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                                {{ $log->source === 'kyc' ? 'KYC' : 'Ad-hoc' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $log->eddStatusBadge() }}">
                                {{ $log->eddStatusLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            {{ $log->total_hits > 0 ? $log->total_hits : '—' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-400 font-mono">
                            {{ $log->reference ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            {{ $log->screener?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($log->status === 'clear' && !empty($log->result['carried_from']))
                            <span class="text-xs text-gray-500 mr-2">Cleared earlier ({{ $log->result['carried_from']['case_id'] }}), nothing new</span>
                            @elseif(($log->result['sentinel_status'] ?? null) === 'MARKED_FOR_EDD')
                            <a href="{{ route('tenant.screening.log.review', [$tenant->slug, $log->id]) }}" class="text-xs text-amber-700 font-semibold hover:underline mr-2">Review</a>
                            @endif
                            @if($log->bullion_client_id && empty($log->result['case_id']))
                            <a href="{{ route('tenant.clients.screening.pdf', [$tenant->slug, $log->bullion_client_id]) }}"
                               target="_blank" class="text-xs text-blue-600 hover:underline whitespace-nowrap">PDF ↗</a>
                            @else
                            <a href="{{ route('tenant.screening.log.pdf', [$tenant->slug, $log->id]) }}"
                               target="_blank" class="text-xs text-blue-600 hover:underline whitespace-nowrap">PDF ↗</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($logs->hasPages())
        <div class="px-5 py-3 border-t border-gray-100">
            {{ $logs->links() }}
        </div>
        @endif

        @endif
    </div>
</div>

@endsection
