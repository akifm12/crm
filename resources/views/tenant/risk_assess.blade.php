@extends('layouts.tenant')

@section('title', 'Risk Assessment — ' . $client->displayName())
@section('page-title', 'Risk Assessment')
@section('page-subtitle', $client->displayName())

@section('content')

@php
$isCorporate = $client->client_type !== 'individual';
$isCsp = \App\Support\ClientWorkflow::enabled($tenant);   // company services ask about services, not metals
$saved = $client->risk_assessment_data ?? [];
// A person's own assessment is shown as saved; otherwise the marks come from the records
$manual = !\App\Support\RiskAssessor::isAutomatic($client);
$fv = fn($key, $default = null) => $manual ? ($saved['factors'][$key] ?? $default) : $default;
@endphp

<form method="POST" action="{{ route('tenant.risk.save', [$tenant->slug, $client->id]) }}" x-data="riskForm()" @change="read()">
@if($errors->any())
<div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-xl">
    <p class="text-sm font-semibold text-red-700 mb-2">Please fix the following:</p>
    <ul class="text-sm text-red-600 space-y-1 list-disc list-inside">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif
@csrf

{{-- Client info header --}}
<div class="bg-white rounded-xl border border-gray-200 p-5 mb-5 flex items-center justify-between flex-wrap gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-lg font-bold text-blue-700">
            {{ strtoupper(substr($client->displayName(), 0, 1)) }}
        </div>
        <div>
            <h2 class="text-base font-bold text-gray-900">{{ $client->displayName() }}</h2>
            <p class="text-sm text-gray-500">
                {{ $isCorporate ? ($client->trade_license_no ?? 'No licence') : ($client->nationality ?? '') }}
                @if($client->risk_assessment_data)
                · Last assessed {{ $client->risk_assessed_at?->format('d M Y') }} by {{ $client->risk_assessment_data['assessed_by'] ?? '—' }}
                @endif
            </p>
        </div>
    </div>
    <div class="flex items-center gap-3 flex-wrap">
        @if($client->risk_rating)
        <span class="inline-flex px-3 py-1.5 rounded-full text-sm font-bold {{ $client->riskBadgeColor() }}">
            Current: {{ ucfirst($client->risk_rating) }} risk
        </span>
        <a href="{{ route('tenant.clients.risk.pdf', [$tenant->slug, $client->id]) }}"
           class="px-3 py-1.5 text-xs font-medium text-indigo-700 border border-indigo-200 rounded-lg hover:bg-indigo-50">Print assessment (PDF)</a>
        @endif
    </div>
</div>

{{-- Score display (stays on screen while the factors are changed) --}}
<div class="bg-white rounded-xl border border-gray-200 px-5 pt-3 pb-7 mb-4 sticky top-0 z-20 shadow-sm">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Overall risk score</p>
            <div class="flex items-center gap-3">
                <p class="text-3xl font-bold font-mono" :class="scoreColor" x-text="score.toFixed(2)">—</p>
                <div>
                    <p class="text-sm font-bold" :class="scoreColor" x-text="suggestedRating.toUpperCase() + ' RISK'"></p>
                    <p class="text-xs text-gray-400">Suggested rating</p>
                </div>
            </div>
        </div>
        <div class="flex gap-6 text-center">
            <div><p class="text-xs text-gray-400 mb-1">Customer (30%)</p><p class="text-lg font-bold font-mono text-gray-700" x-text="catScores.customer.toFixed(1)">—</p></div>
            <div><p class="text-xs text-gray-400 mb-1">Geographic (25%)</p><p class="text-lg font-bold font-mono text-gray-700" x-text="catScores.geographic.toFixed(1)">—</p></div>
            <div><p class="text-xs text-gray-400 mb-1">{{ $isCsp ? 'Service' : 'Product' }} (20%)</p><p class="text-lg font-bold font-mono text-gray-700" x-text="catScores.{{ $isCsp ? 'service' : 'product' }}.toFixed(1)">—</p></div>
            <div><p class="text-xs text-gray-400 mb-1">Transaction (15%)</p><p class="text-lg font-bold font-mono text-gray-700" x-text="catScores.transaction.toFixed(1)">—</p></div>
            <div><p class="text-xs text-gray-400 mb-1">Channel (5%)</p><p class="text-lg font-bold font-mono text-gray-700" x-text="catScores.channel.toFixed(1)">—</p></div>
            @unless($isCsp)
            <div><p class="text-xs text-gray-400 mb-1">Supply chain (5%)</p><p class="text-lg font-bold font-mono text-gray-700" x-text="catScores.supply_chain.toFixed(1)">—</p></div>
            @endunless
        </div>
    </div>
    <p class="mt-2 text-xs font-semibold" :class="scoreColor" x-show="raisedBy.length" x-cloak
       x-text="'Raised to ' + suggestedRating.toUpperCase() + ' because of: ' + raisedBy.join(', ')"></p>
    {{-- Score bar --}}
    <div class="mt-2 bg-gradient-to-r from-green-200 via-amber-200 to-red-300 rounded-full h-3 relative">
        <div class="absolute top-1/2 -translate-y-1/2 w-4 h-4 rounded-full bg-white border-2 border-gray-700 shadow transition-all"
             :style="'left: calc(' + ((score - 1) / 2 * 100) + '% - 8px)'"></div>
        <div class="absolute -bottom-5 left-0 text-xs text-gray-400">1.0 Low</div>
        <div class="absolute -bottom-5 left-1/2 -translate-x-1/2 text-xs text-gray-400">2.0 Medium</div>
        <div class="absolute -bottom-5 right-0 text-xs text-gray-400">3.0 High</div>
    </div>
