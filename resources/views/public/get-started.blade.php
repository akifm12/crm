<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Get started — Blue Arrow</title>
    <meta name="description" content="Start a free Sentinel AML screening trial, or talk to us about KYC / ERP with smart risk assessment and other regulatory technology.">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="font-sans text-gray-900 antialiased bg-gray-50 min-h-screen"
      x-data="getStarted()">

<div class="max-w-3xl mx-auto px-4 py-10 sm:py-16">

    <a href="{{ route('home') }}" class="flex items-center justify-center gap-2">
        <img src="{{ asset('images/logo.png') }}" alt="Blue Arrow" class="h-12 w-auto">
    </a>

    <div class="text-center mt-8">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900">What do you need?</h1>
        <p class="mt-3 text-gray-600">Pick one — we'll take you to the right place.</p>
    </div>

    <div class="mt-10 space-y-4">

        {{-- Sentinel → straight to trial --}}
        <a href="{{ route('sentinel') }}#try-free"
           class="block rounded-2xl bg-white border-2 border-gray-100 hover:border-brand-500 p-6 shadow-sm hover:shadow transition">
            <div class="flex items-start gap-4">
                <div class="text-3xl">🛡️</div>
                <div class="flex-1">
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-gray-900">Sentinel AML Screening</h2>
                        <span class="text-[11px] font-semibold bg-emerald-50 text-emerald-700 rounded-full px-2 py-0.5">Free trial</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-600">Sanctions, PEP and adverse-media screening with case management. Start your trial now — no call needed.</p>
                    <span class="mt-3 inline-block text-sm font-semibold text-brand-600">Start free trial →</span>
                </div>
            </div>
        </a>

        {{-- KYC / ERP → WhatsApp --}}
        <button type="button" @click="pick('KYC / ERP with smart risk assessment')"
                class="w-full text-left rounded-2xl bg-white border-2 p-6 shadow-sm hover:shadow transition"
                :class="topic === 'KYC / ERP with smart risk assessment' ? 'border-brand-500' : 'border-gray-100 hover:border-brand-500'">
            <div class="flex items-start gap-4">
                <div class="text-3xl">📋</div>
                <div class="flex-1">
                    <h2 class="text-lg font-bold text-gray-900">KYC / ERP with Smart Risk Assessment</h2>
                    <p class="mt-1 text-sm text-gray-600">Client onboarding, answer-based risk scoring, screening and accounting in one portal for UAE DNFBPs.</p>
                    <span class="mt-3 inline-block text-sm font-semibold text-brand-600">Chat with us →</span>
                </div>
            </div>
        </button>

        {{-- Other regtech → WhatsApp --}}
        <button type="button" @click="pick('Other regulatory technology')"
                class="w-full text-left rounded-2xl bg-white border-2 p-6 shadow-sm hover:shadow transition"
                :class="topic === 'Other regulatory technology' ? 'border-brand-500' : 'border-gray-100 hover:border-brand-500'">
            <div class="flex items-start gap-4">
                <div class="text-3xl">💬</div>
                <div class="flex-1">
                    <h2 class="text-lg font-bold text-gray-900">Discuss other regulatory technology</h2>
                    <p class="mt-1 text-sm text-gray-600">goAML reporting, TFS, compliance automation, custom builds — tell us what you're working on.</p>
                    <span class="mt-3 inline-block text-sm font-semibold text-brand-600">Chat with us →</span>
                </div>
            </div>
        </button>
    </div>

    {{-- WhatsApp details (shown once KYC/ERP or Other is picked) --}}
    <div x-show="topic" x-cloak x-transition
         class="mt-6 rounded-2xl bg-white border border-gray-100 p-6 shadow-sm" id="wa-form">
        <h3 class="font-bold text-gray-900">A couple of details, then we continue on WhatsApp</h3>
        <div class="mt-4 grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Your name</label>
                <input type="text" x-model="name" class="w-full rounded-lg border-gray-300 focus:border-brand-500 focus:ring-brand-500 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Company</label>
                <input type="text" x-model="company" class="w-full rounded-lg border-gray-300 focus:border-brand-500 focus:ring-brand-500 text-sm">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Anything we should know? <span class="text-gray-400">(optional)</span></label>
            <textarea x-model="note" rows="2" class="w-full rounded-lg border-gray-300 focus:border-brand-500 focus:ring-brand-500 text-sm"></textarea>
        </div>
        <a :href="waHref" target="_blank" rel="noopener"
           class="mt-5 inline-flex items-center justify-center gap-2 w-full sm:w-auto bg-[#25D366] hover:bg-[#1ebe5b] text-white font-semibold px-6 py-3 rounded-xl transition">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.4-2.3-1.4-.8-.8-1.4-1.7-1.6-2-.2-.3 0-.4.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.100 3.2 5.100 4.500.7.3 1.300.5 1.700.6.7.2 1.400.2 1.900.1.600-.1 1.700-.7 1.900-1.400.2-.7.2-1.200.2-1.400-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.500 15.200L2 22l4.900-1.500A10 10 0 1012 2z"/></svg>
            Continue on WhatsApp
        </a>
    </div>

    <p class="mt-10 text-center text-xs text-gray-500">
        Blue Arrow Management Consultants · Sharjah, UAE ·
        <a href="mailto:info@bluearrow.ae" class="hover:text-brand-600">info@bluearrow.ae</a>
    </p>
</div>

<script>
function getStarted() {
    const qs = new URLSearchParams(window.location.search);
    const src = qs.get('utm_source') || qs.get('src') || '';
    return {
        topic: '', name: '', company: '', note: '',
        waNumber: @json($waNumber),
        src,
        pick(t) {
            this.topic = t;
            this.$nextTick(() => document.getElementById('wa-form').scrollIntoView({behavior: 'smooth', block: 'center'}));
        },
        get waHref() {
            let m = 'Hi Blue Arrow, I am interested in: ' + this.topic + '.';
            if (this.name)    m += '\nName: ' + this.name;
            if (this.company) m += '\nCompany: ' + this.company;
            if (this.note)    m += '\n' + this.note;
            if (this.src)     m += '\n(via ' + this.src + ')';
            return 'https://wa.me/' + this.waNumber + '?text=' + encodeURIComponent(m);
        },
    };
}
</script>
</body>
</html>
