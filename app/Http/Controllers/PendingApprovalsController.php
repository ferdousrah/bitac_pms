<?php

namespace App\Http\Controllers;

use App\Models\CostEstimateApproval;
use App\Models\QuotationApproval;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PendingApprovalsController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();
        $tab    = $request->input('tab', 'pending');
        $type   = $request->input('type', 'all'); // all, quotation, estimate
        $search = $request->input('search', '');

        // ── Quotation Approvals ──
        $qQuery = QuotationApproval::with(['quotation.customer', 'quotation.rfq.items.product', 'quotation.createdBy'])
            ->where('approver_id', $userId);
        if ($tab !== 'all') $qQuery->where('status', $tab);
        // ⚠️ A chain is decided in order — a later level does not see the
        // document until every level before it has approved.
        if ($tab === 'pending') $qQuery->onTurn();
        if ($search) {
            $qQuery->whereHas('quotation', fn($q) => $q->where('id', 'like', "%{$search}%")
                ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$search}%")));
        }

        $quotationApprovals = ($type === 'estimate') ? collect() : $qQuery->latest()->get()->map(function ($a) {
            $q = $a->quotation;
            return [
                'id'          => $a->id,
                'type'        => 'quotation',
                'level'       => $a->level,
                'label'       => "Level {$a->level}",
                'status'      => $a->status,
                'remarks'     => $a->remarks,
                'acted_at'    => $a->approved_at?->format('d M Y H:i'),
                'ref_id'      => $q?->id,
                'ref_label'   => "Quotation Q-{$q?->id}",
                'ref_url'     => "/quotations/{$q?->id}",
                'customer'    => $q?->customer?->name ?? '—',
                'description' => $q?->rfq?->items->first()?->job_description ?? $q?->rfq?->items->first()?->product?->name ?? '—',
                'amount'      => $q?->total_amount,
                'created_by'  => $q?->createdBy?->name ?? '—',
                'created_at'  => $q?->created_at?->format('d M Y'),
            ];
        });

        // ── Cost Estimate Approvals ──
        $ceQuery = CostEstimateApproval::with(['costEstimate.customer', 'costEstimate.createdBy', 'costEstimate.rfqItem'])
            ->where('approver_id', $userId);
        if ($tab !== 'all') $ceQuery->where('status', $tab);
        if ($tab === 'pending') $ceQuery->onTurn();
        if ($search) {
            $ceQuery->whereHas('costEstimate', fn($q) => $q->where('estimate_no', 'like', "%{$search}%")
                ->orWhere('job_name', 'like', "%{$search}%")
                ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$search}%")));
        }

        // ⚠️ Estimates sent together (one approval_batch — a whole job, or a
        // whole RFQ) are ONE row: one decision covers all of them, so listing
        // each would ask the approver the same question N times.
        $estimateApprovals = ($type === 'quotation') ? collect() : $ceQuery->latest()->get()
            ->groupBy(fn ($a) => $a->costEstimate?->approval_batch ?: "approval-{$a->id}")
            ->map(function ($group) {
                $a = $group->first();
                $e = $a->costEstimate;
                $row = [
                    'id'          => $a->id,
                    'type'        => 'estimate',
                    'level'       => $a->level,
                    'label'       => $a->label,
                    'status'      => $a->status,
                    'remarks'     => $a->remarks,
                    'acted_at'    => $a->acted_at?->format('d M Y H:i'),
                    'ref_id'      => $e?->id,
                    'ref_label'   => "Estimate {$e?->estimate_no}",
                    'ref_url'     => "/cost-estimates/{$e?->id}",
                    'customer'    => $e?->customer?->name ?? $e?->company_name ?? '—',
                    'description' => $e?->job_name ?? '—',
                    'amount'      => $e?->grand_total,
                    'created_by'  => $e?->createdBy?->name ?? '—',
                    'created_at'  => $e?->created_at?->format('d M Y'),
                    'batch_count' => 1,
                ];
                // The whole batch, not just the rows the search matched.
                $estimates = $e?->approval_batch
                    ? \App\Models\CostEstimate::where('approval_batch', $e->approval_batch)->with('createdBy', 'rfqItem')->get()
                    : collect();
                if ($estimates->count() > 1) {
                    $jobs = $estimates->pluck('rfq_item_id')->filter()->unique();
                    $row['batch_count'] = $estimates->count();
                    $row['ref_label']   = ($e?->rfq_id ? "RFQ #{$e->rfq_id}" : 'Estimates') . " · {$estimates->count()} estimates";
                    $row['ref_url']     = "/cost-estimates/batch/{$e->approval_batch}";
                    $row['description'] = $jobs->count() === 1
                        ? ($e?->rfqItem?->job_description ?? $e?->job_name ?? '—')
                        : $estimates->pluck('estimate_no')->implode(', ');
                    $row['amount']      = round((float) $estimates->sum('grand_total'), 2);
                    $row['created_by']  = $estimates->map(fn ($x) => $x->createdBy?->name)->filter()->unique()->implode(', ') ?: '—';
                }
                return $row;
            })->values();

        // Merge + paginate manually
        $all = $quotationApprovals->concat($estimateApprovals)->sortByDesc('created_at')->values();
        $page = (int) $request->input('page', 1);
        $perPage = 15;
        $paged = $all->slice(($page - 1) * $perPage, $perPage)->values();

        // Counts
        $counts = [
            'pending'  => QuotationApproval::where('approver_id', $userId)->where('status', 'pending')->onTurn()->count()
                        + self::estimateDecisions(CostEstimateApproval::where('approver_id', $userId)->where('status', 'pending')->onTurn()),
            'approved' => QuotationApproval::where('approver_id', $userId)->where('status', 'approved')->count()
                        + self::estimateDecisions(CostEstimateApproval::where('approver_id', $userId)->where('status', 'approved')),
            'rejected' => QuotationApproval::where('approver_id', $userId)->where('status', 'rejected')->count()
                        + self::estimateDecisions(CostEstimateApproval::where('approver_id', $userId)->where('status', 'rejected')),
        ];

        return Inertia::render('Approvals/Index', [
            'approvals' => [
                'data'      => $paged,
                'total'     => $all->count(),
                'from'      => $all->count() > 0 ? ($page - 1) * $perPage + 1 : 0,
                'to'        => min($page * $perPage, $all->count()),
                'last_page' => (int) ceil($all->count() / $perPage),
            ],
            'counts'  => $counts,
            'filters' => [
                'tab'    => $tab,
                'type'   => $type,
                'search' => $search,
            ],
        ]);
    }

    /**
     * How many DECISIONS a set of estimate approval rows is — estimates sent
     * together (one approval_batch) count once. Works on Eloquent and on
     * DB::table() builders over cost_estimate_approvals (the dashboard).
     */
    public static function estimateDecisions($query): int
    {
        $ids = (clone $query)->pluck('cost_estimate_approvals.cost_estimate_id')->unique();
        if ($ids->isEmpty()) return 0;

        // Raw table: no CenterScope may hide an estimate the row points at.
        return (int) \Illuminate\Support\Facades\DB::table('cost_estimates')->whereIn('id', $ids)
            ->selectRaw("COUNT(DISTINCT COALESCE(approval_batch, CONCAT('e', id))) as n")
            ->value('n');
    }

    // ── Actions ──
    // ⚠️ These used to write the approval row themselves — with no turn order,
    // no signature, no notice to the next level and no revision history. They
    // now hand the decision to the document's own approve / reject, so a
    // decision taken from this list is the same act as one taken on the page.

    public function approve(Request $request, QuotationApproval $approval)
    {
        return app(QuotationController::class)->approve($request, $approval->quotation);
    }

    public function reject(Request $request, QuotationApproval $approval)
    {
        return app(QuotationController::class)->reject($request, $approval->quotation);
    }

    public function approveEstimate(Request $request, CostEstimateApproval $approval)
    {
        return app(CostEstimateController::class)->approveEstimate($request, $approval->costEstimate);
    }

    public function rejectEstimate(Request $request, CostEstimateApproval $approval)
    {
        return app(CostEstimateController::class)->rejectEstimate($request, $approval->costEstimate);
    }
}
