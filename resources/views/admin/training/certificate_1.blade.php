{{-- Certificate of completion, template 1. A4 landscape, rendered to PDF with headless Chrome.
     Fonts (OFL: Cormorant Garamond, Figtree) are embedded from resources/fonts/certificate. --}}
@php
    $font = fn (string $name) => base64_encode(file_get_contents(resource_path("fonts/certificate/{$name}.woff2")));
    $certNo       = 'BA-TRN-' . str_pad($training->id, 5, '0', STR_PAD_LEFT);
    $trainingDate = $training->training_date->format('d F Y');
    $nameLen      = mb_strlen($training->employee_name);
    $nameClass    = $nameLen > 34 ? 'longer' : ($nameLen > 24 ? 'long' : '');
    $courseClass  = mb_strlen($training->training_type) > 105 ? 'long' : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $training->employee_name }} — Certificate</title>
<style>
@font-face { font-family: 'CertSerif'; font-weight: 500; font-style: normal; src: url(data:font/woff2;base64,{{ $font('serif500') }}) format('woff2'); }
@font-face { font-family: 'CertSerif'; font-weight: 600; font-style: normal; src: url(data:font/woff2;base64,{{ $font('serif600') }}) format('woff2'); }
@font-face { font-family: 'CertSerif'; font-weight: 500; font-style: italic; src: url(data:font/woff2;base64,{{ $font('serifi500') }}) format('woff2'); }
@font-face { font-family: 'CertSans'; font-weight: 400; src: url(data:font/woff2;base64,{{ $font('sans400') }}) format('woff2'); }
@font-face { font-family: 'CertSans'; font-weight: 500; src: url(data:font/woff2;base64,{{ $font('sans500') }}) format('woff2'); }
@font-face { font-family: 'CertSans'; font-weight: 600; src: url(data:font/woff2;base64,{{ $font('sans600') }}) format('woff2'); }

