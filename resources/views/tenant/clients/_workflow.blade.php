{{-- Onboarding progress on the client page. $client, $tenant --}}
@php
    $steps = \App\Support\ClientWorkflow::steps($client, $tenant);
    $next = collect($steps)->firstWhere('done', false);
    $doneCount = collect($steps)->where('done', true)->count();
    $blockers = \App\Support\ClientWorkflow::blockers($client, $tenant);
@endphp
<div class="bg-white rounded-xl border border-gray-200 p-5 mb-5">
    <div class="flex items-center justify-between gap-3 mb-4">
        <h3 class="text-sm font-semibold text-gray-800">Onboarding progress</h3>
        <span class="text-xs text-gray-500">{{ $doneCount }} of {{ count($steps) }} steps done</span>
    </div>

    <ol class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
        @foreach ($steps as $i => $s)
            @php $current = $next && $next['key'] === $s['key']; @endphp
            <li>
                <a href="{{ $s['url'] }}" class="block rounded-lg border p-3 h-full transition
                    {{ $s['done'] ? 'border-green-200 bg-green-50 hover:border-green-400' : ($current ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500' : 'border-gray-200 hover:border-blue-300') }}">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold
                        {{ $s['done'] ? 'bg-green-600 text-white' : ($current ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500') }}">{{ $s['done'] ? '✓' : $i + 1 }}</span>
                    <p class="mt-2 text-xs font-semibold {{ $s['done'] ? 'text-green-800' : ($current ? 'text-blue-800' : 'text-gray-500') }}">{{ $s['label'] }}</p>
                </a>
            </li>
        @endforeach
    </ol>

    @if ($next)
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-gray-50 px-4 py-3">
            <p class="text-sm text-gray-700"><span class="font-semibold">Next: {{ $next['label'] }}.</span> {{ $next['detail'] }}</p>
            @if ($next['key'] === 'approve' && ! $blockers)
                <form method="POST" action="{{ route('tenant.clients.status', [$tenant->slug, $client->id]) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="active">
                    <button class="px-4 py-2 text-sm font-semibold text-white bg-green-600 rounded-lg hover:bg-green-700">Approve client</button>
                </form>
            @else
                <a href="{{ $next['url'] }}" class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">{{ $next['action'] }} →</a>
            @endif
        </div>
    @else
        <p class="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800">Onboarding complete. This client is approved.</p>
    @endif

    @if ($client->status === 'active' && $blockers)
        <p class="mt-2 text-xs text-amber-700">Approved, but these now need attention: {{ implode(', ', $blockers) }}.</p>
    @endif
</div>
