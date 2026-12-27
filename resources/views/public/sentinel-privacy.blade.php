@extends('layouts.public')

@section('title', 'Sentinel AML Privacy Policy | Blue Arrow')
@section('meta_description', 'How Blue Arrow collects, uses and protects information in the Sentinel AML mobile app and platform.')

@section('content')
<style>
.sp{color:#4b5563;font-size:.9rem;line-height:1.7}
.sp h1{font-size:2.25rem;font-weight:800;color:#111827;margin:.5rem 0 .75rem;line-height:1.2}
.sp h2{font-size:1.2rem;font-weight:700;color:#111827;margin:2.5rem 0 .75rem}
.sp h2 .sec-num{color:#9ca3af;margin-right:.6rem;font-size:.85rem}
.sp p{margin:.75rem 0}.sp ul{list-style:disc;padding-left:1.25rem;margin:.75rem 0}.sp li{margin:.4rem 0}
.sp a{text-decoration:underline}.sp strong{color:#1f2937}
.sp .page-tag,.sp .camera-box-label,.sp .warning-label,.sp .toc-label{font-size:.75rem;font-weight:700;letter-spacing:.08em;color:#6b7280}
.sp .page-meta{display:flex;flex-wrap:wrap;gap:1rem;font-size:.8rem;color:#6b7280}
.sp .toc,.sp .highlight-box,.sp .camera-box,.sp .warning-box,.sp .contact-box{border:1px solid #e5e7eb;background:#f9fafb;border-radius:.75rem;padding:1rem 1.25rem;margin:1.25rem 0}
.sp .toc-links{display:flex;flex-wrap:wrap;gap:.25rem 1.25rem;margin-top:.5rem}
</style>
<section class="sp max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">


  <!-- Hero -->
  <div class="page-hero">
    <div class="page-tag">LEGAL · PRIVACY</div>
    <h1>Privacy Policy</h1>
    <p style="font-size:16px;color:var(--text2);max-width:600px;font-weight:300;line-height:1.7;margin-bottom:0;">
      This policy describes how Blue Arrow Management Consultants collects, uses, and protects information when you use the Sentinel AML mobile application and platform.
    </p>
    <div class="page-meta">
      <div class="meta-chip">Last updated: <span>December 2026</span></div>
      <div class="meta-chip">Effective: <span>December 2026</span></div>
      <div class="meta-chip">Applies to: <span>Sentinel AML Mobile & Web</span></div>
    </div>
  </div>

  <!-- ToC -->
  <div class="toc">
    <div class="toc-label">CONTENTS</div>
    <div class="toc-links">
      <a href="#s1">Information We Collect</a>
      <a href="#s2">Camera Permission</a>
      <a href="#s3">How We Use Your Information</a>
      <a href="#s4">Data Sharing</a>
      <a href="#s5">Data Storage & Security</a>
      <a href="#s6">Data Retention</a>
      <a href="#s7">Your Rights</a>
      <a href="#s8">Children's Privacy</a>
      <a href="#s9">Changes to This Policy</a>
      <a href="#s10">Contact Us</a>
    </div>
  </div>

  <!-- Intro highlight -->
  <div class="highlight-box">
    <p>By using the Sentinel AML application, you agree to the practices described in this Privacy Policy. This policy applies to the Sentinel AML mobile application (iOS and Android) and the web platform at <strong>aml.bluearrow.ae</strong>, both operated by <strong>Blue Arrow Management Consultants FZC</strong>, United Arab Emirates.</p>
  </div>

  <!-- Section 1 -->
  <div class="policy-section" id="s1">
    <h2><span class="sec-num">01</span>Information We Collect</h2>
    <div class="section-card">
      <p>We collect the following categories of information when you use the Sentinel platform:</p>
      <ul>
        <li><strong>Account information</strong> — Your name, email address, company name, and role, provided when your account is created by your organisation's administrator.</li>
        <li><strong>Screening data</strong> — Names, dates of birth, ID numbers, nationalities, and wallet addresses that you submit for AML screening purposes. This data is processed to generate sanctions, PEP, and adverse media results.</li>
        <li><strong>Document images</strong> — If your organisation uses the document scanning feature, photos or files of identity documents (passports, Emirates IDs) and trade licences are processed to read their fields. Images are not stored after the fields are read.</li>
        <li><strong>Case records</strong> — Screening results, case notes, MLRO review decisions, and audit logs associated with your account, retained for compliance purposes.</li>
        <li><strong>Device information</strong> — Device type and operating system version, collected for compatibility, security, and session management purposes.</li>
        <li><strong>Usage logs</strong> — Timestamps of screening activity and login events, retained as part of the compliance audit trail.</li>
      </ul>
    </div>
  </div>

  <!-- Section 2 -->
  <div class="policy-section" id="s2">
    <h2><span class="sec-num">02</span>Camera and Photos Permission</h2>
    <div class="section-card">
      <p>The Sentinel mobile application asks for access to your camera, and lets you pick a photo or file, for one purpose only:</p>

      <div class="camera-box">
        <div class="camera-box-label">DOCUMENT SCANNING</div>
        <p style="margin:0;font-size:13px;color:var(--text2);">To photograph an identity document (passport or Emirates ID) or a trade licence, so its details can fill in the screening form. The image is sent over an encrypted connection to our server, which uses our AI service provider (Anthropic) to read the fields. You check and confirm what was read before anything is screened. Images are not stored after the fields are read.</p>
      </div>

      <p style="margin-top:16px;">The camera and photo picker open only when you tap the scan button in the application. The app does not access your camera in the background at any time.</p>
    </div>
  </div>

  <!-- Section 3 -->
  <div class="policy-section" id="s3">
    <h2><span class="sec-num">03</span>How We Use Your Information</h2>
    <div class="section-card">
      <ul>
        <li>To provide AML sanctions screening services against global watchlists including OFAC, UN, EU, UK, and UAE sanctions lists</li>
        <li>To generate adverse media and PEP (Politically Exposed Person) screening results</li>
        <li>To maintain case management records and audit trails for your organisation's regulatory compliance obligations</li>
        <li>To authenticate users and maintain account and session security</li>
        <li>To enforce your organisation's screening quotas and access permissions</li>
        <li>To generate PDF compliance reports for MLRO review and regulatory inspection</li>
        <li>To operate the ongoing monitoring service and notify your team of changes in subject status</li>
        <li>To improve the accuracy, performance, and reliability of our screening services</li>
      </ul>
      <p>We do not use your data for advertising, profiling unrelated to compliance, or any purpose beyond the operation of the Sentinel AML platform.</p>
    </div>
  </div>

  <!-- Section 4 -->
  <div class="policy-section" id="s4">
    <h2><span class="sec-num">04</span>Data Sharing</h2>
    <div class="section-card">
      <p>We do not sell your personal data under any circumstances. We share data only in the following limited circumstances:</p>
      <ul>
        <li><strong>AI document processing (Anthropic)</strong> — Document images sent for scanning are processed by Anthropic's API to read their fields. Anthropic's commercial data processing terms apply: it does not use this data to train its models and keeps it only for a limited period.</li>
        <li><strong>Sanctions and PEP lists</strong> — Sanctions and PEP checks run against Blue Arrow's own copy of the lists, compiled from official sources, OpenSanctions and Wikidata. Your screening queries are not sent to these sources.</li>
        <li><strong>Adverse media search</strong> — To find news about a subject, the name screened (and, for individuals, their country) is sent as a search query to news search providers (Serper, a Google search service, and Newsdata.io).</li>
        <li><strong>Your organisation</strong> — Screening results, case data, and audit logs are accessible to all authorised users within your organisation's Sentinel account as configured by your administrator.</li>
        <li><strong>Legal obligations</strong> — We may disclose information where required by applicable UAE law or regulation, including to the UAE Financial Intelligence Unit (UAEFIU) or other competent authorities where legally required.</li>
        <li><strong>Service providers</strong> — Our server hosting provider, and Google Workspace for sending account emails (such as password resets), operating under appropriate data processing agreements and security standards.</li>
      </ul>
    </div>
  </div>

  <!-- Section 5 -->
  <div class="policy-section" id="s5">
    <h2><span class="sec-num">05</span>Data Storage & Security</h2>
    <div class="section-card">
      <p>Your data is stored on secure servers in Europe operated by our hosting provider. We implement the following security controls:</p>
      <ul>
        <li>All data is transmitted over HTTPS using TLS 1.2 or higher</li>
        <li>Authentication tokens are stored in encrypted secure storage on your device (iOS Keychain / Android Keystore)</li>
        <li>Access is controlled by role-based permissions — analysts cannot access administrative functions</li>
        <li>Session isolation is enforced — each user account can be signed in on one computer and one phone at a time</li>
        <li>Audit logs are maintained for all screening, case management, and administrative activity</li>
        <li>The mobile app locks after a period away and asks for Face ID, fingerprint or the device passcode where available</li>
        <li>Document images are processed transiently and are not written to persistent storage</li>
      </ul>
    </div>
  </div>

  <!-- Section 6 -->
  <div class="policy-section" id="s6">
    <h2><span class="sec-num">06</span>Data Retention</h2>
    <div class="section-card">
      <p>Screening records and case data are retained for a minimum of <strong>5 years</strong> in accordance with UAE AML/CFT regulations (Federal Decree-Law No. 10 of 2025 and its executive regulations). This retention period may be extended where required by applicable law or ongoing regulatory proceedings.</p>
      <p>Account data is retained for the duration of your organisation's active subscription and for 2 years thereafter, unless a deletion request is submitted and legally permitted.</p>
      <p>Document images captured during scanning are not retained — they are processed transiently and discarded immediately after field extraction is complete.</p>
      <div class="warning-box">
        <div class="warning-label">⚠ REGULATORY NOTE</div>
        <p>Due to AML/CFT record-keeping obligations under UAE law, certain screening and case records cannot be deleted on request and must be retained for the statutory minimum period. We will clearly communicate this where it applies to a deletion request.</p>
      </div>
    </div>
  </div>

  <!-- Section 7 -->
  <div class="policy-section" id="s7">
    <h2><span class="sec-num">07</span>Your Rights</h2>
    <div class="section-card">
      <p>Subject to applicable UAE law, you have the following rights in relation to your personal data:</p>
      <ul>
        <li><strong>Access</strong> — Request a copy of the personal data we hold about you</li>
        <li><strong>Correction</strong> — Request correction of inaccurate or incomplete personal data</li>
        <li><strong>Deletion</strong> — Request deletion of your account and associated personal data (subject to statutory retention requirements)</li>
        <li><strong>Objection</strong> — Object to certain processing of your personal data</li>
        <li><strong>Portability</strong> — Request a structured copy of your personal data in a machine-readable format</li>
      </ul>
      <p>To exercise any of these rights, use the <a href="{{ route('sentinel.delete-request') }}">account deletion request form</a>, or contact us directly using the details in Section 10 below.</p>
      <p>We will respond to requests within 30 days. Note that certain data required for regulatory compliance cannot be deleted on request — we will explain clearly where this applies.</p>
    </div>
  </div>

  <!-- Section 8 -->
  <div class="policy-section" id="s8">
    <h2><span class="sec-num">08</span>Children's Privacy</h2>
    <div class="section-card">
      <p>The Sentinel AML platform is a professional compliance tool intended exclusively for use by authorised employees and representatives of regulated businesses. It is not directed at, and should not be used by, individuals under the age of 18.</p>
      <p>We do not knowingly collect personal data from minors. If you believe a minor has provided data through our platform, please contact us immediately using the details in Section 10.</p>
    </div>
  </div>

  <!-- Section 9 -->
  <div class="policy-section" id="s9">
    <h2><span class="sec-num">09</span>Changes to This Policy</h2>
    <div class="section-card">
      <p>We may update this Privacy Policy from time to time to reflect changes in our practices, technology, legal requirements, or for other operational reasons. We will notify account administrators of material changes by email.</p>
      <p>The date at the top of this page indicates when the policy was last revised. Continued use of the Sentinel platform after changes are posted constitutes acceptance of the updated policy.</p>
      <p>We encourage you to review this policy periodically to stay informed about how we protect your information.</p>
    </div>
  </div>

  <!-- Section 10 -->
  <div class="policy-section" id="s10">
    <h2><span class="sec-num">10</span>Contact Us</h2>
    <p>For privacy-related enquiries, data access requests, or account deletion requests, please contact us using any of the following:</p>
    <div class="contact-box">
      <p><strong>Blue Arrow Management Consultants FZC</strong></p>
      <p style="color:var(--text3);font-size:12px;font-family:var(--mono);letter-spacing:0.5px;margin:8px 0 16px;">United Arab Emirates</p>
      <p>Email: <a href="mailto:compliance@bluearrow.ae">compliance@bluearrow.ae</a></p>
      <p>Platform: <a href="{{ route('sentinel') }}">bluearrow.ae/sentinel</a></p>
      <p>Website: <a href="https://bluearrow.ae" target="_blank">bluearrow.ae</a></p>
      <p style="margin-top:16px;font-size:12px;color:var(--text3);">We aim to respond to all privacy enquiries within 5 business days.</p>
    </div>
  </div>
</section>
@endsection
