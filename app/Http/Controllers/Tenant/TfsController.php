<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TfsNotice;
use App\Models\TfsSubmission;
use App\Services\TfsScanner;
use Illuminate\Http\Request;
use App\Services\TfsService;
use Illuminate\Support\Facades\Storage;

/**
 * One record per TFS alert: the tenant's unique survey link, plus two pieces of evidence
 * they upload themselves — a screenshot of the completed survey and a screenshot of the
 * search of their client list showing no match. The portal never answers the survey.
 */
class TfsController extends Controller
{
    public function __construct(private TfsService $tfs) {}

    private const EVIDENCE = [
        'survey' => 'survey_evidence_path',
        'search' => 'search_evidence_path',
    ];

    public function index(TfsScanner $scanner)
    {
        $tenant  = app('tenant');
        $notices = TfsNotice::orderByDesc('notice_date')->orderByDesc('id')->limit(30)->get();
        $scans   = $notices->mapWithKeys(fn ($n) => [$n->id => $scanner->scanIfStale($n, $tenant)]);
        $filed   = TfsSubmission::where('tenant_id', $tenant->id)->whereNotNull('tfs_notice_id')->latest()->get()->unique('tfs_notice_id')->keyBy('tfs_notice_id');
        // Records made by pasting a link without a notice
        $submissions = TfsSubmission::where('tenant_id', $tenant->id)->whereNull('tfs_notice_id')->latest()->paginate(20);

        return view('tenant.tfs.index', compact('tenant', 'notices', 'scans', 'filed', 'submissions'));
    }

    public function notice(TfsScanner $scanner, string $slug, TfsNotice $notice)
    {
        $tenant     = app('tenant');
        $scan       = $scanner->scanIfStale($notice, $tenant);
        $submission = TfsSubmission::where('tenant_id', $tenant->id)->where('tfs_notice_id', $notice->id)->latest()->first();

        return view('tenant.tfs.notice', compact('tenant', 'notice', 'scan', 'submission'));
    }

    public function rescan(TfsScanner $scanner, string $slug, TfsNotice $notice)
    {
        $scanner->scan($notice, app('tenant'));

        return back()->with('success', 'Customers checked again.');
    }

    public function decide(Request $request, TfsScanner $scanner, string $slug, TfsNotice $notice)
    {
        $data = $request->validate([
            'key'      => 'required|string|size:40',
            'decision' => 'required|in:cleared,confirmed',
            'comment'  => 'required|string|max:1000',
        ]);
        $scan = $scanner->scanIfStale($notice, app('tenant'));
        $scanner->decide($scan, $data['key'], $data['decision'], $data['comment'], (string) auth()->user()->name);

        return back()->with('success', 'Decision recorded.');
    }

    /** The record of the customer check, in place of a screenshot of a manual search. */
    public function evidence(TfsScanner $scanner, ReportController $reports, string $slug, TfsNotice $notice)
    {
        $tenant = app('tenant');
        $scan   = $scanner->scanIfStale($notice, $tenant);
        $path   = $reports->htmlToPdfFile(view('tenant.tfs.evidence', compact('tenant', 'notice', 'scan'))->render());

        return response()->download($path, 'TFS-check-' . $tenant->slug . '-' . $notice->notice_date?->format('Y-m-d') . '.pdf')
            ->deleteFileAfterSend();
    }

    public function create()
    {
        $tenant = app('tenant');
        return view('tenant.tfs.create', compact('tenant'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'survey_url' => ['required', 'url', 'max:2000', 'starts_with:https://,http://'],
            'title'      => 'nullable|string|max:300',
            'notice_id'  => 'nullable|integer|exists:tfs_notices,id',
        ]);

        $tenant = app('tenant');
        $notice = !empty($data['notice_id']) ? TfsNotice::find($data['notice_id']) : null;
        $sub = TfsSubmission::create([
            'tenant_id'     => $tenant->id,
            'tfs_notice_id' => $notice?->id,
            'created_by' => auth()->id(),
            'title'      => trim($data['title'] ?? '') ?: ($notice ? mb_substr($notice->title, 0, 300) : 'TFS survey — ' . now()->format('d M Y')),
            'survey_url' => $data['survey_url'],
            'status'     => 'draft',
        ]);

        return redirect()->route('tenant.tfs.show', [$tenant->slug, $sub->id]);
    }

