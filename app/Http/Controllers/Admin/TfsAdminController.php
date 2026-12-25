<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TfsNotice;
use App\Models\TfsSubmission;
use App\Services\TfsScanner;
use Illuminate\Support\Facades\Artisan;

/** Every tenant's position on each list notice, for Blue Arrow to file from. */
class TfsAdminController extends Controller
{
    public function index()
    {
        $notices = TfsNotice::with('scans')->orderByDesc('notice_date')->orderByDesc('id')->limit(30)->get();
        $filed   = TfsSubmission::whereNotNull('tfs_notice_id')->whereNotNull('survey_evidence_path')->get()->groupBy('tfs_notice_id');
        $tenants = Tenant::where('is_active', true)->count();

        return view('admin.tfs.index', compact('notices', 'filed', 'tenants'));
    }

    public function show(TfsScanner $scanner, TfsNotice $notice)
    {
        $subs = TfsSubmission::where('tfs_notice_id', $notice->id)->latest()->get()->unique('tenant_id')->keyBy('tenant_id');
        $rows = Tenant::where('is_active', true)->orderBy('name')->get()->map(fn ($t) => [
            'tenant' => $t,
            'scan'   => $scanner->scanIfStale($notice, $t),
            'sub'    => $subs->get($t->id),
        ]);

        return view('admin.tfs.show', compact('notice', 'rows'));
    }

    public function sync()
    {
        Artisan::call('tfs:sync');

        return back()->with('success', trim(Artisan::output()));
    }
}
