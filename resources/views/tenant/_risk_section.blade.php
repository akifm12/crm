{{-- resources/views/tenant/_risk_section.blade.php — one compact row per risk factor --}}
@php
$colors = [
    'blue'   => ['bg-blue-50',   'text-blue-700'],
    'purple' => ['bg-purple-50', 'text-purple-700'],
    'amber'  => ['bg-amber-50',  'text-amber-700'],
    'orange' => ['bg-orange-50', 'text-orange-700'],
    'teal'   => ['bg-teal-50',   'text-teal-700'],
    'red'    => ['bg-red-50',    'text-red-700'],
];
[$sectionBg, $sectionText] = $colors[$color ?? 'blue'];
$levels = [1 => ['Low', 'peer-checked:bg-green-600'], 2 => ['Medium', 'peer-checked:bg-amber-500'], 3 => ['High', 'peer-checked:bg-red-600']];
@endphp

<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <div class="px-4 py-2 {{ $sectionBg }} border-b border-gray-100 flex items-center justify-between">
        <h3 class="text-sm font-semibold {{ $sectionText }}">{{ $title }}</h3>
        <span class="text-xs font-mono {{ $sectionText }} font-semibold">Weight: {{ $weight }}</span>
    </div>

    <div class="divide-y divide-gray-100">
        @foreach($factors as [$key, $label, $options, $default, $basis])
        <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5" x-data="{ val: {{ (int) $saved($key, $default) }} }">
            <div class="flex-1 min-w-[220px]">
                <p class="text-sm font-medium text-gray-700">{{ $label }}</p>
                <p class="text-xs {{ $default === null ? 'text-amber-600' : 'text-gray-400' }}">{{ $basis }}</p>
                @foreach($options as $score => $desc)
                <p class="text-xs text-gray-500" x-show="val === {{ $score }}" x-cloak>{{ $desc }}</p>
                @endforeach
            </div>
            <div class="inline-flex flex-shrink-0 rounded-lg border border-gray-200 overflow-hidden divide-x divide-gray-200">
                @foreach($options as $score => $desc)
                <label class="relative cursor-pointer" title="{{ $desc }}">
                    <input type="radio" name="factors[{{ $key }}]" value="{{ $score }}" class="sr-only peer"
                           {{ $saved($key, $default) == $score ? 'checked' : '' }} @change="val = {{ $score }}">
                    <span class="block w-20 py-1.5 text-center text-xs font-semibold text-gray-500 hover:bg-gray-50 peer-checked:text-white peer-focus-visible:underline {{ $levels[$score][1] }}">{{ $levels[$score][0] }}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
</div>
