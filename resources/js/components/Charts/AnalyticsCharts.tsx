import {
    Bar,
    CartesianGrid,
    Cell,
    ComposedChart,
    Line,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import type { Locale, MonthlyPoint, OrderStatus, StatusBreakdownItem } from '../../types';
import { t } from '../../lib/i18n';
import { formatBam } from '../../lib/format';

const STATUS_COLORS: Record<OrderStatus, string> = {
    new: '#264766',
    confirmed: '#4B3970',
    in_progress: '#8A5A08',
    shipped: '#B4532A',
    completed: '#2F6B4F',
    cancelled: '#A83232',
};

interface ChartTooltipEntry {
    name?: string;
    value?: number | string;
    color?: string;
    dataKey?: number | string;
}

function MoneyTooltip({ active, payload, label, locale }: {
    active?: boolean;
    payload?: ChartTooltipEntry[];
    label?: string;
    locale: Locale;
}) {
    if (!active || !payload?.length) {
        return null;
    }

    return (
        <div className="card" style={{ padding: '0.6rem 0.8rem', boxShadow: '0 6px 24px rgba(22,25,29,.12)' }}>
            <div style={{ fontWeight: 700, marginBottom: '0.35rem' }}>{label}</div>
            {payload.map((entry, index) => (
                <div key={`${entry.dataKey}-${index}`} style={{ display: 'flex', gap: '0.75rem', alignItems: 'center', fontSize: '0.85rem' }}>
                    <span style={{ width: 8, height: 8, background: entry.color, borderRadius: 2 }} />
                    <span style={{ flex: 1 }}>{entry.name}</span>
                    <span className="num">
                        {entry.dataKey === 'orders'
                            ? entry.value
                            : formatBam(Number(entry.value ?? 0), locale)}
                    </span>
                </div>
            ))}
        </div>
    );
}

export function RevenueCostsChart({ series, locale }: { series: MonthlyPoint[]; locale: Locale }) {
    const accessibleRows = series.map((point) => ({ ...point, label: `${point.label} ${point.month}` }));

    return (
        <>
            <div className="chart-wrap" role="img" aria-label={t('demo.charts.revenue_vs_costs')}>
                <ResponsiveContainer width="100%" height={280}>
                    <ComposedChart data={accessibleRows} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
                        <CartesianGrid stroke="#DDD8CE" strokeDasharray="3 3" vertical={false} />
                        <XAxis dataKey="label" tick={{ fontSize: 12, fill: '#5E666F' }} axisLine={{ stroke: '#DDD8CE' }} tickLine={false} />
                        <YAxis yAxisId="money" tick={{ fontSize: 11, fill: '#5E666F' }} axisLine={{ stroke: '#DDD8CE' }} tickLine={false} width={56} />
                        <YAxis yAxisId="orders" orientation="right" allowDecimals={false} tick={{ fontSize: 11, fill: '#5E666F' }} axisLine={{ stroke: '#DDD8CE' }} tickLine={false} width={28} />
                        <Tooltip content={<MoneyTooltip locale={locale} />} />
                        <Bar yAxisId="money" dataKey="revenue" name={t('demo.charts.revenue')} fill="#B4532A" radius={[2, 2, 0, 0]} isAnimationActive={false} />
                        <Bar yAxisId="money" dataKey="costs" name={t('demo.charts.costs')} fill="#5E6B78" radius={[2, 2, 0, 0]} isAnimationActive={false} />
                        <Line yAxisId="orders" type="monotone" dataKey="orders" name={t('demo.charts.orders')} stroke="#2F6B4F" strokeWidth={2} dot={{ r: 3 }} isAnimationActive={false} />
                    </ComposedChart>
                </ResponsiveContainer>
                <div className="chart-legend" aria-hidden="true">
                    <span className="chart-legend__item"><span className="chart-legend__swatch" style={{ background: '#B4532A' }} /> {t('demo.charts.revenue')}</span>
                    <span className="chart-legend__item"><span className="chart-legend__swatch" style={{ background: '#5E6B78' }} /> {t('demo.charts.costs')}</span>
                    <span className="chart-legend__item"><span className="chart-legend__swatch" style={{ background: '#2F6B4F' }} /> {t('demo.charts.orders')}</span>
                </div>
            </div>
            <table className="sr-only">
                <caption>{t('demo.charts.accessible_summary')} — {t('demo.charts.revenue_vs_costs')}</caption>
                <thead>
                    <tr>
                        <th scope="col">{t('demo.kpi.months')}</th>
                        <th scope="col">{t('demo.charts.revenue')}</th>
                        <th scope="col">{t('demo.charts.costs')}</th>
                        <th scope="col">{t('demo.charts.orders')}</th>
                    </tr>
                </thead>
                <tbody>
                    {accessibleRows.map((row) => (
                        <tr key={row.month}>
                            <th scope="row">{row.month}</th>
                            <td>{formatBam(row.revenue, locale)}</td>
                            <td>{formatBam(row.costs, locale)}</td>
                            <td>{row.orders}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </>
    );
}

export function StatusDonutChart({ breakdown, locale }: { breakdown: StatusBreakdownItem[]; locale: Locale }) {
    const active = breakdown.filter((item) => item.count > 0);
    const total = breakdown.reduce((sum, item) => sum + item.count, 0);

    return (
        <>
            <div className="chart-wrap" role="img" aria-label={t('demo.charts.status_breakdown')}>
                {active.length === 0 ? (
                    <p className="small muted" style={{ padding: '2rem 0', textAlign: 'center' }}>{t('common.no_results')}</p>
                ) : (
                    <ResponsiveContainer width="100%" height={260}>
                        <PieChart>
                            <Pie
                                data={active}
                                dataKey="count"
                                nameKey="status"
                                innerRadius={62}
                                outerRadius={98}
                                paddingAngle={2}
                                isAnimationActive={false}
                            >
                                {active.map((entry) => (
                                    <Cell key={entry.status} fill={STATUS_COLORS[entry.status]} />
                                ))}
                            </Pie>
                            <Tooltip
                                formatter={(value, name) => [
                                    `${value} (${total > 0 ? Math.round(Number(value) / total * 100) : 0}%)`,
                                    t(`demo.statuses.${String(name)}`),
                                ]}
                            />
                        </PieChart>
                    </ResponsiveContainer>
                )}
                <div className="chart-legend">
                    {breakdown.map((item) => (
                        <span className="chart-legend__item" key={item.status}>
                            <span className="chart-legend__swatch" style={{ background: STATUS_COLORS[item.status] }} />
                            {t(`demo.statuses.${item.status}`)}: <span className="num">{item.count}</span>
                        </span>
                    ))}
                </div>
            </div>
            <table className="sr-only">
                <caption>{t('demo.charts.accessible_summary')} — {t('demo.charts.status_breakdown')}</caption>
                <thead>
                    <tr>
                        <th scope="col">{t('demo.orders.status')}</th>
                        <th scope="col">{t('demo.charts.orders_count')}</th>
                        <th scope="col">{t('demo.charts.value_bam')}</th>
                    </tr>
                </thead>
                <tbody>
                    {breakdown.map((row) => (
                        <tr key={row.status}>
                            <th scope="row">{t(`demo.statuses.${row.status}`)}</th>
                            <td>{row.count}</td>
                            <td>{formatBam(row.value_bam, locale)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </>
    );
}