</div>

{{-- Risk factor sections --}}
<p class="text-xs text-gray-500 mb-2">Marks come from the client's answers, declarations, screening and transactions. A factor with nothing on record is left blank and is not scored.</p>
<div class="space-y-3">

    @foreach(\App\Support\RiskFactors::sections($client, $isCsp) as $section)
    @include('tenant._risk_section', $section + ['saved' => $fv])
    @endforeach

</div>

{{-- Override + notes section --}}
<div class="bg-white rounded-xl border border-gray-200 p-5 mt-5 space-y-4">
    <h3 class="text-sm font-semibold text-gray-700 pb-2 border-b border-gray-100">Assessment conclusion</h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-2">Suggested risk rating</label>
            <p class="text-xs text-gray-400 mb-2">System-calculated based on the selected risk factors above.</p>
            <div class="flex gap-3">
                @foreach(['low'=>['Low risk','green'],'medium'=>['Medium risk','amber'],'high'=>['High risk','red']] as $v=>[$l,$c])
                <div class="flex-1 rounded-xl p-3 text-center border-2"
                     :class="suggestedRating === '{{ $v }}'
                         ? 'border-{{ $c }}-400 bg-{{ $c }}-50'
                         : 'border-gray-200 bg-gray-50 opacity-50'">
                    <span class="text-sm font-semibold text-{{ $c }}-700">{{ $l }}</span>
                </div>
                @endforeach
            </div>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Next KYC review date</label>
            <input type="date" name="next_review_date"
                   value="{{ $client->next_review_date?->format('Y-m-d') }}"
                   class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            <p class="text-xs text-gray-400 mt-1">High risk: 1 year · Medium: 2 years · Low: 3 years</p>
        </div>
    </div>

    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Risk notes & observations</label>
        <textarea name="risk_notes" rows="3"
                  class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
                  placeholder="Any additional observations, red flags, or notes for this assessment…">{{ $client->risk_notes }}</textarea>
    </div>
</div>

{{-- Actions --}}
<div class="flex items-center justify-between mt-5">
    <a href="{{ route('tenant.risk', $tenant->slug) }}"
       class="px-5 py-2.5 text-sm font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50">
        ← Back to risk register
    </a>
    <button type="submit"
            class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        Save risk assessment
    </button>
</div>

</form>

<script>
function riskForm() {
    return {
        weights: { customer:0.30, geographic:0.25, {{ $isCsp ? 'service' : 'product' }}:0.20, transaction:0.15, channel:0.05{{ $isCsp ? '' : ', supply_chain:0.05' }} },

        picked: {},
        form: null,
        init() { this.form = this.$el; this.read(); },
        read() {
            this.picked = Object.fromEntries([...this.form.querySelectorAll('input[name^="factors["]:checked')]
                .map(i => [i.name.slice(8, -1), parseFloat(i.value)]));
        },

        get catScores() {
            const cats = {};
            for (const cat in this.weights) {
                const vals = Object.entries(this.picked).filter(([k, v]) => k.startsWith(cat + '_') && v > 0).map(([, v]) => v);
                cats[cat]    = vals.length ? vals.reduce((a,b) => a+b, 0) / vals.length : 0;
            }
            return cats;
        },

        rules: @json(['high' => \App\Support\RiskRules::FORCES_HIGH, 'medium' => \App\Support\RiskRules::FORCES_MEDIUM]),
        triggered(list) { return Object.entries(list).filter(([k]) => this.picked[k] === 3).map(([, why]) => why); },
        get floor() {
            const high = this.triggered(this.rules.high), medium = this.triggered(this.rules.medium);
            if (high.length || medium.length >= 2) return {{ \App\Support\RiskRules::HIGH_SCORE }};
            return medium.length || this.picked.supply_chain_tfs === 2 ? {{ \App\Support\RiskRules::MEDIUM_SCORE }} : 0;
        },
        // only say "raised" when the average alone would have rated lower
        get raisedBy() {
            const rate = s => s >= 2.4 ? 3 : s >= 1.7 ? 2 : 1;
            return rate(this.floor) > rate(this.weighted) ? [...this.triggered(this.rules.high), ...this.triggered(this.rules.medium), ...(this.picked.supply_chain_tfs === 2 ? [@json(\App\Support\RiskRules::FLAGGED)] : [])] : [];
        },
        get score() { return Math.max(this.weighted, this.floor); },

        get weighted() {
            const cats = this.catScores;
            let total = 0, weight = 0;
            for (const [cat, w] of Object.entries(this.weights)) {
                if (cats[cat] > 0) { total += cats[cat] * w; weight += w; }
            }
            return weight > 0 ? total / weight : 1;
        },

        get suggestedRating() {
            const s = this.score;
            return s >= 2.4 ? 'high' : s >= 1.7 ? 'medium' : 'low';
        },

        get scoreColor() {
            return this.score >= 2.4 ? 'text-red-600' : this.score >= 1.7 ? 'text-amber-600' : 'text-green-600';
        },
    }
}
</script>

@endsection
