{{-- PEPs who share the subject's rare surname and country (Sentinel pep_links): a prompt, not a match --}}
@if(!empty($links))
<div class="my-3 mx-4 px-4 py-3 rounded-lg border border-purple-200 bg-purple-50 text-sm text-purple-900">
    <p class="font-semibold">Possible political family link</p>
    <p class="text-xs mt-0.5">Shares a surname and country with:
        {{ collect($links)->map(fn ($p) => $p['name'] . (!empty($p['born']) ? " (born {$p['born']})" : ''))->implode(', ') }}.
        Not a match. Check whether they are related.</p>
</div>
@endif
