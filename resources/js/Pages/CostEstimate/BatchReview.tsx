import AppLayout from '@/Layouts/AppLayout';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ApprovalActionModal, { ApprovalAction } from '@/Components/ApprovalActionModal';
import PdfPopupModal from '@/Components/PdfPopupModal';

/**
 * Cost estimates sent for approval together (one approval_batch — a whole
 * job, or a whole RFQ). The approver reads them here and takes ONE decision
 * that covers all of them (BITAC, 2026-12-26).
 */

const fmt = (v: any) => Number(v ?? 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const qty = (v: any) => Number(v ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });

const STATUS: Record<string, { label: string; cls: string }> = {
    not_submitted:    { label: 'Not submitted',    cls: 'badge-slate' },
    pending_approval: { label: 'Awaiting approval', cls: 'badge-amber' },
    approved:         { label: 'Approved',          cls: 'badge-green' },
    rejected:         { label: 'Rejected',          cls: 'badge-red' },
    mixed:            { label: 'Mixed',             cls: 'badge-slate' },
};

const SECTIONS = [
    { key: 'material',  title: 'Material',       total: 'material_cost' },
    { key: 'machining', title: 'Machining',      total: 'machining_cost' },
    { key: 'surface',   title: 'Heat treatment', total: 'surface_cost' },
    { key: 'other',     title: 'Other parts',    total: 'other_cost' },
];

