@extends('layouts.admin')
@section('title', 'TFS notices')
@section('page-title', 'TFS notices')
@section('content')
<div class="max-w-5xl mx-auto py-6">
    <div class="flex items-center justify-between mb-4">
        <p class="text-sm text-gray-500">Every tenant's customers are checked against each notice.</p>
        <form method="POST" action="{{ route('tfs-admin.sync') }}">@csrf<button class="text-sm border border-gray-300 rounded-lg px-3 py-1.5 bg-white">Check for new notices</button></form>
    </div>
    @if(session('success'))<div class="bg-green-50 border border-green-200 rounded-lg p-3 mb-4 text-sm text-green-800">{{ session('success') }}</div>@endif
    <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600"><tr><th class="text-left px-4 py-3">Date</th><th class="text-left px-4 py-3">Notice</th><th class="text-left px-4 py-3">Names</th><th class="text-left px-4 py-3">To review</th><th class="text-left px-4 py-3">Surveys filed</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($notices as $n)
                @php $review = $n->scans->filter(fn ($s) => $s->pending() > 0)->count(); $hit = $n->scans->where('result', 'confirmed')->count(); @endphp
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $n->notice_date?->format('d M Y') }}</td>
                    <td class="px-4 py-3"><a class="text-blue-600 hover:underline" href="{{ route('tfs-admin.show', $n->id) }}">{{ Str::limit($n->title, 90) }}</a></td>
                    <td class="px-4 py-3">{{ count($n->entries) }}</td>
                    <td class="px-4 py-3">@if($hit)<span class="text-red-700 font-semibold">{{ $hit }} confirmed</span> @endif {{ $review ? $review . ' tenant(s)' : '—' }}</td>
                    <td class="px-4 py-3">{{ ($filed->get($n->id)?->unique('tenant_id')->count() ?? 0) }} of {{ $tenants }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No notices yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
