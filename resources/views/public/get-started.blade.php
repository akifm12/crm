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

    <div class="mt-8 divide-y divide-gray-200 border-y border-gray-200">
        <a href="{{ route('sentinel') }}#try-free" class="group flex items-center justify-between py-5">
            <span>
                <span class="block font-bold text-gray-900 group-hover:text-brand-600">Sentinel AML screening</span>
                <span class="block text-sm text-gray-500">Start a free trial</span>
            </span>
            <span class="text-brand-600 text-xl">&rarr;</span>
        </a>

        <a data-wa="KYC and ERP with smart risk assessment" href="#" class="group flex items-center justify-between py-5">
            <span>
                <span class="block font-bold text-gray-900 group-hover:text-brand-600">KYC and ERP with smart risk assessment</span>
                <span class="block text-sm text-gray-500">Message us on WhatsApp</span>
            </span>
            <span class="text-brand-600 text-xl">&rarr;</span>
        </a>

        <a data-wa="Other regulatory technology" href="#" class="group flex items-center justify-between py-5">
            <span>
                <span class="block font-bold text-gray-900 group-hover:text-brand-600">Other regulatory technology</span>
                <span class="block text-sm text-gray-500">Message us on WhatsApp</span>
            </span>
            <span class="text-brand-600 text-xl">&rarr;</span>
        </a>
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
