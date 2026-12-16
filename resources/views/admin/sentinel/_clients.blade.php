{{-- Client list. $rows --}}
@php $day = fn ($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Dubai')->format('j M Y') : '—'; @endphp
<div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
            <tr><th class="px-4 py-3 text-left">Client</th><th class="px-4 py-3 text-left">Plan</th><th class="px-4 py-3 text-left">Renewal</th>
                <th class="px-4 py-3 text-right">Users</th><th class="px-4 py-3 text-right">Screenings</th><th class="px-4 py-3 text-right">ID scans this month</th>
                <th class="px-4 py-3 text-left">Last sign-in</th></tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
        @forelse ($rows as $c)
            <tr class="hover:bg-gray-50 cursor-pointer" onclick="location='{{ route('sentinel-admin.company', $c['id']) }}'">
                <td class="px-4 py-3"><a href="{{ route('sentinel-admin.company', $c['id']) }}" class="font-medium text-gray-900">{{ $c['name'] }}</a>
                    <p class="text-xs text-gray-500">{{ $c['contact'] ?? 'no users' }}</p></td>
                <td class="px-4 py-3">@include('admin.sentinel._plan', ['plan' => $c['plan']])
                    @if ($c['api_keys'])<span class="ml-1 text-xs text-gray-500">API key</span>@endif
                    @if ($c['last_order_status'] === 'awaiting_payment')<span class="ml-1 text-xs text-amber-600">order unpaid</span>@endif</td>
                <td class="px-4 py-3 text-gray-600">{{ $c['is_paying'] ? $day($c['expiry_date']) : '—' }}
                    @if ($c['is_paying'] && $c['days_left'] <= 60)
                        <span class="ml-1 text-xs font-medium {{ $c['days_left'] < 0 ? 'text-red-600' : 'text-amber-600' }}">{{ $c['days_left'] < -14 ? 'paused' : ($c['days_left'] < 0 ? 'expired' : $c['days_left'] . ' days') }}</span>
                    @endif</td>
                <td class="px-4 py-3 text-right text-gray-600">{{ $c['user_count'] }}</td>
                <td class="px-4 py-3 text-right text-gray-600">{{ number_format($c['screens_used']) }}</td>
                <td class="px-4 py-3 text-right text-gray-900">{{ number_format($c['scans_month']) }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $c['last_login'] ? \Carbon\Carbon::parse($c['last_login'])->diffForHumans() : 'never' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No clients here yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
