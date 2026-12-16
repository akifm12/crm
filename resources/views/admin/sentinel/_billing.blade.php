{{-- Monthly bill: ID scans read in Sentinel × price. $b, $media, $tm --}}
@php
    $month  = $b['month'];
    $months = collect($b['months'] ?? [])->push(now('Asia/Dubai')->format('Y-m'))->unique()->sortDesc()->values();
    $rows   = collect($b['clients']);
@endphp
<form method="GET" class="flex flex-wrap items-end gap-3">
    <input type="hidden" name="tab" value="idscans">
    <label class="text-xs text-gray-500">Month
        <select name="month" onchange="this.form.submit()" class="block mt-1 px-3 py-2 text-sm border border-gray-200 rounded-lg">
            @foreach ($months as $m)<option value="{{ $m }}" @selected($m === $month)>{{ \Carbon\Carbon::parse($m . '-01')->format('F Y') }}</option>@endforeach
        </select>
    </label>
    <a href="{{ route('sentinel-admin.idscans.export', ['month' => $month]) }}"
       class="ml-auto px-3 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700">⬇ Download bill (CSV)</a>
</form>
<p class="text-xs text-gray-500">AED {{ number_format($b['price'], 2) }} per ID scan read in Sentinel, plus 5% VAT. Calendar month, UAE time. Documents that could not be read are not billed. Scans by Blue Arrow's own and demo accounts are shown but not charged.</p>
<div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs text-gray-500 uppercase text-left">
            <tr><th class="px-4 py-2">Client and users</th><th class="px-4 py-2 text-right">Scans</th><th class="px-4 py-2 text-right">Amount</th>
                <th class="px-4 py-2 text-right">VAT</th><th class="px-4 py-2 text-right">Total (AED)</th><th class="px-4 py-2"></th></tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($rows as $c)
                @php $vat = round($c['amount'] * config('sentinel.vat_rate'), 2); @endphp
                <tr class="align-top">
                    <td class="px-4 py-2"><a href="{{ route('sentinel-admin.company', $c['id']) }}" class="text-blue-600 hover:underline">{{ $c['name'] }}</a>
                        @if ($c['plan'] === 'PORTAL')<span class="ml-1 text-xs text-gray-400">portal tenant</span>@endif
                        @unless ($c['billed'])<span class="ml-1 text-xs text-gray-400">not billed</span>@endunless
                        @foreach ($c['users'] as $email => $n)<p class="text-xs text-gray-500">{{ $email }}: {{ $n }}</p>@endforeach</td>
                    <td class="px-4 py-2 text-right font-medium">{{ number_format($c['read']) }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format($c['amount'], 2) }}</td>
                    <td class="px-4 py-2 text-right text-gray-500">{{ number_format($vat, 2) }}</td>
                    <td class="px-4 py-2 text-right font-semibold">{{ number_format($c['amount'] + $vat, 2) }}</td>
                    <td class="px-4 py-2 text-right"><a href="{{ route('sentinel-admin.idscans.export', ['month' => $month, 'company' => $c['id']]) }}" class="text-xs text-blue-600 hover:underline">⬇ Scan list</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No ID scans in {{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }}.</td></tr>
            @endforelse
        </tbody>
        @if ($rows->isNotEmpty())
            <tfoot class="bg-gray-50 font-semibold">
                <tr><td class="px-4 py-2">Total billable</td><td class="px-4 py-2 text-right">{{ number_format($b['scans']) }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format($b['amount'], 2) }}</td><td class="px-4 py-2 text-right">{{ number_format($b['vat'], 2) }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format($b['amount'] + $b['vat'], 2) }}</td><td></td></tr>
            </tfoot>
        @endif
    </table>
</div>

{{-- Information only: not part of the bill --}}
<details class="bg-white rounded-xl border border-gray-200">
    <summary class="px-5 py-3 text-sm font-semibold text-gray-700 cursor-pointer">Other usage (not part of this bill)</summary>
    <div class="p-5 space-y-4 border-t border-gray-100 text-sm">
        <p class="text-gray-600">Our ID reading cost this month: <b>${{ number_format($rows->sum('cost_usd'), 2) }}</b></p>
        @if ($media)
            @foreach (['serper' => 'Serper (Google News)', 'newsdata' => 'Newsdata.io'] as $code => $label)
                <p class="text-gray-600">{{ $label }} searches this month: <b>{{ number_format(collect($media['monthly'])->where('service', $code)->sum(fn ($r) => (int) $r['calls'])) }}</b></p>
            @endforeach
        @endif
        @foreach ($tm ?? [] as $r)
            <p class="text-gray-600">Transaction monitoring, <a href="{{ route('sentinel-admin.company', $r['id']) }}" class="text-blue-600 hover:underline">{{ $r['name'] }}</a>:
                {{ number_format($r['this_month']) }} this month, {{ number_format($r['last_month']) }} last month</p>
        @endforeach
    </div>
</details>
