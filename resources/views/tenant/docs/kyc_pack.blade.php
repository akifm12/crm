@extends('layouts.tenant')
@section('title', 'Our KYC Pack — ' . $tenant->name)
@section('page-title', 'Our KYC Pack')
@section('page-subtitle', 'Your company’s own documents, ready to send to a bank or supplier')

@section('content')

@if($errors->any())
<div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

<div class="bg-white rounded-xl border border-gray-200 p-5 mb-5 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-gray-600 max-w-2xl">
        The download is a zip of everything marked <span class="font-semibold text-green-700">on file</span>, with a contents sheet.
        For declarations: download the form, sign it, then upload the signed copy. Unsigned forms are not included.
    </p>
    <a href="{{ route('tenant.docs.pack.download', $tenant->slug) }}"
       class="px-4 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">Download KYC pack (.zip)</a>
</div>

@php
    // One row: what is on file, and the ways to add or replace it
    $sections = [];
    $sections[] = ['Company documents', null, $pack['company'], false];
    $sections[] = ['Company declarations', null, $pack['declarations'], true];
@endphp

@foreach($sections as [$heading, $person, $slots, $isDeclaration])
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden mb-4">
    <div class="px-5 py-3 bg-gray-50 border-b border-gray-100"><h3 class="text-sm font-semibold text-gray-700">{{ $heading }}</h3></div>
    @foreach($slots as $key => $slot)
        @include('tenant.docs._kyc_slot', ['declaration' => $isDeclaration])
    @endforeach
</div>
@endforeach

@forelse($pack['people'] as $personKey => $p)
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden mb-4">
    <div class="px-5 py-3 bg-gray-50 border-b border-gray-100">
        <h3 class="text-sm font-semibold text-gray-700">Owner: {{ $p['owner']->shareholder_name }}</h3>
    </div>
    @foreach($p['slots'] as $key => $slot)
        @include('tenant.docs._kyc_slot', ['declaration' => false, 'person' => $personKey])
    @endforeach
    @foreach($p['declarations'] as $key => $slot)
        @include('tenant.docs._kyc_slot', ['declaration' => true, 'person' => $personKey])
    @endforeach
</div>
@empty
<div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
    No owners are recorded for your company yet. Please ask Blue Arrow to add them so their documents and declarations appear here.
</div>
@endforelse

@if($pack['unassigned']->count())
<div class="bg-white rounded-xl border border-gray-200 p-5">
    <h3 class="text-sm font-semibold text-gray-700 mb-2">Other owner passports held by Blue Arrow (included in the download)</h3>
    @foreach($pack['unassigned'] as $document)
        <a class="block text-sm text-blue-600 hover:underline" href="{{ route('tenant.docs.pack.held', [$tenant->slug, $document->id]) }}">{{ $document->document_label }}</a>
    @endforeach
</div>
@endif

@endsection
