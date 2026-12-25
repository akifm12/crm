@extends('layouts.admin')
@section('title', 'TFS notice')
@section('page-title', 'TFS notice')
@section('content')
<div class="max-w-6xl mx-auto py-6">
    <a href="{{ route('tfs-admin.index') }}" class="text-sm text-blue-600 hover:underline">← All notices</a>
    <h1 class="text-lg font-semibold text-gray-900 mt-2">{{ $notice->title }}</h1>
    <p class="text-xs text-gray-500 mb-4">{{ $notice->list_name }} · {{ $notice->press_ref }} · {{ $notice->notice_date?->format('d M Y') }} · {{ count($notice->entries) }} name(s)</p>
    <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600"><tr><th class="text-left px-4 py-3">Tenant</th><th class="text-left px-4 py-3">Customer check</th><th class="text-left px-4 py-3">Names checked</th><th class="text-left px-4 py-3">Survey</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @foreach($rows as ['tenant' => $t, 'scan' => $scan, 'sub' => $sub])
                <tr>
                    <td class="px-4 py-3">{{ $t->name }}</td>
                    <td class="px-4 py-3"><a href="{{ route('tenant.tfs.notice', [$t->slug, $notice->id]) }}" class="inline-flex px-2 py-0.5 rounded text-xs font-medium hover:underline {{ $scan->badge() }}">{{ $scan->label() }}{{ $scan->pending() ? ' (' . $scan->pending() . ')' : '' }}</a></td>
                    <td class="px-4 py-3 text-gray-500">{{ $scan->records_checked }}</td>
                    <td class="px-4 py-3">
                        @if($sub)
                            <a href="{{ route('tenant.tfs.show', [$t->slug, $sub->id]) }}" class="text-xs hover:underline {{ $sub->status === 'submitted' ? 'text-green-700' : 'text-amber-700' }}">{{ $sub->status === 'submitted' ? 'Complete' : ($sub->survey_evidence_path ? 'Filed, check missing' : 'Link saved, not filed') }}</a>
                            @if(!$sub->survey_evidence_path)
                                <a href="{{ $sub->survey_url }}" target="_blank" rel="noopener noreferrer" class="ml-2 text-xs bg-blue-600 text-white rounded px-2 py-1">Open survey</a>
                                <button type="button" data-copy="{{ $sub->survey_url }}" class="ml-1 text-xs bg-gray-800 text-white rounded px-2 py-1">Copy link</button>
                                <div class="mt-2 max-w-sm">@include('tenant.tfs._paste', ['tenant' => $t, 'submission' => $sub])</div>
                            @endif
                        @else
                            <form method="POST" action="{{ route('tenant.tfs.store', $t->slug) }}" class="flex gap-2">
                                @csrf<input type="hidden" name="notice_id" value="{{ $notice->id }}"><input type="hidden" name="stay" value="1">
                                <input type="url" name="survey_url" required placeholder="Survey link" class="border border-gray-300 rounded-lg px-2 py-1 text-xs w-56">
                                <button class="text-xs bg-blue-600 text-white rounded-lg px-3">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
