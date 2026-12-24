{{-- CSP dashboard: where to start, and what is waiting. $tenant, $sector --}}
@php
    $open = \App\Models\BullionClient::where('tenant_id', $tenant->id)->whereIn('status', ['pending', 'active'])
        ->with(['documents', 'shareholders', 'signatories'])->latest()->get()
        ->map(fn ($c) => ['client' => $c, 'next' => \App\Support\ClientWorkflow::next($c, $tenant),
                          'done' => collect(\App\Support\ClientWorkflow::steps($c, $tenant))->where('done', true)->count()])
        ->filter(fn ($r) => $r['next'])->sortByDesc('done')->values();
@endphp
<div class="bg-white rounded-xl border border-gray-200 p-5 mb-5">
    <h3 class="text-base font-bold text-gray-900">Start here: onboard a client</h3>
    <p class="text-sm text-gray-500 mt-0.5">Every client goes through the same six steps: details, documents, screening, risk rating, declarations, approval.</p>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div class="rounded-lg border border-gray-200 p-4">
            <p class="text-sm font-semibold text-gray-800">Fill in the client yourself</p>
            <p class="text-xs text-gray-500 mt-1 mb-3">Use this when you already have their details.</p>
            <a href="{{ route('tenant.clients.create', $tenant->slug) }}" class="inline-block px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">+ Add client</a>
        </div>
        <form method="POST" action="{{ route('tenant.fill.generate', $tenant->slug) }}" class="rounded-lg border border-gray-200 p-4">
            @csrf
            <p class="text-sm font-semibold text-gray-800">Send the client a form link</p>
            <p class="text-xs text-gray-500 mt-1 mb-3">They fill in their own details. Add an email to send it automatically.</p>
            <div class="flex flex-wrap gap-2">
                <select name="client_type" class="px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                    @foreach ($sector['client_types'] as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
                <input type="email" name="client_email" placeholder="Client email (optional)" class="flex-1 min-w-0 px-3 py-2 text-sm border border-gray-200 rounded-lg">
                <button class="px-4 py-2 text-sm font-semibold text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-50">Create link</button>
            </div>
        </form>
    </div>
</div>

@if ($open->isNotEmpty())
<div class="bg-white rounded-xl border border-gray-200 mb-5">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-gray-800">Your to-do list</h3>
        <span class="text-xs text-gray-500">{{ $open->count() }} client(s) waiting</span>
    </div>
    <ul class="divide-y divide-gray-100">
        @foreach ($open->take(8) as $r)
            <li class="px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <a href="{{ route('tenant.clients.show', [$tenant->slug, $r['client']->id]) }}" class="text-sm font-semibold text-gray-800 hover:text-blue-600">{{ $r['client']->displayName() }}</a>
                    <p class="text-xs text-gray-500">{{ $r['done'] }} of 6 done · {{ $r['next']['detail'] }}</p>
                </div>
                <a href="{{ $r['next']['url'] }}" class="px-3 py-1.5 text-xs font-semibold text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-50">{{ $r['next']['action'] }} →</a>
            </li>
        @endforeach
    </ul>
    @if ($open->count() > 8)
        <a href="{{ route('tenant.clients.index', $tenant->slug) }}" class="block px-5 py-2 text-xs text-blue-600 border-t border-gray-100">See all clients →</a>
    @endif
</div>
@endif

@include('tenant.fill._link_modal')
