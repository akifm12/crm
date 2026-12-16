<?php
// app/Http/Controllers/Admin/SentinelAdminController.php
// Tools → Sentinel: one place to run Sentinel AML (aml.bluearrow.ae): sign-ups, clients and their plans,
// users and roles, API keys, orders and the activity log. Sentinel does the work (services/SentinelAdmin.php).

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SentinelAdmin;
use Illuminate\Http\Request;

class SentinelAdminController extends Controller
{
    private const TABS = ['overview', 'signups', 'enquiries', 'clients', 'users', 'orders', 'requests', 'idscans', 'log'];
    private const PLANS = ['TRIAL' => 'Trial', 'ESSENTIAL' => 'Essential', 'COMPLETE' => 'Complete',
                           'API' => 'Corporate API', 'PREMIUM' => 'Premium data'];
    private const ROLES = ['analyst' => 'Analyst', 'mlro' => 'MLRO', 'admin' => 'Admin (Blue Arrow only)'];

    private const BLUE_ARROW_ID = 2;                 // our own company in Sentinel
    private const PAID_PLANS = ['ESSENTIAL', 'COMPLETE', 'API', 'PREMIUM', 'STANDARD'];
    private const GROUPS = ['all' => 'All', 'trial' => 'Trials', 'paying' => 'Paying', 'api' => 'API clients', 'portal' => 'Portal tenants'];
    private const EXPIRY_WINDOW_DAYS = 60;

    public function __construct(private SentinelAdmin $sentinel) {}

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';
        $q   = trim((string) $request->query('q', ''));

        $group = array_key_exists((string) $request->query('group'), self::GROUPS) ? $request->query('group') : 'all';
        if ($tab === 'clients' && $group === 'trial') {
            $tab = 'signups';                        // trials are people (many share one "Trial" client)
        }

        $data = match ($tab) {
            'overview' => $this->home(),
            'signups'  => $this->trialPeople($q),
            'clients'  => $this->clientList($group, $q),
            'users'    => $this->sentinel->get('/users', ['q' => $q]),
            'orders'   => $this->sentinel->orders(),
            'requests' => $this->sentinel->get('/key-requests'),
            'log'      => $this->sentinel->get('/log'),
            'idscans'  => $this->billing($request->query('month')),
            // Plan enquiries from bluearrow.ae/sentinel (SentinelController::enquire), kept in the portal's contact messages
            'enquiries' => \App\Models\ContactMessage::where('message', 'like', '[Sentinel enquiry]%')
                              ->latest('id')->take(200)->get()->toArray(),
        };
        $clients = in_array($tab, ['users', 'signups'], true) ? ($this->sentinel->get('/companies') ?? []) : [];
        // Provider search counts and transaction monitoring sit under Billing
        $media   = $tab === 'idscans' ? $this->sentinel->mediaUsage() : null;
        $tm      = $tab === 'idscans' ? $this->sentinel->get('/transaction-monitoring') : null;