export default function BatchReview({ batch, estimates, decideOn }: any) {
    const [open, setOpen] = useState<Set<number>>(new Set());
    const [action, setAction] = useState<ApprovalAction | null>(null);
    const [pdf, setPdf] = useState<{ url: string | null; title: string }>({ url: null, title: '' });

    const toggle = (id: number) => setOpen(prev => {
        const next = new Set(prev);
        next.has(id) ? next.delete(id) : next.add(id);
        return next;
    });
    const allOpen = open.size === estimates.length;

    const heading = batch.kind === 'job' && batch.job_name
        ? batch.job_name
        : batch.rfq ? `RFQ #${batch.rfq.id}` : 'Cost estimates';
    const status = STATUS[batch.status] ?? STATUS.mixed;

    const confirm = (remarks: string, signature?: string | null, userSignatureId?: number | null) => {
        if (!action || !decideOn) return;
        const url = action === 'approve'
            ? `/cost-estimates/${decideOn}/approve`
            : action === 'reject'
            ? `/cost-estimates/${decideOn}/reject`
            : `/cost-estimates/${decideOn}/request-changes`;
        return new Promise<void>(resolve => {
            router.post(url, {
                remarks: remarks || null,
                signature: signature || null,
                user_signature_id: userSignatureId ?? null,
            }, { preserveScroll: true, onFinish: () => { setAction(null); resolve(); } });
        });
    };

    return (
        <AppLayout header="Cost estimates — review together">
            <div className="space-y-5 max-w-7xl animate-fade-in">

                {/* Header */}
                <div className="card p-6">
                    <div className="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2 mb-1.5">
                                <span className="text-[10px] uppercase tracking-[0.18em] text-surface-400 font-bold">
                                    Cost estimates sent together
                                </span>
                                <span className={`badge ${status.cls}`}>{status.label}</span>
                            </div>
                            <h1 className="text-2xl font-bold text-surface-900 tracking-tight">
                                {heading} <span className="text-surface-400 font-semibold">· {batch.count} estimate{batch.count === 1 ? '' : 's'}</span>
                            </h1>
                            <div className="mt-1 text-sm text-surface-600">
                                {batch.customer ?? '—'}
                                {batch.rfq?.customer_ref_no && <span className="text-surface-400"> · Ref. {batch.rfq.customer_ref_no}</span>}
                                {batch.prepared_by?.length > 0 && <span className="text-surface-400"> · Prepared by {batch.prepared_by.join(', ')}</span>}
                            </div>
                            {batch.rfq && (
                                <Link href={`/rfqs/${batch.rfq.id}`} className="inline-block mt-2 text-xs font-semibold text-brand-600 hover:underline">
                                    Open RFQ #{batch.rfq.id} →
                                </Link>
                            )}
                        </div>
                        <div className="lg:text-right">
                            <div className="text-[10px] uppercase tracking-wider text-surface-400 font-bold">Total of all estimates</div>
                            <div className="text-3xl font-bold font-mono text-surface-900 tabular-nums">৳ {fmt(batch.total)}</div>
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

                    {/* Estimates */}
                    <div className="lg:col-span-2 space-y-3">
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-bold text-surface-900">Estimates</h2>
                            <button type="button" className="text-xs font-semibold text-brand-600 hover:underline"
                                onClick={() => setOpen(allOpen ? new Set() : new Set(estimates.map((e: any) => e.id)))}>
                                {allOpen ? 'Collapse all' : 'Expand all'}
                            </button>
                        </div>

                        {estimates.map((e: any, i: number) => {
                            const isOpen = open.has(e.id);
                            const linesOf = (k: string) => (e.lines ?? []).filter((l: any) => l.section === k);
                            return (
                                <div key={e.id} className="card overflow-hidden">
                                    <button type="button" onClick={() => toggle(e.id)}
                                        className="w-full text-left px-5 py-4 flex items-start gap-4 hover:bg-surface-50/60 transition-colors">
                                        <span className="w-7 h-7 shrink-0 rounded-lg bg-surface-100 text-surface-600 text-xs font-bold flex items-center justify-center">{i + 1}</span>
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                <span className="font-mono text-sm font-bold text-brand-600">{e.estimate_no}</span>
                                                {e.part_no && <span className="text-xs text-surface-500">Part {e.part_no}{e.part_name ? ` — ${e.part_name}` : ''}</span>}
                                            </div>
                                            <div className="text-sm text-surface-800 mt-0.5 line-clamp-2">{e.job_description ?? e.job_name}</div>
                                            <div className="text-xs text-surface-400 mt-0.5">
                                                Qty {qty(e.job_quantity)} · Pricing {e.pricing_group}
                                                {e.created_by && <> · {e.created_by}</>}
                                            </div>
                                        </div>
                                        <div className="text-right shrink-0">
                                            <div className="font-mono font-bold text-surface-900 tabular-nums">৳ {fmt(e.grand_total)}</div>
                                            <i className={`fi ${isOpen ? 'fi-rr-angle-small-up' : 'fi-rr-angle-small-down'} text-surface-400 text-base leading-none`} />
                                        </div>
                                    </button>

                                    {isOpen && (
                                        <div className="border-t border-surface-100 px-5 py-4 space-y-4">
                                            {SECTIONS.filter(sec => linesOf(sec.key).length > 0).map(sec => (
                                                <div key={sec.key}>
                                                    <div className="flex items-center justify-between mb-1.5">
                                                        <span className="text-[11px] font-bold uppercase tracking-wider text-surface-500">{sec.title}</span>
                                                        <span className="font-mono text-sm font-semibold text-surface-800 tabular-nums">{fmt(e[sec.total])}</span>
                                                    </div>
                                                    <div className="overflow-x-auto">
                                                        <table className="w-full text-sm">
                                                            <tbody className="divide-y divide-surface-50">
                                                                {linesOf(sec.key).map((l: any) => (
                                                                    <tr key={l.id}>
                                                                        <td className="py-1.5 pr-3 text-surface-800">{l.description}</td>
                                                                        <td className="py-1.5 px-2 text-right font-mono text-surface-600 tabular-nums whitespace-nowrap">{qty(l.quantity)} {l.unit}</td>
                                                                        <td className="py-1.5 px-2 text-right font-mono text-surface-600 tabular-nums whitespace-nowrap">× {fmt(l.rate)}</td>
                                                                        <td className="py-1.5 pl-2 text-right font-mono font-semibold text-surface-900 tabular-nums whitespace-nowrap">{fmt(l.amount)}</td>
                                                                    </tr>
                                                                ))}
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            ))}

                                            <div className="rounded-lg bg-surface-50 border border-surface-100 px-4 py-3 text-sm space-y-1">
                                                <Row label="Net cost" value={e.net_cost} />
                                                <Row label={`Overhead (${qty(e.overhead_pct)}%)`} value={e.overhead_amount} />
                                                {Number(e.extra_cost) > 0 && <Row label="Extra" value={e.extra_cost} />}
                                                <Row label={`VAT (${qty(e.vat_pct)}%)${Number(e.tax_pct) ? ` + Tax (${qty(e.tax_pct)}%)` : ''}`} value={e.vat_amount} />
                                                <Row label={`Per unit${Number(e.times_multiplier) > 1 ? ` (× ${qty(e.times_multiplier)})` : ''}`} value={e.total} />
                                                <div className="flex items-center justify-between pt-1.5 mt-1.5 border-t border-surface-200">
                                                    <span className="font-semibold text-surface-900">Total for {qty(e.job_quantity)}</span>
                                                    <span className="font-mono font-bold text-surface-900 tabular-nums">৳ {fmt(e.grand_total)}</span>
                                                </div>
                                            </div>

                                            <div className="flex flex-wrap gap-2">
                                                <Link href={`/cost-estimates/${e.id}`} className="btn-outline btn-sm">
                                                    <i className="fi fi-rr-eye text-xs leading-none" /> Open estimate
                                                </Link>
                                                <button type="button" className="btn-ghost btn-sm"
                                                    onClick={() => setPdf({ url: `/cost-estimates/${e.id}/pdf?preview=base64`, title: `Cost Estimate ${e.estimate_no}` })}>
                                                    <i className="fi fi-rr-file-pdf text-xs leading-none" /> PDF
                                                </button>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    {/* Decision */}
                    <div className="card p-5 space-y-3 lg:sticky lg:top-20">
                        <h2 className="text-sm font-bold text-surface-900">Approval</h2>
                        <div className="space-y-2">
                            {batch.approvals.map((a: any) => (
                                <div key={a.id} className={`flex items-start justify-between gap-3 rounded-lg border px-3 py-2 ${
                                    a.status === 'approved' ? 'bg-emerald-50 border-emerald-100'
                                    : a.status === 'rejected' ? 'bg-red-50 border-red-100'
                                    : 'bg-amber-50 border-amber-100'}`}>
                                    <div className="min-w-0">
                                        <div className="text-[10px] uppercase tracking-wider text-surface-500 font-bold">{a.label}</div>
                                        <div className="text-sm font-semibold text-surface-900 truncate">{a.approver ?? '—'}</div>
                                        {a.remarks && <div className="text-xs text-surface-500 italic mt-0.5">"{a.remarks}"</div>}
                                    </div>
                                    <div className="text-right shrink-0">
                                        <div className={`text-xs font-semibold capitalize ${
                                            a.status === 'approved' ? 'text-emerald-700' : a.status === 'rejected' ? 'text-red-700' : 'text-amber-700'}`}>{a.status}</div>
                                        {a.acted_at && <div className="text-[10px] text-surface-400">{a.acted_at}</div>}
                                    </div>
                                </div>
                            ))}
                            {batch.approvals.length === 0 && <p className="text-sm text-surface-500">No approval chain on these estimates.</p>}
                        </div>

                        {decideOn ? (
                            <div className="pt-3 border-t border-surface-100 space-y-2">
                                <p className="text-xs text-surface-600 leading-relaxed">
                                    Your decision covers <span className="font-bold">all {batch.count} estimates</span> (৳ {fmt(batch.total)}).
                                </p>
                                <button type="button" onClick={() => setAction('approve')}
                                    className="w-full py-2.5 rounded-lg text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition-colors flex items-center justify-center gap-1.5">
                                    <i className="fi fi-rr-check text-xs leading-none" /> Approve all {batch.count}
                                </button>
                                <div className="grid grid-cols-2 gap-2">
                                    <button type="button" onClick={() => setAction('request_changes')}
                                        className="py-2 rounded-lg text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100 transition-colors">
                                        Request changes
                                    </button>
                                    <button type="button" onClick={() => setAction('reject')}
                                        className="py-2 rounded-lg text-xs font-bold text-red-600 bg-red-50 border border-red-200 hover:bg-red-100 transition-colors">
                                        Reject
                                    </button>
                                </div>
                            </div>
                        ) : batch.status === 'pending_approval' ? (
                            <p className="pt-3 border-t border-surface-100 text-xs text-surface-500">Not your turn to decide on these.</p>
                        ) : null}
                    </div>
                </div>
            </div>

            <ApprovalActionModal
                open={action !== null}
                action={action}
                entityType="cost_estimate"
                entityId={decideOn ?? 0}
                entityLabel={`${heading} · ${batch.count} estimates`}
                entityTitle={batch.customer ?? undefined}
                entityAmount={batch.total}
                onConfirm={confirm}
                onClose={() => setAction(null)}
            />

            <PdfPopupModal open={!!pdf.url} pdfUrl={pdf.url} title={pdf.title} onClose={() => setPdf({ url: null, title: '' })} />
        </AppLayout>
    );
}

function Row({ label, value }: { label: string; value: any }) {
    return (
        <div className="flex items-center justify-between">
            <span className="text-surface-600">{label}</span>
            <span className="font-mono text-surface-800 tabular-nums">{fmt(value)}</span>
        </div>
    );
}
