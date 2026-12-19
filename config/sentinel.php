<?php
// config/sentinel.php — Sentinel AML API (screening engine shared with aml.bluearrow.ae)

return [
    'base_url' => env('SENTINEL_URL', 'http://127.0.0.1:8085/api'),
    // Service key bound to the portal's Sentinel user; created in Sentinel's api_keys
    'api_key'  => env('SENTINEL_API_KEY'),
    // Admin service key (Sentinel user portal-admin@bluearrow.ae) for Tools → Sentinel
    'admin_key' => env('SENTINEL_ADMIN_KEY'),
    // Copy each portal user to Sentinel as a login with the same email and password
    'sync_logins' => (bool) env('SENTINEL_LOGIN_SYNC', false),
    // Monthly bill: price of one ID scan (OCR) read in Sentinel, before VAT
    'id_scan_price_aed' => (float) env('SENTINEL_ID_SCAN_PRICE_AED', 1),
    'vat_rate' => 0.05,
    // Our own Sentinel clients, shown on the bill but not charged: Blue Arrow, API sandbox, app-store review demo
    'unbilled_company_ids' => [2, 323, 385],
];
