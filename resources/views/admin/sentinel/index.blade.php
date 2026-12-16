@extends('layouts.admin')
@section('title', 'Sentinel — BlueArrow Portal')
@section('page-title', 'Sentinel')

@php
    $tabs = ['overview' => 'Home', 'clients' => 'Clients', 'idscans' => 'Billing'];
    // The detail lists are reached from those three
    $under = ['signups' => 'clients', 'users' => 'clients', 'log' => 'clients', 'enquiries' => 'overview',
              'orders' => 'overview', 'requests' => 'overview'];
    $active = $under[$tab] ?? $tab;
    $day  = fn ($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Dubai')->format('j M Y') : '—';
    $ago  = fn ($d) => $d ? \Carbon\Carbon::parse($d)->diffForHumans() : 'never';
    $clientOptions = collect($clients)->sortBy('name');
@endphp

@section('content')
<div class="space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500">Sentinel AML (<a href="https://aml.bluearrow.ae" target="_blank" class="text-blue-600 hover:underline">aml.bluearrow.ae</a>): clients, renewals and the monthly bill.</p>
        @if ($tab === 'clients')
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="px-3 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700">+ New client</button>
                <form x-show="open" x-cloak @click.outside="open = false" method="POST" action="{{ route('sentinel-admin.companies.store') }}"
                      class="absolute right-0 mt-2 w-72 bg-white border border-gray-200 rounded-xl shadow-lg p-4 space-y-3 z-20">
                    @csrf
                    <input name="name" required placeholder="Client name" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                    <select name="plan" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                        @foreach ($plans as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                    </select>
                    <button class="w-full py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700">Create client</button>
                </form>
            </div>
        @endif
    </div>

    {{-- Tabs --}}
    <nav class="flex flex-wrap gap-1 border-b border-gray-200">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('sentinel-admin.index', ['tab' => $key]) }}"
               class="px-4 py-2 text-sm font-medium -mb-px border-b-2 {{ $active === $key ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if (! $configured)
        <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800 border border-amber-200">SENTINEL_ADMIN_KEY is not set in the portal's .env.</div>
    @elseif ($data === null)
        <div class="rounded-md bg-red-50 p-4 text-sm text-red-800 border border-red-200">Sentinel could not be reached. Refresh in a minute; if it persists, check the Sentinel containers.</div>
    @else

    {{-- Client filters and search --}}
    @if (in_array($tab, ['signups', 'clients'], true))
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach ($groups as $key => $label)
                    @php $on = $tab === 'signups' ? $key === 'trial' : $key === $group; @endphp
                    <a href="{{ route('sentinel-admin.index', ['tab' => 'clients', 'group' => $key]) }}"
                       class="px-3 py-1.5 text-sm font-medium rounded-full border {{ $on ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-blue-300' }}">{{ $label }}</a>
                @endforeach
            </div>
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="group" value="{{ $group }}">
                <input name="q" value="{{ $q }}" placeholder="Search name, email or client…" class="w-64 px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button class="px-3 py-2 text-sm font-medium bg-gray-800 text-white rounded-lg">Search</button>
            </form>
        </div>
    @elseif ($tab === 'users')
        <form method="GET" class="flex gap-2">
            <input type="hidden" name="tab" value="users">
            <input name="q" value="{{ $q }}" placeholder="Search name, email or client…" class="w-72 px-3 py-2 text-sm border border-gray-200 rounded-lg">
            <button class="px-3 py-2 text-sm font-medium bg-gray-800 text-white rounded-lg">Search</button>
        </form>
    @endif

    {{-- ── HOME ─────────────────────────────────────────────────────────── --}}
    @if ($tab === 'overview')
        @include('admin.sentinel._home', ['h' => $data])
    @endif

    {{-- ── ENQUIRIES (the plan form on bluearrow.ae/sentinel) ─────────────── --}}
    @if ($tab === 'enquiries')
        <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                    <tr><th class="px-4 py-3 text-left">Received</th><th class="px-4 py-3 text-left">From</th><th class="px-4 py-3 text-left">Company</th>
                        <th class="px-4 py-3 text-left">Plan</th><th class="px-4 py-3 text-left">Sector</th><th class="px-4 py-3 text-left">Message</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($data as $e)
                    @php
                        [$head, $text] = array_pad(explode("\n\n", $e['message'], 2), 2, '');
                        preg_match('/Plan: (.*)/', $head, $p); preg_match('/Company: (.*)/', $head, $co); preg_match('/Sector: (.*)/', $head, $se);
                    @endphp
                    <tr class="align-top">
                        <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ \Carbon\Carbon::parse($e['created_at'])->timezone('Asia/Dubai')->format('j M Y, H:i') }}</td>
                        <td class="px-4 py-3"><p class="font-medium text-gray-900">{{ $e['name'] }}</p>
                            <a href="mailto:{{ $e['email'] }}" class="text-xs text-blue-600 hover:underline">{{ $e['email'] }}</a>
                            @if ($e['phone'])<p class="text-xs text-gray-500">{{ $e['phone'] }}</p>@endif</td>
                        <td class="px-4 py-3 text-gray-700">{{ trim($co[1] ?? '') }}</td>
                        <td class="px-4 py-3">@include('admin.sentinel._plan', ['plan' => ['Essential' => 'ESSENTIAL', 'Complete' => 'COMPLETE', 'Corporate API' => 'API', 'Premium data' => 'PREMIUM'][trim($p[1] ?? '')] ?? trim($p[1] ?? '—')])</td>
                        <td class="px-4 py-3 text-gray-600">{{ trim($se[1] ?? '') }}</td>
                        <td class="px-4 py-3 text-gray-600 max-w-md whitespace-pre-line">{{ \Illuminate\Support\Str::limit(trim($text), 600) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No enquiries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-500">Enquiries are also emailed to aml@bluearrow.ae, and the enquirer gets a confirmation.</p>
    @endif

    {{-- ── SIGN-UPS (trial users) ───────────────────────────────────────── --}}
    @if ($tab === 'signups')
        <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                    <tr><th class="px-4 py-3 text-left">Person</th><th class="px-4 py-3 text-left">Trial client</th><th class="px-4 py-3 text-left">Signed up</th>
                        <th class="px-4 py-3 text-left">Screenings</th><th class="px-4 py-3 text-left">Last sign-in</th><th class="px-4 py-3 text-right">Convert to a client</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($data as $u)
                    <tr class="{{ $u['is_active'] ? '' : 'opacity-50' }}">
                        <td class="px-4 py-3"><p class="font-medium text-gray-900">{{ $u['full_name'] }}</p><p class="text-xs text-gray-500">{{ $u['email'] }}</p></td>
                        <td class="px-4 py-3"><a href="{{ route('sentinel-admin.company', $u['company_id']) }}" class="text-blue-600 hover:underline">{{ $u['company_name'] }}</a></td>
                        <td class="px-4 py-3 text-gray-600">{{ $day($u['created_at']) }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $u['screen_count'] }} / {{ $u['quota'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $ago($u['last_login']) }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('sentinel-admin.users.convert', $u['id']) }}" class="inline-flex flex-wrap justify-end gap-2"
                                  onsubmit="return confirm('Create this client and move {{ $u['email'] }} and their screenings into it?')">
                                @csrf
                                <input name="company_name" required value="{{ $u['company_name'] === 'Trial' ? '' : $u['company_name'] }}" placeholder="Client name" class="w-48 px-2 py-1.5 text-sm border border-gray-200 rounded-lg">
                                <select name="plan" class="px-2 py-1.5 text-sm border border-gray-200 rounded-lg">
                                    @foreach ($plans as $code => $label)<option value="{{ $code }}" @selected($code === 'ESSENTIAL')>{{ $label }}</option>@endforeach
                                </select>
                                <button class="px-3 py-1.5 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700">Convert</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No trial sign-ups{{ $q ? ' match “' . $q . '”' : '' }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-500">Trial sign-ups without a company name share the “Trial” client. Converting creates their own client on the chosen plan (a year from today), makes them its MLRO and moves their screenings with them. The client isn't emailed; the team is.</p>
    @endif

    {{-- ── CLIENTS ──────────────────────────────────────────────────────── --}}
    @if ($tab === 'clients')
        @include('admin.sentinel._clients', ['rows' => $data])
    @endif
    @if (in_array($tab, ['signups', 'clients'], true))
        <p class="text-xs text-gray-500">Also: <a href="{{ route('sentinel-admin.index', ['tab' => 'users']) }}" class="text-blue-600 hover:underline">all users</a>
            · <a href="{{ route('sentinel-admin.index', ['tab' => 'log']) }}" class="text-blue-600 hover:underline">activity log</a></p>
    @endif

    {{-- ── USERS ────────────────────────────────────────────────────────── --}}
    @if ($tab === 'users')
        <div x-data="{ add: false }">
            <button @click="add = !add" class="mb-3 px-3 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700">+ Add user</button>
            <form x-show="add" x-cloak method="POST" action="{{ route('sentinel-admin.users.store') }}" class="mb-4 bg-white rounded-xl border border-gray-200 p-4 grid grid-cols-1 md:grid-cols-5 gap-3">
                @csrf
                <input name="full_name" required placeholder="Full name" value="{{ old('full_name') }}" class="px-3 py-2 text-sm border border-gray-200 rounded-lg">
                <input name="email" type="email" required placeholder="Email" value="{{ old('email') }}" class="px-3 py-2 text-sm border border-gray-200 rounded-lg">
                <select name="company_id" required class="px-3 py-2 text-sm border border-gray-200 rounded-lg">
                    <option value="">Client…</option>
                    @foreach ($clientOptions as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }} ({{ $c['plan'] }})</option>@endforeach
                </select>
                <select name="role" class="px-3 py-2 text-sm border border-gray-200 rounded-lg">
                    @foreach ($roles as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                </select>
                <button class="py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700">Create and email login link</button>
            </form>
        </div>
        @include('admin.sentinel._users', ['users' => $data, 'showClient' => true])
    @endif

    {{-- ── ORDERS ───────────────────────────────────────────────────────── --}}
    @if ($tab === 'orders')
        @include('admin.sentinel._orders', ['orders' => $data, 'showClient' => true])
    @endif

    {{-- ── API KEY REQUESTS ─────────────────────────────────────────────── --}}
    @if ($tab === 'requests')
        <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                    <tr><th class="px-4 py-3 text-left">Requested by</th><th class="px-4 py-3 text-left">Company</th><th class="px-4 py-3 text-left">Integration</th>
                        <th class="px-4 py-3 text-left">Notes</th><th class="px-4 py-3 text-left">Received</th><th class="px-4 py-3 text-right">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($data as $r)
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium text-gray-900">{{ $r['name'] }}</p><p class="text-xs text-gray-500">{{ $r['email'] }}{{ $r['phone'] ? ' · ' . $r['phone'] : '' }}</p></td>
                        <td class="px-4 py-3 text-gray-600">{{ $r['company'] ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $r['integration'] ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-600 max-w-xs truncate" title="{{ $r['notes'] }}">{{ $r['notes'] ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $day($r['created_at']) }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('sentinel-admin.requests.status', $r['id']) }}">
                                @csrf @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="px-2 py-1.5 text-sm border border-gray-200 rounded-lg {{ $r['status'] === 'PENDING' ? 'bg-amber-50' : '' }}">
                                    @foreach (['PENDING' => 'Pending', 'CONTACTED' => 'Contacted', 'ISSUED' => 'Key issued', 'DECLINED' => 'Declined'] as $code => $label)
                                        <option value="{{ $code }}" @selected($r['status'] === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No API key requests.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- ── MONTHLY BILL ─────────────────────────────────────────────────── --}}
    @if ($tab === 'idscans')
        @include('admin.sentinel._billing', ['b' => $data])
    @endif

    {{-- ── ACTIVITY LOG ─────────────────────────────────────────────────── --}}
    @if ($tab === 'log')
        @include('admin.sentinel._log', ['log' => $data, 'showClient' => true])
    @endif

    @endif
</div>
@endsection
