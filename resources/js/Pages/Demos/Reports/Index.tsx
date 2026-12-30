import { router, usePage } from '@inertiajs/react';
import type {
    Kpis,
    MonthlyPoint,
    SharedProps,
    StatusBreakdownItem,
    TopCustomer,
    TopProduct,
} from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Flash } from '../../../components/Flash';
import { Button } from '../../../components/Button';
import { EmptyState } from '../../../components/EmptyState';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';
import { RevenueCostsChart } from '../../../components/Charts/AnalyticsCharts';

interface ReportsIndexProps {
    months: number;
    series: MonthlyPoint[];
    kpis: Kpis;
    statusBreakdown: StatusBreakdownItem[];
    topProducts: TopProduct[];
    topCustomers: TopCustomer[];
    categoryLabels: Record<string, string>;
}

const BAR_COLORS: Record<string, string> = {
    new: '#264766',
    confirmed: '#4B3970',
    in_progress: '#8A5A08',
    shipped: '#B4532A',
    completed: '#2F6B4F',
    cancelled: '#A83232',
};

export default function ReportsIndex({
    months,
    series,
    kpis,
    statusBreakdown,
    topProducts,
    topCustomers,
}: ReportsIndexProps) {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const base = localePath('/demos/reports', locale);
    const dashboardBase = localePath('/demos/dashboard', locale);
    const totalStatuses = statusBreakdown.reduce((sum, item) => sum + item.count, 0);
    const maxStatus = Math.max(1, ...statusBreakdown.map((item) => item.count));

    const setMonths = (value: number) => {
        router.get(base, { months: value }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const productColumns: DemoColumn<TopProduct>[] = [
        { key: 'name', label: t('demo.products.name'), render: (row) => <>{row.name}<div className="data-table__muted num">{row.sku}</div></> },
        { key: 'units_sold', label: t('demo.charts.units_sold'), numeric: true, render: (row) => <span className="num">{row.units_sold}</span> },
        { key: 'revenue_bam', label: t('demo.charts.value_bam'), numeric: true, render: (row) => formatBam(row.revenue_bam, locale) },
    ];

    const customerColumns: DemoColumn<TopCustomer>[] = [
        { key: 'name', label: t('demo.customers.name'), render: (row) => <>{row.name}<div className="data-table__muted">{row.city}</div></> },
        { key: 'orders_count', label: t('demo.charts.orders_count'), numeric: true, render: (row) => <span className="num">{row.orders_count}</span> },
        { key: 'revenue_bam', label: t('demo.charts.value_bam'), numeric: true, render: (row) => formatBam(row.revenue_bam, locale) },
    ];

    return (
        <>
            <SeoHead title={t('demo.titles.reports')} description={t('meta.demos.description')} noindex />
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{t('demo.titles.reports')}</h1>
                    <p className="demo-head__sub">{t('demo.reports.subtitle')}</p>
                </div>
                <div className="demo-head__actions">
                    <label className="sr-only" htmlFor="reports-months">{t('demo.reports.months')}</label>
                    <select
                        id="reports-months"
                        className="select"
                        style={{ width: 'auto', minHeight: '36px' }}
                        value={months}
                        onChange={(e) => setMonths(Number(e.target.value))}
                    >
                        {[3, 6, 12].map((value) => (
                            <option key={value} value={value}>{t('demo.kpi.months_label', { count: value })}</option>
                        ))}
                    </select>
                    <Button href={dashboardBase} variant="outline" small>{t('demo.nav.dashboard')}</Button>
                </div>
            </div>

            <div className="kpi-grid">
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.recognized_revenue')}</span>
                    <span className="kpi-card__value kpi-card__value--accent num">{kpis.formatted.recognized_revenue_bam}</span>
                </div>
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.operating_costs')}</span>
                    <span className="kpi-card__value num">{kpis.formatted.operating_costs_bam}</span>
                </div>
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.gross_profit')}</span>
                    <span className="kpi-card__value kpi-card__value--success num">{kpis.formatted.gross_profit_bam}</span>
                </div>
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.gross_margin_pct')}</span>
                    <span className="kpi-card__value num">{kpis.formatted.gross_margin_pct}</span>
                </div>
            </div>

            <section className="panel" style={{ marginBottom: 'var(--s3)' }}>
                <div className="panel__head">
                    <h2 className="panel__title">{t('demo.charts.revenue_vs_costs')}</h2>
                    <span className="panel__note">{t('demo.kpi.months_label', { count: months })}</span>
                </div>
                <RevenueCostsChart series={series} locale={locale} />
            </section>

            <div className="demo-panels">
                <section className="panel">
                    <div className="panel__head">
                        <h2 className="panel__title">{t('demo.charts.status_breakdown')}</h2>
                        <span className="panel__note">{totalStatuses} {t('demo.charts.orders')}</span>
                    </div>
                    <div className="bar-list">
                        {statusBreakdown.map((item) => (
                            <div className="bar-list__row" key={item.status}>
                                <span>{t(`demo.statuses.${item.status}`)}</span>
                                <div className="bar-list__track" role="img" aria-label={`${t(`demo.statuses.${item.status}`)}: ${item.count}`}>
                                    <div
                                        className="bar-list__fill"
                                        style={{ width: `${item.count / maxStatus * 100}%`, background: BAR_COLORS[item.status] }}
                                    />
                                </div>
                                <span className="num">{item.count}</span>
                            </div>
                        ))}
                    </div>
                </section>
                <section className="panel">
                    <div className="panel__head">
                        <h2 className="panel__title">{t('demo.kpi.orders_count')}</h2>
                        <span className="panel__note num">{kpis.orders_count}</span>
                    </div>
                    <div className="detail-list">
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.kpi.avg_order_value')}</span>
                            <span className="detail-list__value num">{kpis.formatted.avg_order_value_bam}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.kpi.open_orders')}</span>
                            <span className="detail-list__value num">{kpis.open_orders_count}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.kpi.low_stock')}</span>
                            <span className="detail-list__value num">{kpis.low_stock_count}</span>
                        </div>
                    </div>
                </section>
            </div>

            <div className="demo-panels">
                <div className="table-card" style={{ marginTop: 0 }}>
                    <div className="table-card__head">
                        <h2 className="table-card__title">{t('demo.charts.top_products')}</h2>
                    </div>
                    <DemoTable
                        columns={productColumns}
                        rows={topProducts}
                        rowKey={(row) => row.product_id}
                        caption={t('demo.charts.top_products')}
                        label={t('demo.charts.top_products')}
                        empty={<EmptyState title={t('common.no_results')} />}
                    />
                </div>
                <div className="table-card" style={{ marginTop: 0 }}>
                    <div className="table-card__head">
                        <h2 className="table-card__title">{t('demo.charts.top_customers')}</h2>
                    </div>
                    <DemoTable
                        columns={customerColumns}
                        rows={topCustomers}
                        rowKey={(row) => row.customer_id}
                        caption={t('demo.charts.top_customers')}
                        label={t('demo.charts.top_customers')}
                        empty={<EmptyState title={t('common.no_results')} />}
                    />
                </div>
            </div>

            <p className="small muted">{t('demo.reports.note')}</p>
        </>
    );
}
