@extends('layouts.tenant')

@section('title', 'File STR / SAR — goAML')
@section('page-title', 'File STR / SAR')
@section('page-subtitle', $client ? 'Reporting ' . $client->displayName() : 'Select the client you are reporting')

@section('content')
@php $input = 'w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white'; @endphp

<form method="POST" action="{{ route('tenant.goaml.store', $tenant->slug) }}" class="max-w-3xl">
    @csrf

    @if($errors->any())
    <div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-xl">
        <ul class="text-sm text-red-600 space-y-1 list-disc list-inside">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
        @if($client)
        <a href="{{ route('tenant.clients.edit', [$tenant->slug, $client->id]) }}" class="text-sm text-red-700 font-semibold underline mt-2 inline-block">Open client profile</a>
        @endif
    </div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Client</label>
            <select name="bullion_client_id" required class="{{ $input }}"
                    onchange="if(this.value) window.location.href='{{ route('tenant.goaml.create', $tenant->slug) }}?client='+this.value">
                <option value="">— Select a client —</option>
                @foreach($clients as $c)
                <option value="{{ $c->id }}" @selected($client?->id === $c->id)>{{ $c->displayName() }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Report type</label>
                <select name="report_type" class="{{ $input }}">
                    <option value="STR" @selected(old('report_type') === 'STR')>STR — suspicious transaction</option>
                    <option value="SAR" @selected(old('report_type') === 'SAR')>SAR — suspicious activity</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Your reference</label>
                <input type="text" name="entity_reference" value="{{ old('entity_reference') }}" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Date of the activity</label>
                <input type="date" name="registration_date" value="{{ old('registration_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="{{ $input }}">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Reason for suspicion</label>
            <textarea name="reason" rows="5" required class="{{ $input }}" placeholder="Who, what, when, and why it is unusual. Include any amounts.">{{ old('reason') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Action taken</label>
            <textarea name="action" rows="2" required class="{{ $input }}">{{ old('action') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">goAML indicator code(s)</label>
            <input type="text" name="indicators" value="{{ old('indicators') }}" required class="{{ $input }}">
            <p class="text-xs text-gray-400 mt-1">Copy the codes from the indicator list in goAML. Separate several with commas.</p>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Additional notes (optional)</label>
            <textarea name="comments" rows="2" class="{{ $input }}">{{ old('comments') }}</textarea>
        </div>
    </div>

    <div class="flex items-center justify-between mt-5">
        <a href="{{ route('tenant.goaml', $tenant->slug) }}" class="px-5 py-2.5 text-sm font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50">Cancel</a>
        <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">Generate XML report</button>
    </div>
</form>
@endsection
