{{-- Onboarding questions that the risk assessment is marked from. $client is null on a new record. --}}
@php
    $client = $client ?? null;
    $x = $client->extra_data ?? [];
    $goods = ($tenant->business_type ?? '') === 'gold';
    $input = 'w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500';
    $questions = array_filter([
        'expected_monthly_frequency' => ['How many transactions do you expect each month?', ['1-5' => '1 to 5', '6-15' => '6 to 15', '16-30' => '16 to 30', '30+' => 'More than 30'], $client?->expected_monthly_frequency],
        'extra_data[payment_mode]' => ['How will payments be made?', ['bank' => 'Bank transfer or card only', 'mixed' => 'Bank and some cash', 'mostly_cash' => 'Mainly cash'], $x['payment_mode'] ?? null],
        'extra_data[intermediary]' => ['Is an intermediary, broker or agent involved?', ['none' => 'No', 'regulated' => 'Yes, a regulated one', 'unregulated' => 'Yes, not regulated'], $x['intermediary'] ?? null],
        'extra_data[dealt_in]' => $goods ? ['What will be bought or sold?', ['jewellery' => 'Finished jewellery', 'bullion' => 'Bars, coins or mixed', 'raw' => 'Raw or unrefined gold, scrap'], $x['dealt_in'] ?? null] : null,
        'extra_data[id_verification]' => ($staff ?? false) ? ['How was identity verified?', ['in_person' => 'In person', 'mixed' => 'Partly remote', 'remote' => 'Not face-to-face'], $x['id_verification'] ?? null] : null,
    ]);
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Expected monthly volume (AED)</label>
        <input type="number" min="0" name="expected_monthly_volume" value="{{ old('expected_monthly_volume', $client?->expected_monthly_volume) }}" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Countries you will deal with or send money to and from</label>
        <input type="text" name="extra_data[transaction_countries]" value="{{ $x['transaction_countries'] ?? '' }}" placeholder="e.g. UAE, India" class="{{ $input }}">
    </div>
    @foreach($questions as $name => [$label, $options, $current])
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">{{ $label }}</label>
        <select name="{{ $name }}" class="{{ $input }} bg-white">
            <option value="">Select</option>
            @foreach($options as $value => $text)
            <option value="{{ $value }}" @selected($current === $value)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    @endforeach
</div>
