<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 16mm 18mm; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #000; margin: 0; }
    header { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 14px; }
    header img { max-height: 46px; max-width: 160px; margin-bottom: 4px; display: block; }
    header .co { font-size: 14pt; font-weight: bold; }
    h1 { font-size: 13pt; text-transform: uppercase; margin: 0 0 4px; }
    h2 { font-size: 10.5pt; margin: 16px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { border: 1px solid #000; padding: 4px 7px; text-align: left; }
    th { font-size: 9pt; }
    .expiry { width: 30%; }
</style>
</head>
<body>
<header>
    @if($logo)<img src="{{ $logo }}" alt="">@endif
    <div class="co">{{ $company['name'] }}</div>
    @if($company['licence'])<div>Trade licence: {{ $company['licence'] }}</div>@endif
</header>

<h1>KYC documents</h1>
<div>Prepared on {{ now()->format('d F Y') }}</div>

@foreach($contents as $folder => $items)
    <h2>{{ preg_replace('/^\d+ /', '', str_replace('/', ': ', $folder)) }}</h2>
    <table>
        <tr><th>Document</th><th class="expiry">Expiry</th></tr>
        @foreach($items as $item)
            <tr>
                <td>{{ $item['label'] }}</td>
                <td>{{ $item['expiry'] ? $item['expiry']->format('d F Y') . ($item['expiry']->isPast() ? ' (expired)' : '') : '' }}</td>
            </tr>
        @endforeach
    </table>
@endforeach
</body>
</html>
