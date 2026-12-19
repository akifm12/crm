@extends('layouts.tenant')

@section('title', 'Review match — ' . $subject)

@section('content')
@php
    $status    = $case['status'] ?? null;
    $decided   = !empty($case['reviewed_at']);
    $threshold = $log->result['flag_threshold'] ?? 95;
    $hits      = array_values(array_filter($log->result['raw']['results'] ?? $log->result['hits'] ?? [],
                     fn ($h) => ($h['matchScore'] ?? 0) > $threshold || !empty($h['familyCheck'])));
    $articles  = array_slice($case['media_results']['results'] ?? [], 0, 10);
    $pep       = array_slice($case['media_results']['pepResults'] ?? [], 0, 5);
    $label     = ['MARKED_AS_CLEAR' => 'Cleared', 'MARKED_AS_FAIL' => 'Confirmed match', 'MARKED_FOR_EDD' => 'Under review'][$status] ?? $status;
    $link      = fn ($url) => preg_match('#^https?://#i', (string) $url) ? $url : null;
@endphp

<div class="max-w-4xl mx-auto px-4 py-6">
    <a href="{{ $log->bullion_client_id ? route('tenant.clients.show', [$tenant->slug, $log->bullion_client_id]) . '?tab=screening' : route('tenant.screening', $tenant->slug) }}"
       class="text-sm text-blue-600 hover:underline">← Back</a>
    <h1 class="text-xl font-bold text-gray-900 mt-2">Review match: {{ $subject }}</h1>
    <p class="text-sm text-gray-500 mb-5">
        @if($log->client) {{ $log->client->displayName() }} · @endif
        Case <span class="font-mono">{{ $case['id'] }}</span> · Screened {{ $log->created_at->format('d M Y') }} ·
        <a href="{{ route('tenant.screening.log.pdf', [$tenant->slug, $log->id]) }}" target="_blank" class="text-blue-600 hover:underline">Full report ↗</a>
    </p>

    @foreach(['success' => 'green', 'error' => 'red'] as $key => $colour)
        @if(session($key))
        <div class="mb-4 px-4 py-3 bg-{{ $colour }}-50 border border-{{ $colour }}-200 rounded-lg text-sm text-{{ $colour }}-700">{{ session($key) }}</div>
        @endif
    @endforeach
    @if($errors->any())
    <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 p-5 mb-4">
        <h2 class="text-sm font-semibold text-gray-700 mb-3">Your record of this person</h2>
        <p class="text-sm text-gray-600">Date of birth: <strong>{{ $record?->dob?->format('d M Y') ?? 'not on file' }}</strong> ·
            Nationality: <strong>{{ $record->nationality ?? 'not on file' }}</strong> ·
            Passport: <strong>{{ $record->passport_number ?? 'not on file' }}</strong></p>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-5 mb-4">
        <h2 class="text-sm font-semibold text-gray-700 mb-3">List matches ({{ count($hits) }})</h2>
        @forelse($hits as $hit)
        <div class="py-2 border-t border-gray-100 first:border-0">
            <p class="text-sm font-medium text-gray-900">{{ $hit['name'] ?? '—' }}
                <span class="text-xs text-gray-500">{{ $hit['matchScore'] ?? '' }}% · {{ is_array($hit['list'] ?? null) ? ($hit['list']['name'] ?? '') : ($hit['list'] ?? '') }}</span></p>
                @if(!empty($hit['note']))<p class="text-xs text-amber-700 mt-1">{{ $hit['note'] }}</p>@endif
            <p class="text-xs text-gray-500">{{ $hit['reason'] ?? '' }}</p>
        </div>
        @empty
        <p class="text-xs text-gray-400">No flagged list entry.</p>
        @endforelse
    </div>

    @include('partials.pep_links', ['links' => $case['pep_links'] ?? []])
    <div class="bg-white rounded-xl border border-gray-200 p-5 mb-4">
        <h2 class="text-sm font-semibold text-gray-700 mb-3">News results</h2>
        @forelse(array_merge($articles, $pep) as $a)
        <div class="py-2 border-t border-gray-100 first:border-0">
            @if($link($a['url'] ?? null))
            <a href="{{ $link($a['url']) }}" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-blue-700 hover:underline">{{ $a['title'] ?? 'Article' }}</a>
            @else
            <p class="text-sm font-medium text-gray-900">{{ $a['title'] ?? 'Article' }}</p>
            @endif
            <p class="text-xs text-gray-500">{{ $a['source'] ?? '' }} · {{ $a['date'] ?? '' }}</p>
            <p class="text-xs text-gray-500">{{ $a['snippet'] ?? '' }}</p>
        </div>
        @empty
        <p class="text-xs text-gray-400">None.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-1">MLRO decision</h2>
        <p class="text-xs text-gray-500 mb-3">Current status: <strong>{{ $label }}</strong>@if($decided) · decided {{ \Illuminate\Support\Carbon::parse($case['reviewed_at'])->timezone('Asia/Dubai')->format('d M Y, H:i') }}@endif.
            Saved to Sentinel under your name.</p>
        <form method="POST" action="{{ route('tenant.screening.log.review.save', [$tenant->slug, $log->id]) }}">
            @csrf
            <label class="block text-xs font-medium text-gray-500 mb-1">Comments (required)</label>
            <textarea name="comments" rows="4" required maxlength="2000"
                      class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('comments', $case['review_comments'] ?? '') }}</textarea>

            <label class="block text-xs font-medium text-gray-500 mt-3 mb-1">If confirming a match, what is it based on?</label>
            <select name="fail_reason" class="px-3 py-1.5 text-sm border border-gray-200 rounded-lg bg-white">
                <option value="sanctions">Sanctions / PEP list</option>
                <option value="media">Adverse media</option>
                <option value="both">Both</option>
            </select>

            <div class="flex flex-wrap gap-2 mt-4">
                <button name="decision" value="MARKED_AS_CLEAR" class="px-4 py-2 text-sm font-semibold text-white bg-green-600 rounded-lg hover:bg-green-700">Clear (false match)</button>
                <button name="decision" value="MARKED_FOR_EDD" class="px-4 py-2 text-sm font-semibold text-amber-800 bg-amber-100 rounded-lg hover:bg-amber-200">Save, keep under review</button>
                <button name="decision" value="MARKED_AS_FAIL" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">Confirm match</button>
            </div>
        </form>
    </div>
</div>
@endsection
