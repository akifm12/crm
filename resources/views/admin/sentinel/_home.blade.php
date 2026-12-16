{{-- Home: headline counts, then only what needs attention. $h, $plans --}}
@php
    $day = fn ($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Dubai')->format('j M Y') : '—';
    $monthName = fn ($m) => \Carbon\Carbon::parse($m . '-01')->format('F Y');
    $quiet = ! $h['expiring'] && ! $h['open_orders'] && ! $h['key_requests'] && ! $h['enquiries'] && ! $h['new_trials'];
@endphp

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach (['trial' => 'Trial sign-ups', 'paying' => 'Paying clients', 'api' => 'API clients', 'portal' => 'Portal tenants'] as $key => $label)
        <a href="{{ route('sentinel-admin.index', ['tab' => 'clients', 'group' => $key]) }}" class="bg-white rounded-xl border border-gray-200 p-4 hover:border-blue-300">
            <p class="text-xs font-medium text-gray-500">{{ $label }}</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($h['counts'][$key]) }}</p>
        </a>
    @endforeach
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @foreach (['this_month' => 'so far', 'last_month' => ''] as $key => $suffix)
        @if ($b = $h[$key])
            <a href="{{ route('sentinel-admin.index', ['tab' => 'idscans', 'month' => $b['month']]) }}" class="bg-white rounded-xl border border-gray-200 p-4 hover:border-blue-300">
                <p class="text-xs font-medium text-gray-500">ID scan bill, {{ $monthName($b['month']) }} {{ $suffix }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">AED {{ number_format($b['amount'], 2) }}</p>
                <p class="text-xs text-gray-500">{{ number_format($b['scans']) }} scans, before VAT</p>
            </a>
        @endif
    @endforeach
</div>

<div class="bg-white rounded-xl border border-gray-200">
    <h2 class="px-5 py-3 text-sm font-semibold text-gray-700 border-b border-gray-100">Subscriptions expiring in the next {{ $h['window'] }} days</h2>
    @forelse ($h['expiring'] as $c)
        <a href="{{ route('sentinel-admin.company', $c['id']) }}" class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-gray-50">
            <span class="text-sm text-gray-900">{{ $c['name'] }} <span class="text-gray-500">· {{ $plans[$c['plan']] ?? $c['plan'] }} · {{ $day($c['expiry_date']) }}</span></span>
            <span class="text-sm font-medium {{ $c['days_left'] < 0 ? 'text-red-600' : 'text-amber-600' }}">
                {{ $c['days_left'] < -14 ? 'paused' : ($c['days_left'] < 0 ? 'expired, in grace period' : $c['days_left'] . ' days left') }}</span>
        </a>
    @empty
        <p class="px-5 py-4 text-sm text-gray-500">None.@if ($n = $h['next_renewal']) Next renewal: {{ $n['name'] }}, {{ $day($n['expiry_date']) }}.@endif</p>
    @endforelse
    <p class="px-5 py-2 text-xs text-gray-500 border-t border-gray-100">Clients are emailed automatically 30 and 7 days before, on expiry and when the service pauses. aml@bluearrow.ae gets a summary of what was sent.</p>
</div>

@if ($h['open_orders'])
    <div class="bg-white rounded-xl border border-gray-200">
        <h2 class="px-5 py-3 text-sm font-semibold text-gray-700 border-b border-gray-100">Orders awaiting payment</h2>
        @foreach ($h['open_orders'] as $o)
            <a href="{{ route('sentinel-admin.index', ['tab' => 'orders']) }}" class="px-5 py-3 flex items-center justify-between hover:bg-gray-50">
                <span class="text-sm text-gray-900">#{{ $o['id'] }} {{ $o['legal_name'] }} <span class="text-gray-500">· {{ $plans[$o['plan']] ?? $o['plan'] }}</span></span>
                <span class="text-sm font-medium text-gray-700">AED {{ number_format($o['total_aed'], 2) }}</span>
            </a>
        @endforeach
    </div>
@endif

@if ($h['new_trials'])
    <div class="bg-white rounded-xl border border-gray-200">
        <h2 class="px-5 py-3 text-sm font-semibold text-gray-700 border-b border-gray-100">New trial sign-ups (last 30 days)</h2>
        @foreach ($h['new_trials'] as $u)
            <a href="{{ route('sentinel-admin.index', ['tab' => 'signups']) }}" class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-gray-50">
                <span class="text-sm text-gray-900">{{ $u['full_name'] }} <span class="text-gray-500">· {{ $u['email'] }} · {{ $u['company_name'] }}</span></span>
                <span class="text-xs text-gray-500">{{ $day($u['created_at']) }}</span>
            </a>
        @endforeach
    </div>
@endif

@if ($h['enquiries'] || $h['key_requests'])
    <div class="bg-white rounded-xl border border-gray-200">
        <h2 class="px-5 py-3 text-sm font-semibold text-gray-700 border-b border-gray-100">Requests</h2>
        @if ($h['enquiries'])
            <a href="{{ route('sentinel-admin.index', ['tab' => 'enquiries']) }}" class="block px-5 py-3 text-sm text-gray-900 hover:bg-gray-50">Plan enquiries in the last 30 days: {{ count($h['enquiries']) }} →</a>
        @endif
        @if ($h['key_requests'])
            <a href="{{ route('sentinel-admin.index', ['tab' => 'requests']) }}" class="block px-5 py-3 text-sm text-gray-900 hover:bg-gray-50">API key requests waiting: {{ $h['key_requests'] }} →</a>
        @endif
    </div>
@endif

@if ($quiet)<p class="text-sm text-gray-500">Nothing needs your attention today.</p>@endif
<p class="text-xs text-gray-500">Past items: <a href="{{ route('sentinel-admin.index', ['tab' => 'enquiries']) }}" class="text-blue-600 hover:underline">enquiries</a>
    · <a href="{{ route('sentinel-admin.index', ['tab' => 'orders']) }}" class="text-blue-600 hover:underline">orders</a>
    · <a href="{{ route('sentinel-admin.index', ['tab' => 'requests']) }}" class="text-blue-600 hover:underline">API requests</a></p>
