<?php

namespace App\Http\Controllers\Ied;

use App\Http\Controllers\Controller;
use App\Models\WorkOrder;
use App\Services\CustomerNotifyService;
use App\Services\NotifyService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * IED's Work Order acceptance inbox.
 *
 * Every Work Order (customer-issued or staff-converted) lands here first as
 * `ied_pending`. IED reviews the PO/authorisation file + delivery date, then
 * either accepts and forwards to PCD or rejects. Acceptance flips the WO to
 * `pcd_pending` and stamps `pcd_handoff_at/by`.
 */
class IedWorkOrderInboxController extends Controller
{
    public function index(Request $request)
    {
        $query = WorkOrder::with(['customer', 'rfq', 'quotation', 'createdBy'])
            ->where('status', 'ied_pending')
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('wo_number', 'like', "%{$search}%")
                  ->orWhere('job_number', 'like', "%{$search}%")
                  ->orWhere('customer_po_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $workOrders = $query->paginate(15)->withQueryString()
            ->through(fn ($wo) => [
                'id'              => $wo->id,
                'wo_number'       => $wo->wo_number,
                'job_number'      => $wo->job_number,
                'customer_name'   => $wo->customer?->name ?? '—',
                'rfq_id'          => $wo->rfq_id,
                'quotation_id'    => $wo->quotation_id,
                'customer_po_no'  => $wo->customer_po_no,
                'quantity'        => (float) $wo->quantity,
                'priority'        => $wo->priority,
                'due_date'        => $wo->due_date?->format('d M Y'),
                'notes'           => $wo->notes,
                'created_by'      => $wo->createdBy?->name,
                'source'          => $wo->createdBy ? 'staff' : 'customer_portal',
                'created_at'      => $wo->created_at->format('d M Y, H:i'),
            ]);

        return Inertia::render('Ied/WorkOrders/Index', [
            'workOrders' => $workOrders,
            'filters'    => ['search' => $request->input('search', '')],
        ]);
    }

    public function show(WorkOrder $workOrder)
    {
        // The inbox only handles WOs still awaiting IED acceptance. Anything
        // already accepted/rejected (stale tab, bookmarked URL, browser back)
        // is bounced back to the list instead of rendering an actionable page.
        if ($workOrder->status !== 'ied_pending') {
            return redirect()
                ->route('ied.work-orders.index')
                ->with('error', "WO {$workOrder->wo_number} has already been processed — it is now \"{$workOrder->status_label}\".");
        }

        $workOrder->load([
            'customer', 'rfq.items.product', 'quotation', 'createdBy',
            'items.product', 'files',
        ]);

        return Inertia::render('Ied/WorkOrders/Show', [
            'workOrder' => [
                'id'             => $workOrder->id,
                'wo_number'      => $workOrder->wo_number,
                'job_number'     => $workOrder->job_number,
                'status'         => $workOrder->status,
                'priority'       => $workOrder->priority,
                'quantity'       => (float) $workOrder->quantity,
                'due_date'       => $workOrder->due_date?->format('Y-m-d'),
                'due_date_label' => $workOrder->due_date?->format('d M Y'),
                'notes'          => $workOrder->notes,
                'customer_po_no' => $workOrder->customer_po_no,
                'created_at'     => $workOrder->created_at->format('d M Y, H:i'),
                'source'         => $workOrder->createdBy ? 'staff' : 'customer_portal',
                'customer'       => $workOrder->customer ? [
                    'id'   => $workOrder->customer->id,
                    'name' => $workOrder->customer->name,
                    'email'=> $workOrder->customer->email,
                ] : null,
                'rfq_id'         => $workOrder->rfq_id,
                'quotation_id'   => $workOrder->quotation_id,
                'created_by'     => $workOrder->createdBy?->name,
                // The acceptance chain, and whether it is this viewer's turn.
                'approvals'      => $workOrder->approvals()->with('approver:id,name')->get()
                    ->map(fn ($a) => [
                        'level'    => $a->level,
                        'label'    => $a->label,
                        'approver' => $a->approver?->name,
                        'status'   => $a->status,
                        'remarks'  => $a->remarks,
                        'acted_at' => $a->acted_at?->format('d M Y, H:i'),
                        'is_you'   => (int) $a->approver_id === (int) auth()->id(),
                    ])->values(),
                'my_turn'        => app(\App\Services\WorkOrderApprovalService::class)
                    ->blockerFor($workOrder, (int) auth()->id()) === null,
                'chain_blocker'  => app(\App\Services\WorkOrderApprovalService::class)
                    ->blockerFor($workOrder, (int) auth()->id()),
                'items'          => $workOrder->items->map(fn ($i) => [
                    'id'          => $i->id,
                    'job_number'  => $i->job_number,
                    'description' => $i->description,
                    'product'     => $i->product?->name,
                    'quantity'    => (float) $i->quantity,
                    'unit'        => $i->unit,
                    'notes'       => $i->notes,
                ])->values(),
                'files'          => $workOrder->files->map(fn ($f) => [
                    'id'            => $f->id,
                    'kind'          => $f->kind,
                    // Preferred display name — falls back to the original
                    // file name for legacy rows that pre-date the title col.
                    'title'         => $f->title ?: ($f->kind === 'customer_po' ? 'Customer Work Order' : $f->original_name),
                    'original_name' => $f->original_name,
                    // Streamed via controller so the PDF popup's base64 mode
                    // bypasses IDM/FDM intercept.
                    'url'           => $f->stored_path ? route('ied.work-orders.files.show', $f) : null,
                    'mime_type'     => $f->mime_type,
                ])->values(),
            ],
        ]);
    }

    /**
     * IED accepts the WO and hands it off to PCD. Status flips to
     * `pcd_pending`, handoff timestamps are stamped, PCD is notified, and
     * the customer gets a "your order has been accepted" alert.
     */
    public function accept(Request $request, WorkOrder $workOrder)
    {
        // Double submit (stale tab / back button / double click) lands here with
        // the WO already forwarded — flash a message instead of a 422 error page.
        if ($workOrder->status !== 'ied_pending') {
            return redirect()
                ->route('ied.work-orders.index')
                ->with('error', "WO {$workOrder->wo_number} was already processed — it is now \"{$workOrder->status_label}\". No changes were made.");
        }

        $validated = $request->validate([
            'note'             => 'nullable|string|max:1000',
            'item_notes'       => 'nullable|array',
            'item_notes.*'     => 'nullable|string|max:1000',
            // The approver signs their step, same as a quotation approval.
            'signature'         => 'nullable|string',
            'user_signature_id' => 'nullable|integer|exists:user_signatures,id',
        ]);

        $note = trim((string) ($validated['note'] ?? ''));

        // ── Approval chain ────────────────────────────────────────────────
        // Accepting used to be guarded by `permission:view rfqs` alone, with no
        // check on who issued the WO. With a chain configured, this is one
        // approver's step; the handoff to PCD only runs once every level has
        // signed. With no chain, the old behaviour stands.
        $chain = app(\App\Services\WorkOrderApprovalService::class);
        if ($msg = $chain->blockerFor($workOrder, (int) auth()->id())) {
            return redirect()->route('ied.work-orders.index')->with('error', $msg);
        }

        if ($step = $workOrder->pendingApproval()) {
            $step->update([
                'status'         => 'approved',
                'remarks'        => $note !== '' ? $note : null,
                'signature_path' => \App\Support\SignatureResolver::resolve(
                    $request->integer('user_signature_id') ?: null,
                    $request->input('signature'),
                    'signatures/work-orders',
                ),
                'acted_at'       => now(),
            ]);

            // Not the last word — hold the WO in the inbox for the next level.
            if (! $workOrder->fresh()->isFullyApproved()) {
                $next = $workOrder->fresh()->pendingApproval();

                // The next level was not told when the WO was issued (only the
                // first is) — this is when it reaches them.
                if ($next) {
                    NotifyService::send([$next->approver_id], 'work_order_pending_ied_review',
                        'Work Order — your acceptance needed',
                        "WO {$workOrder->wo_number} was approved by " . auth()->user()->name . " and now needs your acceptance.",
                        "/ied/work-orders/{$workOrder->id}", 'fi-rr-paper-plane', 'brand');
                }

                return redirect()->route('ied.work-orders.index')->with('success',
                    "WO {$workOrder->wo_number} approved at your level. Now waiting on "
                    . ($next?->approver?->name ?? 'the next approver') . '.');
            }
        }

        // Append the overall handoff note to the WO's notes (tagged so PCD can
        // spot it at a glance) — preserves any customer-supplied notes already
        // there.
        $updatedNotes = $workOrder->notes;
        if ($note !== '') {
            $stamp = '[IED → PCD · ' . (auth()->user()?->name ?? 'IED') . ', ' . now()->format('d M Y') . '] ' . $note;
            $updatedNotes = trim(($updatedNotes ? $updatedNotes . "\n\n" : '') . $stamp);
        }

        // Persist per-item IED notes on the work_order_items rows.
        $itemNotes = $validated['item_notes'] ?? [];
        $itemNoteCount = 0;
        foreach ($itemNotes as $itemId => $itemNote) {
            $itemNote = trim((string) $itemNote);
            if ($itemNote === '') continue;
            $workOrder->items()->where('id', (int) $itemId)->update(['ied_note' => $itemNote]);
            $itemNoteCount++;
        }

        // Job numbers are set by PCD manually once the WO lands in their
        // inbox — don't allocate them on this side.
        // ⚠️ Goes to **`pcd_review`**, not straight to the planning desk. The
        // নির্বাহী প্রকৌশলী reads it first and forwards it on (BITAC,
        // 2026-09-30). `pcd_handoff_at/by` still records THIS act — when it
        // reached PCD at all; the boss's forward has its own stamp.
        $workOrder->update([
            'status'         => 'pcd_review',
            'pcd_handoff_at' => now(),
            'pcd_handoff_by' => auth()->id(),
            'notes'          => $updatedNotes,
        ]);

        // Notify PCD officers — include the IED note in the message body
        // so the most actionable context is on the notification itself.
        $pcdMessage = "WO {$workOrder->wo_number} ({$workOrder->customer?->name}) has been accepted by IED and is awaiting PCD review.";
        if ($note !== '') {
            $pcdMessage .= "\n\nNote from IED: {$note}";
        }
        if ($itemNoteCount > 0) {
            $pcdMessage .= "\n\n(+{$itemNoteCount} per-item note" . ($itemNoteCount === 1 ? '' : 's') . " attached.)";
        }
        // The boss is notified, not the planning desk — nothing is plannable
        // until the work order has been through review.
        NotifyService::toPermission(
            'review pcd-inbox',
            'work_order_forwarded_to_pcd',
            'New Work Order — PCD review required',
            $pcdMessage,
            "/pcd/inbox/{$workOrder->id}",
            'fi-rr-tools',
            'brand',
            centerId: $workOrder->center_id,
        );

        // Notify the customer — their work order is now in production planning.
        $workOrder->loadMissing('customer');
        if ($workOrder->customer) {
            try {
                CustomerNotifyService::send(
                    $workOrder->customer,
                    'work_order_accepted',
                    'Your Work Order has been accepted',
                    "WO {$workOrder->wo_number} has been reviewed by BITAC's IED team and forwarded to production. We'll keep you updated as the job progresses.",
                    "/customer/rfqs/{$workOrder->rfq_id}",
                    'fi-rr-check-circle',
                    'emerald',
                    $workOrder,
                );
            } catch (\Throwable $e) {
                \Log::warning('Customer notify (work_order_accepted) failed: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('ied.work-orders.index')
            ->with('success', "WO {$workOrder->wo_number} forwarded to PCD. The customer has been notified.");
    }

    /**
     * Streams a work-order file through the controller (not the raw
     * /storage/... URL) so the PdfPopupModal's base64 mode works and
     * IDM/FDM extensions don't intercept the response.
     *
     *   ?preview=base64 → JSON { data, filename, mime }
     *   ?preview=1      → inline binary
     *   (none)          → force download
     */
    public function file(Request $request, \App\Models\WorkOrderFile $file)
    {
        $workOrder = $file->workOrder;
        abort_unless($workOrder, 404);

        abort_unless(\Storage::disk('public')->exists($file->stored_path), 404, 'File missing on disk.');

        $bytes = \Storage::disk('public')->get($file->stored_path);
        $ext   = strtolower(pathinfo($file->original_name ?? '', PATHINFO_EXTENSION));
        $title = $file->title ?: ($file->original_name ?: 'document');
        $safe  = preg_replace('/[^A-Za-z0-9 _\-]/', '_', pathinfo($title, PATHINFO_FILENAME));
        $filename = $safe . ($ext ? ".{$ext}" : '');

        $mime = $file->mime_type ?: match ($ext) {
            'pdf'         => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'doc'         => 'application/msword',
            'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default       => 'application/octet-stream',
        };

        if ($request->query('preview') === 'base64') {
            return response()->json([
                'filename' => $filename,
                'data'     => base64_encode($bytes),
                'mime'     => $mime,
            ]);
        }

        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';
        return response($bytes, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'Content-Length'      => strlen($bytes),
        ]);
    }

    /**
     * IED rejects the work order. Status flips to `cancelled` — the source
     * quotation is reopened so the customer can be re-engaged if needed.
     */
    public function reject(Request $request, WorkOrder $workOrder)
    {
        if ($workOrder->status !== 'ied_pending') {
            return redirect()
                ->route('ied.work-orders.index')
                ->with('error', "WO {$workOrder->wo_number} was already processed — it is now \"{$workOrder->status_label}\". No changes were made.");
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        // Only the approver whose turn it is may reject, when a chain exists.
        $chain = app(\App\Services\WorkOrderApprovalService::class);
        if ($msg = $chain->blockerFor($workOrder, (int) auth()->id())) {
            return redirect()->route('ied.work-orders.index')->with('error', $msg);
        }

        // Stamp the rejection on their step and drop the levels below it —
        // they no longer apply. Resubmitting is a fresh decision.
        if ($step = $workOrder->pendingApproval()) {
            $step->update([
                'status'   => 'rejected',
                'remarks'  => $validated['reason'],
                'acted_at' => now(),
            ]);
            $workOrder->approvals()->where('status', 'pending')->delete();
        }

        $workOrder->update([
            'status' => 'cancelled',
            'notes'  => trim(($workOrder->notes ? $workOrder->notes . "\n\n" : '') . "[IED Rejected] " . $validated['reason']),
        ]);

        // Reopen the source quotation so a fresh WO can be issued later.
        if ($workOrder->quotation) {
            $workOrder->quotation->update(['status' => 'sent_to_customer']);
        }

        // Notify the customer
        $workOrder->loadMissing('customer');
        if ($workOrder->customer) {
            try {
                CustomerNotifyService::send(
                    $workOrder->customer,
                    'work_order_rejected',
                    'Work Order needs your attention',
                    "WO {$workOrder->wo_number} could not be accepted: {$validated['reason']}. Please contact BITAC IED to resolve.",
                    "/customer/rfqs/{$workOrder->rfq_id}",
                    'fi-rr-triangle-warning',
                    'rose',
                    $workOrder,
                );
            } catch (\Throwable $e) {
                \Log::warning('Customer notify (work_order_rejected) failed: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('ied.work-orders.index')
            ->with('success', "WO {$workOrder->wo_number} rejected. The customer has been notified.");
    }
}
