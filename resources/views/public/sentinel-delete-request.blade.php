@extends('layouts.public')

@section('title', 'Sentinel AML Account Deletion Request | Blue Arrow')
@section('meta_description', 'Request deletion of your Sentinel AML account and associated data.')

@section('content')
@php $input = 'mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500'; @endphp

<section class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <h1 class="text-3xl font-extrabold text-gray-900">Request Account Deletion</h1>
    <p class="mt-4 text-gray-600 text-sm leading-relaxed">
        Use this form to request deletion of your Sentinel AML account and associated data.
        Our team will process your request within 30 days and confirm via email.
    </p>

    @if (session('deletion_reference'))
        <div class="mt-8 rounded-xl border border-gray-200 bg-gray-50 p-6">
            <h2 class="text-lg font-bold text-gray-900">Request submitted</h2>
            <p class="mt-2 text-sm text-gray-600">
                Your request has been received. Our team will review and confirm within 1 business day.
                Deletion will be completed within 30 days, subject to regulatory data retention requirements.
            </p>
            <p class="mt-3 text-sm font-semibold text-gray-900">Reference: {{ session('deletion_reference') }}</p>
        </div>
    @else
        <p class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600 leading-relaxed">
            <strong>Before you proceed:</strong> account deletion is permanent and cannot be undone. All screening history,
            case records and user data will be removed, subject to regulatory retention requirements under UAE AML law
            (minimum 5 years for compliance records). Your subscription will be cancelled and no refunds will be issued
            for unused periods.
        </p>

        @if (session('deletion_error') || $errors->any())
            <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ session('deletion_error') ?? $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('sentinel.delete-request.store') }}" class="mt-8 space-y-5">
            @csrf
            <label class="block text-sm font-medium text-gray-700">Full name *
                <input type="text" name="name" value="{{ old('name') }}" required class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-gray-700">Account email *
                <input type="email" name="email" value="{{ old('email') }}" required class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-gray-700">Company / organisation *
                <input type="text" name="company" value="{{ old('company') }}" required class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-gray-700">What do you want deleted? *
                <select name="deletion_type" required class="{{ $input }}">
                    <option value="">Select one</option>
                    @foreach (['full_account' => 'Full account & all data', 'subscription' => 'Cancel subscription only (keep data)', 'personal_data' => 'Personal data only (keep company records)', 'mobile_data' => 'Mobile app data only'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('deletion_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700">Reason
                <select name="reason" class="{{ $input }}">
                    <option value="">Prefer not to say</option>
                    @foreach (['No longer needed', 'Switching provider', 'Too expensive', 'Missing features', 'Privacy concerns', 'Other'] as $reason)
                        <option @selected(old('reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700">Additional details (optional)
                <textarea name="notes" rows="3" class="{{ $input }}">{{ old('notes') }}</textarea>
            </label>
            <label class="flex gap-3 text-sm text-gray-600">
                <input type="checkbox" name="confirm" value="1" required class="mt-1 rounded border-gray-300">
                <span>I understand that this request will result in the permanent deletion of my account and data, and that
                    this cannot be reversed. I confirm I am authorised to submit this request on behalf of my organisation.</span>
            </label>
            <button type="submit" class="w-full rounded-lg bg-brand-600 px-4 py-3 text-sm font-semibold text-white">
                Submit deletion request
            </button>
        </form>
    @endif

    <p class="mt-8 text-sm text-gray-500">
        Questions? <a href="mailto:compliance@bluearrow.ae" class="underline">compliance@bluearrow.ae</a>
        · <a href="{{ route('sentinel.privacy') }}" class="underline">Sentinel privacy policy</a>
    </p>
</section>
@endsection
