@extends('layouts.tenant')
@section('title', 'TFS notice — ' . $tenant->name)
@section('page-title', 'TFS notice')
@section('page-subtitle', Str::limit($notice->title, 90))

@section('content')
@if(session('success'))<div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-5 text-sm text-green-800">{{ session('success') }}</div>@endif
@if($errors->any())<div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-5 text-sm text-red-800">{{ $errors->first() }}</div>@endif

<div class="max-w-5xl space-y-5">
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="font-semibold text-gray-900">{{ $notice->title }}</p>
        <p class="text-xs text-gray-500 mt-1">{{ $notice->list_name }} · {{ $notice->press_ref }} · change dated {{ $notice->notice_date?->format('d M Y') }}
            @if($notice->link)· <a href="{{ $notice->link }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">read the notice</a>@endif</p>
        @unless($notice->listUpdated())
            <p class="text-xs text-amber-700 mt-2">The screening lists have not yet been updated with this change. It is checked again automatically once they are.</p>
        @endunless
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-gray-800">1. Customer check</p>
                <p class="mt-2"><span class="inline-flex px-3 py-1 rounded-lg text-sm font-semibold {{ $scan->badge() }}">{{ $scan->label() }}</span></p>
                <p class="text-xs text-gray-500 mt-2">{{ $scan->records_checked }} names checked from {{ $scan->clients_checked }} customers ({{ $scan->archived_checked }} archived), including shareholders, signatories and UBOs · {{ $scan->scanned_at->copy()->timezone('Asia/Dubai')->format('d M Y H:i') }}</p>
                @if($scan->result === 'not_screened')<p class="text-xs text-red-700 mt-1">There are no customers in the portal, so nothing could be checked. Search your own records and upload a screenshot on the survey page.</p>@endif
                @if($scan->result === 'incomplete')<p class="text-xs text-red-700 mt-1">Some entries in this notice carry no names here. Check the notice itself and upload a screenshot of your search on the survey page.</p>@endif
            </div>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('tenant.tfs.notice.rescan', [$tenant->slug, $notice->id]) }}">@csrf<button class="text-xs border border-gray-300 rounded-lg px-3 py-1.5">Check again</button></form>
                <a href="{{ route('tenant.tfs.notice.evidence', [$tenant->slug, $notice->id]) }}" class="text-xs bg-gray-800 text-white rounded-lg px-3 py-1.5">Download evidence PDF</a>
            </div>
        </div>

        @foreach($scan->matches ?? [] as $m)
        @if($loop->first || ($m['decision'] === 'ruled_out' && $scan->matches[$loop->index - 1]['decision'] !== 'ruled_out'))
            @if($m['decision'] === 'ruled_out')<p class="mt-5 text-xs font-semibold uppercase text-gray-400">Same name, ruled out on date of birth or nationality (no action needed)</p>@endif
        @endif
        <div class="mt-4 border rounded-lg {{ $m['decision'] === 'confirmed' ? 'border-red-300' : ($m['decision'] ? 'border-gray-200' : 'border-amber-300') }}">
            <div class="grid md:grid-cols-2 gap-4 p-4 text-sm">
                <div>
                    <p class="text-xs uppercase text-gray-400">Your record</p>
                    <p class="font-semibold text-gray-900">{{ $m['name'] }} @if($m['archived'])<span class="text-xs font-normal text-gray-500">(archived)</span>@endif</p>
                    <p class="text-xs text-gray-600">{{ $m['role'] }} · customer: {{ $m['client'] }}</p>
                    <p class="text-xs text-gray-600">Nationality / country: {{ $m['nationality'] ?: 'not recorded' }} · Born: {{ $m['dob'] ?: 'not recorded' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-400">On the list ({{ $m['ref'] }}, {{ $m['action'] }})</p>
                    <p class="font-semibold text-gray-900">{{ $m['listed'] }}</p>
                    <p class="text-xs text-gray-600">Matched on the exact full name: <span class="font-semibold">{{ $m['alias'] }}</span></p>
                    <p class="text-xs text-gray-600">Nationality: {{ implode(', ', $m['listed_nationality'] ?? []) ?: 'not given' }} · Born: {{ collect($m['listed_dob'] ?? [])->map(fn ($d) => strlen($d) === 10 ? \Carbon\Carbon::parse($d)->format('d M Y') : $d)->implode(' or ') ?: 'not given' }}</p>
                    @if(!empty($m['aliases']))<p class="text-xs text-gray-600 mt-1">Also known as: {{ implode('; ', $m['aliases']) }}</p>@endif
                    @if(!empty($m['comments']))<p class="text-xs text-gray-500 mt-1">UN comments: {{ $m['comments'] }}</p>@endif
                    @if($m['details'])<details class="text-xs text-gray-600"><summary class="cursor-pointer text-blue-600">Listing details</summary><pre class="whitespace-pre-wrap mt-1">{{ $m['details'] }}</pre></details>@endif
                </div>
            </div>
            <div class="border-t border-gray-100 p-4">
                @if($m['decision'] !== 'ruled_out')<p class="text-sm font-semibold text-gray-800 mb-1">{{ \App\Models\TfsScan::basis($m) }}</p>@endif
                @if($m['decision'])
                    <p class="text-sm {{ $m['decision'] === 'confirmed' ? 'text-red-700' : 'text-green-700' }} font-medium">{{ $m['decision'] === 'confirmed' ? 'Confirmed as the same party' : ($m['decision'] === 'ruled_out' ? 'Ruled out automatically' : 'Cleared: not the same party') }}</p>
                    <p class="text-xs text-gray-500">{{ $m['comment'] }} — {{ $m['by'] }}, {{ $m['at'] }}</p>
                @endif
                <details class="mt-1" @if(!$m['decision']) open @endif>
                    <summary class="text-xs text-blue-600 cursor-pointer">{{ $m['decision'] ? 'Change decision' : 'Decide' }}</summary>
                    <form method="POST" action="{{ route('tenant.tfs.notice.decide', [$tenant->slug, $notice->id]) }}" class="mt-2 flex flex-wrap gap-2">
                        @csrf<input type="hidden" name="key" value="{{ $m['key'] }}">
                        <input name="comment" required maxlength="1000" placeholder="Reason, e.g. different date of birth and nationality" class="flex-1 min-w-[16rem] border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
                        <button name="decision" value="cleared" class="text-xs bg-green-600 text-white rounded-lg px-3 py-1.5">Not the same party</button>
                        <button name="decision" value="confirmed" class="text-xs bg-red-600 text-white rounded-lg px-3 py-1.5">Same party</button>
                    </form>
                </details>
            </div>
        </div>
        @endforeach

        @if($scan->result === 'confirmed')
        <div class="mt-4 bg-red-50 border border-red-200 rounded-lg p-4 text-sm text-red-800">
            Freeze the funds and dealings without delay (within 24 hours), do not tell the customer, and report to the EOCN through goAML (Confirmed Name Match Report) within 5 business days.
        </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="text-sm font-semibold text-gray-800 mb-2">2. EOCN survey</p>
        @if($submission)
            <p class="text-sm text-gray-600">{{ $submission->survey_evidence_path ? 'Survey filed.' : 'Link saved, survey not yet filed.' }}
                <a href="{{ route('tenant.tfs.show', [$tenant->slug, $submission->id]) }}" class="text-blue-600 hover:underline">Open the survey record →</a></p>
        @else
            <form method="POST" action="{{ route('tenant.tfs.store', $tenant->slug) }}" class="flex flex-wrap gap-2">
                @csrf<input type="hidden" name="notice_id" value="{{ $notice->id }}">
                <input type="url" name="survey_url" required placeholder="Paste your unique survey link from the EOCN email" class="flex-1 min-w-[18rem] border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button class="bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-lg">Open survey</button>
            </form>
        @endif
    </div>

    <details class="bg-white rounded-xl border border-gray-200 p-5">
        <summary class="text-sm font-semibold text-gray-800 cursor-pointer">Names in this notice ({{ count($notice->entries) }})</summary>
        <ul class="mt-3 space-y-1 text-sm text-gray-700">
            @foreach($notice->entries as $e)
            <li><span class="text-xs text-gray-400">{{ $e['ref'] }} · {{ $e['action'] }}</span> <span class="font-medium">{{ $e['name'] ?: 'name not given' }}</span>
                @php $others = array_values(array_diff($e['names'] ?? [], [$e['name']])); @endphp
                @if($others)<span class="text-xs text-gray-500">— also: {{ implode('; ', $others) }}</span>@endif</li>
            @endforeach
        </ul>
    </details>
</div>
@endsection
