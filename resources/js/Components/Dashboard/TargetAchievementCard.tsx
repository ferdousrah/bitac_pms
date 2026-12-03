import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
    ComposedChart, Area, Bar, Line, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer, ReferenceLine,
} from 'recharts';

interface Month {
    month: string; label: string; target: number; achieved: number;
    cum_target: number; cum_achieved: number; current: boolean; future: boolean;
}
interface Centre { center_id: number; center: string; target: number; achieved: number; percent: number; work_orders: number }
export interface TargetData {
    year: string; target: number; achieved: number; percent: number | null;
    work_orders: number; expected_by_now: number; months: Month[]; centres: Centre[];
    report_url?: string | null;
}

const tk = (n: number) => `৳${Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;
/** Axis labels: crore / lakh, the way BITAC reads money. */
const short = (n: number) =>
    n >= 1e7 ? `${+(n / 1e7).toFixed(2)} Cr`
    : n >= 1e5 ? `${+(n / 1e5).toFixed(1)} L`
    : n >= 1e3 ? `${+(n / 1e3).toFixed(0)}K`
    : `${n}`;

/**
 * A brand shade as an rgb() string. Read from the CSS variable at render, not
 * written as var() — an SVG fill attribute cannot be relied on to resolve one,
 * and reading it keeps the chart on whatever colour Admin → Branding set.
 */
function brand(shade: number, fallback: string) {
    if (typeof window === 'undefined') return fallback;
    const v = getComputedStyle(document.documentElement).getPropertyValue(`--brand-${shade}`).trim();
    return v ? `rgb(${v.split(/\s+/).join(',')})` : fallback;
}

export default function TargetAchievementCard({ t }: { t: TargetData }) {
    const colors = useMemo(() => ({ achieved: brand(500, '#763abb'), target: brand(300, '#bfa3df') }), []);
    const hasTarget = t.target > 0;
    const pct = t.percent ?? 0;
    const remaining = Math.max(0, t.target - t.achieved);
    const gap = t.achieved - t.expected_by_now;              // + ahead, − behind
    const nowMonth = t.months.find(m => m.current)?.label ?? t.months.filter(m => !m.future).at(-1)?.label;

    // Running totals: the target climbs evenly to the year's figure; what was
    // achieved stops at this month (null after it, so the line ends there).
    const series = useMemo(() => t.months.map(m => ({
        ...m,
        plan: m.cum_target,
        actual: m.future ? null : m.cum_achieved,
        // Achieved-only view: the month's own orders, nothing for months to come.
        monthly: m.future ? null : m.achieved,
    })), [t.months]);
    const lastIdx = series.reduce((k, m, i) => (m.actual != null ? i : k), -1);

    // Against a large target a small achievement lies flat on the axis; the
    // second view puts the achievement on its own scale.
    const [view, setView] = useState<'target' | 'achieved'>('target');
    const showTarget = hasTarget && view === 'target';

    // The running total named at its last point, so it reads even when flat.
    const endLabel = ({ x, y, index }: any) => {
        if (index !== lastIdx || x == null || y == null) return null;
        const text = `${tk(t.achieved)}${hasTarget ? ` · ${pct}%` : ''}`;
        const w = text.length * 6.4 + 16;
        const left = x - w / 2;
        return (
            <g>
                <rect x={left} y={y - 30} width={w} height={20} rx={10} fill={colors.achieved} />
                <text x={left + w / 2} y={y - 16} textAnchor="middle" fontSize="11" fontWeight={700} fill="#fff">{text}</text>
            </g>
        );
    };

    // The ring: one circle for the year, the arc for what has been received.
    const R = 54, C = 2 * Math.PI * R;
    const arc = Math.min(100, pct) / 100 * C;

    return (
        <div className="card animate-fade-in">
            <div className="card-header flex items-center justify-between gap-3 flex-wrap">
                <div>
                    <h3 className="text-sm font-bold text-surface-800">Target vs Achievement — FY {t.year}</h3>
                    <p className="text-xs text-surface-400 mt-0.5">Work orders received, valued at the quotation they were issued against — the same figures as IED Reports</p>
                </div>
                {t.report_url && (
                    <Link href={`${t.report_url}&year=${t.year}`} className="text-xs font-semibold text-brand-600 hover:text-brand-800">Full report →</Link>
                )}
            </div>

            <div className="card-body grid grid-cols-1 lg:grid-cols-12 gap-6">
                {/* Figures */}
                <div className="lg:col-span-4 flex flex-col gap-5">
                    <div className="flex items-center gap-5">
                        <div className="relative w-36 h-36 shrink-0">
                            <svg viewBox="0 0 132 132" className="w-full h-full -rotate-90">
                                <circle cx="66" cy="66" r={R} fill="none" stroke="currentColor" strokeWidth="12" className="text-surface-100" />
                                <circle cx="66" cy="66" r={R} fill="none" stroke={colors.achieved} strokeWidth="12" strokeLinecap="round"
                                    strokeDasharray={`${arc} ${C}`} style={{ transition: 'stroke-dasharray 1s ease-out' }} />
                            </svg>
                            <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span className="text-2xl font-bold tabular-nums text-surface-900">{hasTarget ? `${pct}%` : '—'}</span>
                                <span className="text-[10px] font-semibold uppercase tracking-wider text-surface-400">{hasTarget ? 'of target' : 'no target'}</span>
                            </div>
                        </div>
                        <div className="min-w-0 space-y-1">
                            <div className="text-[10px] font-bold uppercase tracking-wider text-surface-500">Achieved</div>
                            <div className="text-2xl font-bold tabular-nums text-brand-700">{tk(t.achieved)}</div>
                            <div className="text-xs text-surface-500">{t.work_orders} work order{t.work_orders === 1 ? '' : 's'} this year</div>
                        </div>
                    </div>

                    {hasTarget ? (
                        <div className="grid grid-cols-2 gap-3">
                            <Fig label="Target" value={tk(t.target)} />
                            <Fig label="Remaining" value={tk(remaining)} />
                            <Fig label={`Expected by end of ${nowMonth ?? 'this month'}`} value={tk(t.expected_by_now)}
                                sub="the target spread evenly over the year" />
                            <Fig label={gap >= 0 ? 'Ahead of plan' : 'Behind plan'} value={tk(Math.abs(gap))}
                                tone={gap >= 0 ? 'text-emerald-600' : 'text-rose-600'} />
                        </div>
                    ) : (
                        <div className="rounded-xl border border-dashed border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                            No target set for FY {t.year}. IED sets it at <b>IED → Reports → Target vs Achievement</b>.
                        </div>
                    )}
                </div>

                {/* Month by month */}
                <div className="lg:col-span-8 min-w-0">
                    <div className="flex items-center justify-between gap-3 mb-2">
                        <div className="text-xs font-semibold text-surface-600">
                            {showTarget ? 'Running total against the target' : 'Orders received — each month and to date'}
                        </div>
                        {hasTarget && (
                            <div className="inline-flex rounded-lg bg-surface-100 p-0.5 text-[11px] font-semibold">
                                {([['target', 'Against target'], ['achieved', 'Achieved only']] as const).map(([k, l]) => (
                                    <button key={k} type="button" onClick={() => setView(k)}
                                        className={`px-2.5 py-1 rounded-md transition ${view === k ? 'bg-white text-brand-700 shadow-sm' : 'text-surface-500 hover:text-surface-700'}`}>
                                        {l}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>
                    <div className="h-64">
                        <ResponsiveContainer width="100%" height="100%">
                            <ComposedChart data={series} margin={{ top: 34, right: 24, left: 0, bottom: 0 }}>
                                <defs>
                                    <linearGradient id="taAchieved" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stopColor={colors.achieved} stopOpacity={0.35} />
                                        <stop offset="100%" stopColor={colors.achieved} stopOpacity={0.02} />
                                    </linearGradient>
                                </defs>
                                <CartesianGrid strokeDasharray="3 3" stroke="#eef0f4" vertical={false} />
                                <XAxis dataKey="label" tickLine={false} axisLine={false}
                                    tick={({ x, y, payload, index }: any) => (
                                        <text x={x} y={y + 12} textAnchor="middle" fontSize="11"
                                            fontWeight={t.months[index]?.current ? 700 : 400}
                                            fill={t.months[index]?.current ? colors.achieved : '#94a3b8'}>{payload.value}</text>
                                    )} />
                                <YAxis tickFormatter={short} tickLine={false} axisLine={false} width={52} tick={{ fontSize: 11, fill: '#94a3b8' }} />
                                <Tooltip
                                    formatter={(v: any, name: any) => [v == null ? '—' : tk(Number(v)), name]}
                                    labelFormatter={(_l: any, p: any) => p?.[0]?.payload?.month ?? _l}
                                    contentStyle={{ borderRadius: 12, border: '1px solid #e2e8f0', fontSize: 12 }} />
                                <Legend iconType="plainline" iconSize={14} wrapperStyle={{ fontSize: 12 }} />
                                {nowMonth && <ReferenceLine x={nowMonth} stroke="#cbd5e1" strokeDasharray="2 4" />}
                                {!showTarget && (
                                    <Bar dataKey="monthly" name="Received in the month" fill={colors.target} radius={[4, 4, 0, 0]} barSize={18}
                                        isAnimationActive animationDuration={800} />
                                )}
                                {showTarget && (
                                    <Line type="monotone" dataKey="plan" name="Target (to date)" stroke={colors.target}
                                        strokeWidth={2.5} strokeDasharray="6 5" dot={false} activeDot={{ r: 4 }}
                                        isAnimationActive animationDuration={900} />
                                )}
                                <Area type="monotone" dataKey="actual" name="Achieved (to date)" stroke={colors.achieved}
                                    strokeWidth={3} fill="url(#taAchieved)" connectNulls={false}
                                    dot={{ r: 3, fill: colors.achieved, strokeWidth: 0 }} activeDot={{ r: 5 }}
                                    label={endLabel} isAnimationActive animationDuration={1100} />
                            </ComposedChart>
                        </ResponsiveContainer>
                    </div>
                </div>

                {/* Every centre, when the viewer sees more than one */}
                {t.centres.length > 1 && (
                    <div className="lg:col-span-12 border-t border-surface-100 pt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        {t.centres.map(c => (
                            <div key={c.center_id} className="rounded-xl border border-surface-200 px-4 py-3">
                                <div className="flex items-baseline justify-between gap-2">
                                    <span className="text-sm font-semibold text-surface-800 truncate">{c.center}</span>
                                    <span className="text-sm font-bold tabular-nums text-surface-900">{c.target > 0 ? `${c.percent}%` : '—'}</span>
                                </div>
                                <div className="mt-2 h-1.5 rounded-full bg-surface-100 overflow-hidden">
                                    <div className="h-full rounded-full bg-brand-500" style={{ width: `${Math.min(100, c.percent)}%` }} />
                                </div>
                                <div className="mt-1.5 text-xs text-surface-500 tabular-nums">
                                    {tk(c.achieved)}{c.target > 0 ? ` of ${tk(c.target)}` : ' · no target set'}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}

function Fig({ label, value, sub, tone = 'text-surface-900' }: { label: string; value: string; sub?: string; tone?: string }) {
    return (
        <div className="rounded-xl border border-surface-200 px-3.5 py-3">
            <div className="text-[10px] font-bold uppercase tracking-wider text-surface-500">{label}</div>
            <div className={`text-base font-bold tabular-nums mt-1 ${tone}`}>{value}</div>
            {sub && <div className="text-[10px] text-surface-400 mt-0.5">{sub}</div>}
        </div>
    );
}
