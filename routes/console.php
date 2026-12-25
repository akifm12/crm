<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Public site content engine ──────────────────────────────────────────────
Schedule::command('content:fetch-rss')->hourly();
Schedule::command('content:ai-digest')->dailyAt('07:00');

// ── AML ongoing monitoring ───────────────────────────────────────────────────
Schedule::command('monitoring:run')->dailyAt('02:00');

// ── Sentinel: Blue Arrow's review decisions → tenants' screening history ─────
Schedule::command('sentinel:sync')->everyTenMinutes()->withoutOverlapping();

// ── TFS: list notices → every tenant's customers ─────────────────────────────
Schedule::command('tfs:sync')->everyTenMinutes()->withoutOverlapping();