        return view('admin.sentinel.index', [
            'tab' => $tab, 'q' => $q, 'data' => $data, 'clients' => $clients, 'media' => $media, 'tm' => $tm,
            'group' => $group, 'groups' => self::GROUPS,
            'plans' => self::PLANS, 'roles' => self::ROLES, 'configured' => $this->sentinel->configured(),
        ]);
    }

    // ── Home, client list and monthly bill ────────────────────────────────

    /** Every client, ours and portal tenants; null if Sentinel can't be reached. */
    private function companies(string $q = ''): ?array
    {
        $direct = $this->sentinel->get('/companies', array_filter(['q' => $q]));
        $portal = $this->sentinel->get('/companies', array_filter(['q' => $q, 'portal' => '1']));
        if ($direct === null || $portal === null) {
            return null;
        }
        return array_map(function ($c) {
            $paying = in_array($c['plan'], self::PAID_PLANS, true) && $c['expiry_date']
                      && ! $c['portal_tenant_id'] && $c['id'] != self::BLUE_ARROW_ID;
            $c['is_portal'] = (bool) $c['portal_tenant_id'];
            $c['is_trial']  = $c['plan'] === 'TRIAL';
            $c['is_paying'] = $paying;
            $c['is_api']    = $paying && ($c['plan'] === 'API' || $c['api_keys'] > 0);
            $c['days_left'] = $paying ? (int) now('Asia/Dubai')->startOfDay()->diffInDays(
                \Carbon\Carbon::parse($c['expiry_date'])->timezone('Asia/Dubai')->startOfDay(), false) : null;
            return $c;
        }, array_merge($direct, $portal));
    }

    private function clientList(string $group, string $q): ?array
    {
        $all = $this->companies($q);
        if ($all === null) {
            return null;
        }
        $rows = collect($all);
        if ($group !== 'all') {
            $rows = $rows->where('is_' . $group, true);
        }
        $scans = collect($this->sentinel->get('/id-scan-usage')['clients'] ?? [])->pluck('read', 'id');

        return $rows->map(fn ($c) => $c + ['scans_month' => (int) ($scans[$c['id']] ?? 0)])
            ->sortBy([['is_paying', 'desc'], ['is_portal', 'asc'], ['name', 'asc']])->values()->all();
    }

    /** One calendar month (UAE) of ID scans, priced; each client's scans also counted per user. */
    private function billing(?string $month): ?array
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month) ? $month : now('Asia/Dubai')->format('Y-m');
        $d = $this->sentinel->get('/id-scan-usage', ['month' => $month]);
        if ($d === null) {
            return null;
        }
        $price = config('sentinel.id_scan_price_aed');
        $d['clients'] = array_map(function ($c) use ($month, $price) {
            $c['billed'] = $this->billable($c['id']);
            $c['amount'] = $c['billed'] ? round($c['read'] * $price, 2) : 0.0;
            $detail = $c['read'] ? $this->sentinel->get('/id-scan-usage', ['month' => $month, 'companyId' => $c['id']]) : null;
            $c['users'] = collect($detail['scans'] ?? [])->where('status', '!=', 'FAILED')
                ->countBy(fn ($s) => $s['user_email'] ?: 'via API')->sortDesc()->all();
            return $c;
        }, $d['clients']);
        $d['price']  = $price;
        $d['scans']  = collect($d['clients'])->where('billed', true)->sum('read');
        $d['amount'] = round(collect($d['clients'])->sum('amount'), 2);
        $d['vat']    = round($d['amount'] * config('sentinel.vat_rate'), 2);
        return $d;
    }

    /** What needs attention today, plus the headline counts. */
    private function home(): ?array
    {
        $all = $this->companies();
        $overview = $this->sentinel->get('/overview');
        if ($all === null || $overview === null) {
            return null;
        }
        $all = collect($all);
        $trials = $this->trialPeople() ?? [];
        $paying = $all->where('is_paying', true);
        $since = now()->subDays(30);

        return [
            'counts' => [
                'trial'  => count($trials),
                'paying' => $paying->count(),
                'api'    => $all->where('is_api', true)->count(),
                'portal' => $all->where('is_portal', true)->count(),
            ],
            'expiring'     => $paying->where('days_left', '<=', self::EXPIRY_WINDOW_DAYS)->sortBy('days_left')->values()->all(),
            'next_renewal' => $paying->sortBy('days_left')->first(),
            'window'       => self::EXPIRY_WINDOW_DAYS,
            'new_trials'   => collect($trials)->filter(fn ($u) => \Carbon\Carbon::parse($u['created_at'])->gte($since))->values()->all(),
            'enquiries'    => \App\Models\ContactMessage::where('message', 'like', '[Sentinel enquiry]%')
                                  ->where('created_at', '>=', $since)->latest('id')->get()->toArray(),
            'open_orders'  => $overview['open_orders'],
            'key_requests' => $overview['pending_key_requests'],
            'this_month'   => $this->billing(null),
            'last_month'   => $this->billing(now('Asia/Dubai')->startOfMonth()->subMonth()->format('Y-m')),
        ];
    }

    public function company(int $id)
    {
        $data = $this->sentinel->get("/companies/{$id}");
        abort_if($data === null, 404, 'Client not found in Sentinel');
        return view('admin.sentinel.company', [
            'd' => $data, 'plans' => self::PLANS, 'roles' => self::ROLES,
            'clients' => $this->sentinel->get('/companies') ?? [],
            'tm' => $this->sentinel->get("/transaction-monitoring/companies/{$id}"),
        ]);
    }

    // ── Clients ───────────────────────────────────────────────────────────

    public function storeCompany(Request $request)
    {
        $v = $request->validate(['name' => 'required|string|max:200', 'plan' => 'required|string']);
        $r = $this->sentinel->send('POST', '/companies', $v);
        return $r['ok']
            ? redirect()->route('sentinel-admin.company', $r['data']['id'])->with('success', "Client “{$v['name']}” created.")
            : back()->with('error', $r['error'])->withInput();
    }

    public function updateCompany(Request $request, int $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200', 'quota' => 'nullable|integer|min:0',
            'data_tier' => 'required|in:standard,premium',
        ]);
        return $this->done($this->sentinel->send('PATCH', "/companies/{$id}", [
            'name' => $v['name'], 'quota' => $v['quota'], 'dataTier' => $v['data_tier'],
            'idScanEnabled' => $request->boolean('id_scan_enabled'),
        ]), 'Client details saved.');
    }

    public function changePlan(Request $request, int $id)
    {
        $v = $request->validate(['plan' => 'required|string', 'expiry_date' => 'nullable|date_format:Y-m-d']);
        return $this->done($this->sentinel->send('POST', "/companies/{$id}/plan",
            ['plan' => $v['plan'], 'expiryDate' => $v['expiry_date'] ?? null]),
            'Plan changed to ' . (self::PLANS[$v['plan']] ?? $v['plan']) . '. The team has been emailed.');
    }

    // The Transaction Monitoring add-on: on or off (records are always kept)
    public function transactionMonitoring(Request $request, int $id)
    {
        $on = $request->boolean('enabled');
        return $this->done($this->sentinel->send('PUT', "/transaction-monitoring/companies/{$id}", ['enabled' => $on]),
            $on ? 'Transaction monitoring switched on. The client sees a Transactions tab in Sentinel.' : 'Transaction monitoring switched off. Existing records are kept.');
    }

    public function destroyCompany(int $id)
    {
        $r = $this->sentinel->send('DELETE', "/companies/{$id}");
        return $r['ok']
            ? redirect()->route('sentinel-admin.index', ['tab' => 'clients'])->with('success', 'Client deleted.')
            : back()->with('error', $r['error']);
    }

    // ── API keys ──────────────────────────────────────────────────────────

    public function storeKey(Request $request, int $id)
    {
        $v = $request->validate(['mode' => 'required|in:live,test', 'label' => 'nullable|string|max:200']);
        $r = $this->sentinel->send('POST', "/companies/{$id}/keys", $v);
        if (! $r['ok']) {
            return back()->with('error', $r['error']);
        }
        // Shown once on the next page; Sentinel only keeps its hash
        return back()->with('new_key', $r['data'])->with('success', ucfirst($v['mode']) . ' API key created. Copy it now: it will not be shown again.');
    }

    public function revokeKey(int $id, string $keyId)
    {
        return $this->done($this->sentinel->send('DELETE', "/companies/{$id}/keys/" . rawurlencode($keyId)), 'API key revoked.');
    }

    // ── Users ─────────────────────────────────────────────────────────────

    public function storeUser(Request $request)
    {
        $v = $request->validate([
            'email' => 'required|email|max:255', 'full_name' => 'required|string|max:200',
            'company_id' => 'required|integer', 'role' => 'required|in:analyst,mlro,admin',
        ]);
        return $this->done($this->sentinel->send('POST', '/users', [
            'email' => $v['email'], 'fullName' => $v['full_name'], 'companyId' => $v['company_id'], 'role' => $v['role'],
        ]), "User {$v['email']} created. They have been emailed a link to set their password.");
    }

    public function updateUser(Request $request, int $userId)
    {
        $v = $request->validate([
            'full_name' => 'nullable|string|max:200', 'role' => 'nullable|in:analyst,mlro,admin',
            'company_id' => 'nullable|integer', 'quota' => 'nullable|integer|min:0',
            'expiry_date' => 'nullable|date_format:Y-m-d', 'is_active' => 'nullable|in:0,1',
            'monitoring_access' => 'nullable|in:0,1',
        ]);
        $payload = array_filter([
            'fullName' => $v['full_name'] ?? null, 'role' => $v['role'] ?? null, 'companyId' => $v['company_id'] ?? null,
            'quota' => $v['quota'] ?? null, 'expiryDate' => $v['expiry_date'] ?? null,
        ], fn ($x) => $x !== null && $x !== '');
        foreach (['is_active' => 'isActive', 'monitoring_access' => 'monitoringAccess'] as $field => $key) {
            if (isset($v[$field])) {
                $payload[$key] = $v[$field] === '1';
            }
        }
        $message = match (true) {
            ($payload['isActive'] ?? null) === false => 'User deactivated: they can no longer sign in.',
            ($payload['isActive'] ?? null) === true  => 'User reactivated.',
            default                                   => 'User saved.',
        };
        return $this->done($this->sentinel->send('PATCH', "/users/{$userId}", $payload), $message);
    }

    public function passwordLink(int $userId)
    {
        return $this->done($this->sentinel->send('POST', "/users/{$userId}/password-link"), 'Password reset link emailed to the user.');
    }

    public function convertUser(Request $request, int $userId)
    {
        $v = $request->validate([
            'company_name' => 'required|string|max:200', 'plan' => 'required|string',
            'expiry_date' => 'nullable|date_format:Y-m-d',
        ]);
        $r = $this->sentinel->send('POST', "/users/{$userId}/convert", [
            'companyName' => $v['company_name'], 'plan' => $v['plan'], 'expiryDate' => $v['expiry_date'] ?? null,
        ]);
        return $r['ok']
            ? redirect()->route('sentinel-admin.company', $r['data']['companyId'])
                ->with('success', "“{$v['company_name']}” is now a client on " . (self::PLANS[$v['plan']] ?? $v['plan']) . '.')
            : back()->with('error', $r['error'])->withInput();
    }

    public function destroyUser(int $userId)
    {
        return $this->done($this->sentinel->send('DELETE', "/users/{$userId}"), 'User deleted.');
    }

    // ── Orders and API key requests ───────────────────────────────────────

    public function orderPaid(Request $request, int $orderId)
    {
        $v = $request->validate(['invoice_ref' => 'nullable|string|max:100']);
        return $this->done($this->sentinel->send('POST', "/admin/orders/{$orderId}/paid",
            ['invoiceRef' => $v['invoice_ref'] ?? null], '/billing'),
            'Order marked paid: the plan is active and the client has been emailed.');
    }

    public function orderCancel(int $orderId)
    {
        return $this->done($this->sentinel->send('POST', "/admin/orders/{$orderId}/cancel", [], '/billing'), 'Order cancelled.');
    }

    public function keyRequestStatus(Request $request, int $requestId)
    {
        $v = $request->validate(['status' => 'required|in:PENDING,CONTACTED,ISSUED,DECLINED']);
        return $this->done($this->sentinel->send('PATCH', "/key-requests/{$requestId}", $v), 'Request updated.');
    }

    // ── ID scan billing ───────────────────────────────────────────────────
    // CSV of one month: every client (no company), or one client's scans one by one (invoice backup).

    public function idScanExport(Request $request)
    {
        $month   = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? $request->query('month') : now('Asia/Dubai')->format('Y-m');
        $company = (int) $request->query('company');
        $price   = (float) config('sentinel.id_scan_price_aed');

        if ($company) {
            $d = $this->sentinel->get('/id-scan-usage', ['month' => $month, 'companyId' => $company]);
            abort_if($d === null || ! $d['company'], 404, 'Client not found in Sentinel');
            $rows = [['date (UAE)', 'document', 'status', 'billable', 'case', 'confirmed by', 'user', 'via API']];
            foreach ($d['scans'] as $s) {
                $rows[] = [\Carbon\Carbon::parse($s['created_at'])->timezone('Asia/Dubai')->format('Y-m-d H:i'),
                    str_replace('_', ' ', $s['document_type'] ?? ''), $s['status'], $s['status'] === 'FAILED' ? 'no' : 'yes',
                    $s['case_id'] ?? '', $s['confirmed_by'] ?? '', $s['user_email'] ?? '', $s['via_api'] ? 'yes' : 'no'];
            }
            $name = 'id-scans-' . \Illuminate\Support\Str::slug($d['company']['name']) . "-{$month}.csv";
        } else {
            $d = $this->sentinel->get('/id-scan-usage', ['month' => $month]);
            abort_if($d === null, 502, 'Sentinel did not answer');
            $rows = [array_merge(['client', 'plan', 'documents read (billable)', 'confirmed', 'not readable (not billed)', 'via API', 'our reading cost (USD)'],
                                 ['price per document (AED)', 'amount (AED)', 'VAT (AED)', 'total (AED)'])];
            foreach ($d['clients'] as $c) {
                $rows[] = array_merge([$c['name'], $c['plan'], $c['read'], $c['confirmed'], $c['failed'], $c['via_api'], $c['cost_usd']],
                                      $this->priced($c, $price));
            }
            $name = "id-scans-all-clients-{$month}.csv";
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel: UTF-8
            foreach ($rows as $r) fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function billable(int $companyId): bool
    {
        return ! in_array($companyId, config('sentinel.unbilled_company_ids', [self::BLUE_ARROW_ID]), true);
    }

    /** Trial sign-ups who are people: Sentinel also makes an "api-company-…" login for each API key. */
    private function trialPeople(string $q = ''): ?array
    {
        $users = $this->sentinel->get('/users', ['trial' => '1', 'q' => $q]);
        return $users === null ? null : array_values(array_filter($users, fn ($u) => ! str_starts_with($u['email'], 'api-company-')));
    }

    private function priced(array $c, float $price): array
    {
        $amount = $this->billable($c['id']) ? round($c['read'] * $price, 2) : 0;
        $vat = round($amount * config('sentinel.vat_rate'), 2);
        return [$price, $amount, $vat, round($amount + $vat, 2)];
    }

    private function done(array $r, string $success)
    {
        return $r['ok'] ? back()->with('success', $success) : back()->with('error', $r['error'])->withInput();
    }
}