    public function show(string $slug, TfsSubmission $submission)
    {
        $tenant = app('tenant');
        abort_if($submission->tenant_id !== $tenant->id, 404);

        return view('tenant.tfs.show', compact('tenant', 'submission'));
    }

    public function upload(Request $request, string $slug, TfsSubmission $submission, string $type)
    {
        $tenant = app('tenant');
        abort_if($submission->tenant_id !== $tenant->id, 404);
        abort_unless(isset(self::EVIDENCE[$type]), 404);

        $request->validate(['file' => 'required|file|mimes:png,jpg,jpeg,pdf|max:8192']);

        $column = self::EVIDENCE[$type];
        $file   = $request->file('file');
        $name   = $submission->id . '-' . $type . '-' . now()->format('YmdHis') . '.' . $file->getClientOriginalExtension();
        $file->storeAs('tfs-evidence', $name, 'public');

        if ($submission->$column) {
            Storage::disk('public')->delete($submission->$column);
        }
        $submission->$column = 'tfs-evidence/' . $name;
        $submission->refreshStatus();

        return back()->with('success', 'Saved.');
    }

    public function file(string $slug, TfsSubmission $submission, string $type)
    {
        $tenant = app('tenant');
        abort_if($submission->tenant_id !== $tenant->id, 404);
        abort_unless(isset(self::EVIDENCE[$type]), 404);

        $rel = $submission->{self::EVIDENCE[$type]};
        abort_if(!$rel || !Storage::disk('public')->exists($rel), 404);

        return response()->file(Storage::disk('public')->path($rel));
    }

    /**
     * Opens the tenant's survey link in a headless browser (the Ministry site sits behind
     * a JS bot challenge and refuses framing, so it cannot be embedded) and returns the
     * question and the answers it offers. Reads only; nothing is answered.
     */
    public function load(string $slug, TfsSubmission $submission)
    {
        $tenant = app('tenant');
        abort_if($submission->tenant_id !== $tenant->id, 404);

        $r = $this->tfs->preview($this->surveyUrl($submission));

        return response()->json([
            'state'   => $r['state'] ?? 'unknown',
            'options' => array_values($r['options'] ?? []),
            'text'    => mb_substr(trim((string) ($r['text'] ?? '')), 0, 1500),
            'message' => $r['message'] ?? null,
        ]);
    }

    /**
     * Submits the answer the tenant chose and clicked Submit on. The script only selects
     * an option whose text matches exactly. Anything other than "no match" raises an
     * inquiry at the Ministry, so it needs an explicit extra confirmation.
     */
    public function answer(Request $request, string $slug, TfsSubmission $submission)
    {
        $tenant = app('tenant');
        abort_if($submission->tenant_id !== $tenant->id, 404);

        $data = $request->validate(['answer' => 'required|string|max:300', 'confirm_match' => 'nullable|boolean']);

        if (!TfsService::isSafeNoMatch($data['answer']) && empty($data['confirm_match'])) {
            return response()->json(['success' => false, 'message' => 'That answer reports a match and starts an inquiry at the Ministry. It needs explicit confirmation.'], 422);
        }
        if ($submission->survey_evidence_path) {
            return response()->json(['success' => false, 'message' => 'This survey already has a submission screenshot.'], 422);
        }

        if ($submission->tfs_notice_id && TfsService::isSafeNoMatch($data['answer'])) {
            $scan = $submission->scan();
            if ($scan && ($scan->pending() || $scan->result === 'confirmed')) {
                return response()->json(['success' => false, 'message' => 'The customer check shows a match to review or a confirmed match. Settle it on the notice page before answering "no match".'], 422);
            }
            if (!$submission->searchDone()) {
                return response()->json(['success' => false, 'message' => 'Your customers have not been fully checked. Upload a screenshot of your own search first.'], 422);
            }
        }

        $r = $this->tfs->submitTfsUrl($this->surveyUrl($submission), $data['answer']);

        if (!empty($r['success']) && !empty($r['snapshot_path'])) {
            $submission->survey_evidence_path = $r['snapshot_path'];
            $submission->selected_response    = TfsService::answerKey($data['answer']);
            $submission->refreshStatus();
        }

        return response()->json(['success' => (bool) ($r['success'] ?? false), 'message' => $r['message'] ?? null]);
    }

    private function surveyUrl(TfsSubmission $submission): string
    {
        $url = $submission->survey_url ?: ($submission->tfs_urls[0]['url'] ?? '');
        abort_unless($url, 404);
        return $url;
    }
}