@page { size: 297mm 210mm; margin: 0; }
* { box-sizing: border-box; margin: 0; padding: 0; }
html, body { width: 297mm; height: 210mm; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { font-family: 'CertSans', Helvetica, Arial, sans-serif; color: #10264a; }

:root { --navy: #0e2347; --ink: #10264a; --cyan: #1b9fd8; --slate: #5b6679; --hair: #d9dee6; }

.page { position: relative; width: 297mm; height: 210mm; display: grid; grid-template-columns: 72mm 1fr; overflow: hidden; }

/* ── Left band: identity and verification ── */
.band { position: relative; background: var(--navy); color: #fff; padding: 15mm 9mm 13mm 11mm; display: flex; flex-direction: column; justify-content: space-between; }
.band::after { content: ""; position: absolute; top: 0; right: 0; bottom: 0; width: 1.4mm; background: var(--cyan); }
.logo { width: 21mm; display: block; }
.brand { margin-top: 5mm; font-weight: 600; font-size: 13pt; letter-spacing: .16em; text-transform: uppercase; line-height: 1.15; }
.brand small { display: block; margin-top: 1.6mm; font-weight: 500; font-size: 6.3pt; letter-spacing: .24em; color: #8fcdee; }
.meta dt { font-size: 6.3pt; letter-spacing: .22em; text-transform: uppercase; color: #8fcdee; font-weight: 500; }
.meta dd { margin: 1.2mm 0 5.5mm; font-size: 10.5pt; font-weight: 600; letter-spacing: .03em; }
.verify { display: flex; align-items: flex-end; gap: 4mm; }
.qr { width: 25mm; height: 25mm; background: #fff; padding: 1.8mm; border-radius: 1.2mm; flex: none; }
.qr img { width: 100%; height: 100%; display: block; }
.verify p { font-size: 6.8pt; line-height: 1.5; color: #b9c6dc; }
.verify strong { display: block; color: #fff; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; font-size: 6.5pt; margin-bottom: .8mm; }

/* ── Main: the certificate ── */
.main { padding: 15mm 20mm 11mm 21mm; display: flex; flex-direction: column; }
.eyebrow { display: flex; align-items: center; gap: 4mm; font-weight: 600; font-size: 8.6pt; letter-spacing: .3em; text-transform: uppercase; color: var(--cyan); }
.eyebrow::before { content: ""; width: 11mm; height: .5mm; background: var(--cyan); }
.certify { margin-top: 15mm; font-family: 'CertSerif', Georgia, serif; font-style: italic; font-weight: 500; font-size: 13.5pt; color: var(--slate); }
.name { margin-top: 2.2mm; font-family: 'CertSerif', Georgia, serif; font-weight: 600; font-size: 41pt; line-height: 1.05; color: var(--navy); letter-spacing: -.005em; }
.name { text-wrap: balance; }
.name.long { font-size: 33pt; } .name.longer { font-size: 28pt; }
.rule { margin-top: 5mm; height: .35mm; background: var(--hair); position: relative; }
.rule::before { content: ""; position: absolute; left: 0; top: -.15mm; width: 22mm; height: .65mm; background: var(--cyan); }
.role { margin-top: 4.5mm; font-size: 10.5pt; color: var(--slate); font-weight: 500; letter-spacing: .01em; }
.role b { color: var(--ink); font-weight: 600; }
.role i { font-style: normal; margin: 0 2.4mm; color: #aab3c2; }
.done { margin-top: 12mm; font-size: 10pt; color: var(--slate); }
.course { margin-top: 2.6mm; max-width: 182mm; font-family: 'CertSerif', Georgia, serif; font-weight: 500; font-size: 22.5pt; line-height: 1.16; color: var(--navy); text-wrap: balance; }
.course.long { font-size: 19pt; }

.facts { margin-top: auto; display: grid; grid-template-columns: 1fr 1fr 1.35fr; gap: 8mm; border-top: .3mm solid var(--hair); padding-top: 4mm; }
.facts dt { font-size: 6.4pt; letter-spacing: .22em; text-transform: uppercase; color: var(--slate); font-weight: 500; }
.facts dd { margin-top: 1.4mm; font-size: 10.5pt; font-weight: 600; color: var(--ink); }

.facts.two { grid-template-columns: 1fr 2.35fr; }
.sign { margin-top: 12mm; display: flex; align-items: flex-end; justify-content: space-between; }
.sig { width: 78mm; position: relative; padding-top: 2.6mm; border-top: .35mm solid var(--ink); }
.sig img { position: absolute; left: 4mm; bottom: calc(100% - 1.2mm); height: 20mm; mix-blend-mode: multiply; }
.sig b { display: block; font-size: 10.5pt; font-weight: 600; }
.sig span { display: block; margin-top: .8mm; font-size: 8pt; color: var(--slate); }
.stamp { width: 25mm; height: 25mm; margin-right: 6mm; object-fit: contain; mix-blend-mode: multiply; opacity: .92; }

.licence { margin-top: 6mm; padding-top: 3mm; border-top: .3mm solid var(--hair); font-size: 6.9pt; line-height: 1.55; color: var(--slate); }
</style>
</head>
<body>
<div class="page">

  <aside class="band">
    <div>
      @if($logoB64)<img class="logo" src="{{ $logoB64 }}" alt="">@endif
      <div class="brand">Blue Arrow<small>Management Consultants</small></div>
    </div>

    <dl class="meta">
      <dt>Certificate No.</dt><dd>{{ $certNo }}</dd>
      <dt>Date issued</dt><dd>{{ $trainingDate }}</dd>
    </dl>

    <div class="verify">
      <div class="qr"><img src="{{ $qrB64 }}" alt=""></div>
      <p><strong>Verify</strong>Scan to confirm this certificate is genuine</p>
    </div>
  </aside>

  <main class="main">
    <div class="eyebrow">Certificate of Completion</div>

    <div class="certify">This is to certify that</div>
    <div class="name {{ $nameClass }}">{{ $training->employee_name }}</div>
    <div class="rule"></div>
    <div class="role">@if($training->employee_role)<b>{{ $training->employee_role }}</b><i>|</i>@endif{{ $training->client->company_name }}</div>

    <div class="done">has successfully completed the professional training programme</div>
    <div class="course {{ $courseClass }}">{{ $training->training_type }}</div>

    <dl class="facts {{ $training->expiry_date ? '' : 'two' }}">
      <div><dt>Training date</dt><dd>{{ $trainingDate }}</dd></div>
      @if($training->expiry_date)<div><dt>Valid until</dt><dd>{{ $training->expiry_date->format('d F Y') }}</dd></div>@endif
      <div><dt>Delivered by</dt><dd>Blue Arrow Management Consultants</dd></div>
    </dl>

    <div class="sign">
      <div class="sig">
        @if($sigB64)<img src="{{ $sigB64 }}" alt="">@endif
        <b>{{ $training->signatory_name ?: 'Authorised Signatory' }}</b>
        <span>{{ $training->signatory_title ?: 'Director' }}</span>
      </div>
      @if($stampB64)<img class="stamp" src="{{ $stampB64 }}" alt="">@else<span></span>@endif
    </div>

    <p class="licence">Blue Arrow Management Consultants is authorised to provide Professional and Management Development Training under Licence No. 3003-02, issued by Sharjah Research Technology and Innovation Park (SRTIP). Issued as evidence of attendance and successful completion of the programme named above.</p>
  </main>

</div>
</body>
</html>
