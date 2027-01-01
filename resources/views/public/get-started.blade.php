<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Get started | Blue Arrow</title>
    <meta name="description" content="Start a free Sentinel AML screening trial, or message us about KYC and ERP or other regulatory technology.">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-gray-900 antialiased bg-white min-h-screen flex flex-col">

<div class="h-1.5 bg-brand-600"></div>

<main class="flex-1 w-full max-w-lg mx-auto px-5 py-12">
    <a href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="Blue Arrow" style="height:44px;width:auto"></a>

    <h1 class="mt-10 text-3xl font-extrabold text-gray-900">What do you need?</h1>

    @php
        $whatsapp = [
            'KYC and ERP with smart risk assessment',
            'goAML filing assistance',
            'Regulatory assessment',
            'AML audit',
            'Full scope regulatory compliance',
            'Fintech or regtech custom apps',
        ];
    @endphp

    <a href="{{ route('sentinel') }}#try-free" class="group mt-8 flex items-center justify-between rounded-xl px-5 py-5 hover:bg-gray-50" style="border:2px solid #1e40af">
        <span>
            <span class="block font-bold text-gray-900">Sentinel AML screening</span>
            <span class="block text-sm text-gray-500">Start a free trial</span>
        </span>
        <span class="text-brand-600 text-xl">&rarr;</span>
    </a>

    <h2 class="mt-10 flex items-center gap-2 text-sm font-semibold text-gray-500">
        <svg class="h-5 w-5" style="color:#25D366" viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.4-2.3-1.4-.8-.8-1.4-1.7-1.6-2-.2-.3 0-.4.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 1.9-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.500 15.200L2 22l4.900-1.500A10 10 0 1012 2z"/></svg>
        Everything else, on WhatsApp
    </h2>

    @php
        $whatsapp = [
            'KYC and ERP with smart risk assessment',
            'goAML filing assistance',
            'Regulatory assessment',
            'AML audit',
            'Full scope regulatory compliance',
            'Fintech or regtech custom apps',
        ];
    @endphp

    <div class="mt-3 divide-y divide-gray-200 border-y border-gray-200">
        @foreach ($whatsapp as $topic)
        <a data-wa="{{ $topic }}" href="#" class="group flex items-center justify-between py-4">
            <span class="font-semibold text-gray-900 group-hover:text-brand-600">{{ $topic }}</span>
            <span class="text-brand-600 text-xl">&rarr;</span>
        </a>
        @endforeach
    </div>
</main>

<footer class="max-w-lg mx-auto w-full px-5 pb-8 text-xs text-gray-500">
    Blue Arrow Management Consultants, Sharjah, UAE
</footer>

<script>
    // Click-to-chat link, tagged with the campaign source (?utm_source= or ?src=) if present.
    const qs = new URLSearchParams(location.search);
    const src = qs.get('utm_source') || qs.get('src') || '';
    document.querySelectorAll('[data-wa]').forEach(a => {
        let m = 'Hi Blue Arrow, I am interested in: ' + a.dataset.wa + '.';
        if (src) m += ' (via ' + src + ')';
        a.href = 'https://wa.me/{{ $waNumber }}?text=' + encodeURIComponent(m);
        a.target = '_blank'; a.rel = 'noopener';
    });
</script>
</body>
</html>
