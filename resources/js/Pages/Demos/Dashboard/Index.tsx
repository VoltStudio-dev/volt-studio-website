import { Link, router, usePage } from '@inertiajs/react';
import type {
    Kpis,
    LowStockProduct,
    MonthlyPoint,
    RecentOrder,
    SharedProps,
    StatusBreakdownItem,
    TopCustomer,
    TopProduct,
} from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam, formatDate } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Flash } from '../../../components/Flash';
import { Button } from '../../../components/Button';
import { Badge } from '../../../components/Badge';
import { StatusPill } from '../../../components/StatusPill';
import { EmptyState } from '../../../components/EmptyState';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';
import { RevenueCostsChart, StatusDonutChart } from '../../../components/Charts/AnalyticsCharts';

interface DashboardProps {
    months: number;
    kpis: Kpis;
    series: MonthlyPoint[];
    statusBreakdown: StatusBreakdownItem[];
    topProducts: TopProduct[];
    topCustomers: TopCustomer[];
    recentOrders: RecentOrder[];
    lowStockProducts: LowStockProduct[];
    formattedKpis: Record<string, string>;
    categoryLabels: Record<string, string>;
}

export default function DashboardIndex({
    months,
    kpis,
    series,
    statusBreakdown,
    topProducts,
    topCustomers,
    recentOrders,
    lowStockProducts,
    formattedKpis,
}: DashboardProps) {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const base = localePath('/demos/dashboard', locale);
    const ordersBase = localePath('/demos/orders', locale);
    const reportsBase = localePath('/demos/reports', locale);

    const setMonths = (value: number) => {
        router.get(base, { months: value }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const topProductColumns: DemoColumn<TopProduct>[] = [
        { key: 'name', label: t('demo.products.name'), render: (row) => <>{row.name}<div className="data-table__muted num">{row.sku}</div></> },
        { key: 'units_sold', label: t('demo.charts.units_sold'), numeric: true, render: (row) => <span className="num">{row.units_sold}</span> },
        { key: 'revenue_bam', label: t('demo.charts.value_bam'), numeric: true, render: (row) => formatBam(row.revenue_bam, locale) },
    ];

    const topCustomerColumns: DemoColumn<TopCustomer>[] = [
        { key: 'name', label: t('demo.customers.name'), render: (row) => <>{row.name}<div className="data-table__muted">{row.city}</div></> },
        { key: 'orders_count', label: t('demo.charts.orders_count'), numeric: true, render: (row) => <span className="num">{row.orders_count}</span> },
        { key: 'revenue_bam', label: t('demo.charts.value_bam'), numeric: true, render: (row) => formatBam(row.revenue_bam, locale) },
    ];

    const recentColumns: DemoColumn<RecentOrder>[] = [
        { key: 'order_number', label: t('demo.orders.number'), render: (row) => <Link href={`${ordersBase}/${row.id}`} className="data-table__link num">{row.order_number}</Link> },
        { key: 'customer_name', label: t('demo.orders.customer'), render: (row) => row.customer_name },
        { key: 'order_date', label: t('demo.orders.date'), render: (row) => <span className="num">{formatDate(row.order_date, locale)}</span> },
        { key: 'status', label: t('demo.orders.status'), render: (row) => <StatusPill status={row.status} /> },
        { key: 'total_bam', label: t('demo.orders.amount'), numeric: true, render: (row) => formatBam(row.total_bam, locale) },
    ];

    const lowStockColumns: DemoColumn<LowStockProduct>[] = [
        { key: 'sku', label: t('demo.products.sku'), render: (row) => <span className="num">{row.sku}</span> },
        { key: 'name', label: t('demo.products.name'), render: (row) => row.name },
        { key: 'stock_quantity', label: t('demo.products.stock_quantity'), numeric: true, render: (row) => <span className="num">{row.stock_quantity} / {row.reorder_level}</span> },
    ];

    return (
        <>
            <SeoHead title={t('demo.titles.dashboard')} description={t('meta.demos.description')} noindex />
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{t('demo.titles.dashboard')}</h1>
                    <p className="demo-head__sub">{t('demo.dashboard.subtitle')}</p>
                </div>
                <div className="demo-head__actions">
                    <label className="sr-only" htmlFor="dashboard-months">{t('demo.dashboard.months')}</label>
                    <select
                        id="dashboard-months"
                        className="select"
                        style={{ width: 'auto', minHeight: '36px' }}
                        value={months}
                        onChange={(e) => setMonths(Number(e.target.value))}
                    >
                        {[3, 6, 12].map((value) => (
                            <option key={value} value={value}>{t('demo.kpi.months_label', { count: value })}</option>
                        ))}
                    </select>
                    <Button href={reportsBase} variant="outline" small>{t('demo.nav.reports')}</Button>
                </div>
            </div>

            <div className="kpi-grid">
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.recognized_revenue')}</span>
                    <span className="kpi-card__value kpi-card__value--accent num">{formattedKpis.recognized_revenue_bam}</span>
                </div>
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.operating_costs')}</span>
                    <span className="kpi-card__value num">{formattedKpis.operating_costs_bam}</span>
                </div>
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.gross_margin_pct')}</span>
                    <span className="kpi-card__value kpi-card__value--success num">{formattedKpis.gross_margin_pct}</span>
                </div>
                <div className="kpi-card">
                    <span className="kpi-card__label">{t('demo.kpi.orders_count')}</span>
                    <span className="kpi-card__value num">{kpis.orders_count}</span>
                </div>
            </div>

            <div className="kpi-grid" style={{ gridTemplateColumns: 'repeat(3, minmax(0, 1fr))' }}>
                <div className="kpi-card kpi-card--compact">
                    <span className="kpi-card__label">{t('demo.kpi.avg_order_value')}</span>
                    <span className="kpi-card__value num" style={{ fontSize: '1.25rem' }}>{formattedKpis.avg_order_value_bam}</span>
                </div>
                <div className="kpi-card kpi-card--compact">
                    <span className="kpi-card__label">{t('demo.kpi.open_orders')}</span>
                    <span className="kpi-card__value num" style={{ fontSize: '1.25rem' }}>{kpis.open_orders_count}</span>
                </div>
                <div className="kpi-card kpi-card--compact">
                    <span className="kpi-card__label">{t('demo.kpi.low_stock')}</span>
                    <span className={`kpi-card__value num${kpis.low_stock_count > 0 ? ' kpi-card__value--warn' : ''}`} style={{ fontSize: '1.25rem' }}>{kpis.low_stock_count}</span>
                </div>
            </div>

            <p className="small muted" style={{ marginBottom: 'var(--s3)' }}>{t('demo.kpi.hint')}</p>

            <div className="demo-panels">
                <section className="panel">
                    <div className="panel__head">
                        <h2 className="panel__title">{t('demo.charts.revenue_vs_costs')}</h2>
                    </div>
                    <RevenueCostsChart series={series} locale={locale} />
                </section>
                <section className="panel">
                    <div className="panel__head">
                        <h2 className="panel__title">{t('demo.charts.status_breakdown')}</h2>
                    </div>
                    <StatusDonutChart breakdown={statusBreakdown} locale={locale} />
                </section>
            </div>

            <div className="demo-panels">
                <section className="panel">
                    <div className="panel__head">
                        <h2 className="panel__title">{t('demo.charts.top_products')}</h2>
                    </div>
                    <DemoTable
                        columns={topProductColumns}
                        rows={topProducts}
                        rowKey={(row) => row.product_id}
                        caption={t('demo.charts.top_products')}
                        label={t('demo.charts.top_products')}
                        empty={<EmptyState title={t('common.no_results')} />}
                    />
                </section>
                <section className="panel">
                    <div className="panel__head">
                        <h2 className="panel__title">{t('demo.charts.top_customers')}</h2>
                    </div>
                    <DemoTable
                        columns={topCustomerColumns}
                        rows={topCustomers}
                        rowKey={(row) => row.customer_id}
                        caption={t('demo.charts.top_customers')}
                        label={t('demo.charts.top_customers')}
                        empty={<EmptyState title={t('common.no_results')} />}
                    />
                </section>
            </div>

            <div className="demo-panels">
                <div className="table-card" style={{ marginTop: 0 }}>
                    <div className="table-card__head">
                        <h2 className="table-card__title">{t('demo.charts.recent_orders')}</h2>
                        <Link href={ordersBase} className="text-link">{t('demo.nav.orders')}</Link>
                    </div>
                    <DemoTable
                        columns={recentColumns}
                        rows={recentOrders}
                        rowKey={(row) => row.id}
                        caption={t('demo.charts.recent_orders')}
                        label={t('demo.charts.recent_orders')}
                        empty={<EmptyState title={t('common.no_results')} />}
                    />
                </div>
                <div className="table-card" style={{ marginTop: 0 }}>
                    <div className="table-card__head">
                        <h2 className="table-card__title">{t('demo.charts.low_stock_products')}</h2>
                        <Badge variant="warn">{kpis.low_stock_count}</Badge>
                    </div>
                    <DemoTable
                        columns={lowStockColumns}
                        rows={lowStockProducts}
                        rowKey={(row) => row.id}
                        caption={t('demo.charts.low_stock_products')}
                        label={t('demo.charts.low_stock_products')}
                        empty={<EmptyState title={t('common.no_results')} />}
                    />
                </div>
            </div>
            <p className="small muted">{t('demo.reports.note')}</p>
        </>
    );
}
