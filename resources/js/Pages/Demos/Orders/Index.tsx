import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import type { OrderListItem, Paginated, SelectOption, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam, formatDate } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';
import { StatusPill } from '../../../components/StatusPill';
import { EmptyState } from '../../../components/EmptyState';
import { Icon } from '../../../components/Icon';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';
import { DemoPagination } from '../../../components/Demo/DemoPagination';

interface OrdersIndexProps {
    orders: Paginated<OrderListItem>;
    filters: { q: string; status: string; customer_id: number };
    statuses: SelectOption[];
    customers: Array<{ id: number; name: string }>;
    summary: { count: number; total_bam: number; by_status: Record<string, number> };
}

export default function OrdersIndex({ orders, filters, statuses, customers, summary }: OrdersIndexProps) {
    const { props } = usePage<SharedProps>();
    const { locale, demoEnabled } = props;
    const [q, setQ] = useState(filters.q);
    const [status, setStatus] = useState(filters.status);
    const [customerId, setCustomerId] = useState(String(filters.customer_id || ''));

    useEffect(() => {
        setQ(filters.q);
        setStatus(filters.status);
        setCustomerId(String(filters.customer_id || ''));
    }, [filters.q, filters.status, filters.customer_id]);

    const base = localePath('/demos/orders', locale);
    const submitFilters = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(base, {
            q,
            status,
            customer_id: customerId,
        }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const resetFilters = () => {
        setQ('');
        setStatus('');
        setCustomerId('');
        router.get(base, {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    const columns: DemoColumn<OrderListItem>[] = [
        {
            key: 'order_number',
            label: t('demo.orders.number'),
            render: (row) => <Link href={`${base}/${row.id}`} className="data-table__link num">{row.order_number}</Link>,
        },
        {
            key: 'order_date',
            label: t('demo.orders.date'),
            render: (row) => <span className="num">{formatDate(row.order_date, locale)}</span>,
        },
        {
            key: 'customer_name',
            label: t('demo.orders.customer'),
            render: (row) => (
                <>
                    <div>{row.customer_name}</div>
                    <div className="data-table__muted">{row.city}</div>
                </>
            ),
        },
        {
            key: 'status',
            label: t('demo.orders.status'),
            render: (row) => <StatusPill status={row.status} />,
        },
        {
            key: 'items_count',
            label: t('demo.orders.items_count'),
            numeric: true,
            render: (row) => <span className="num">{row.items_count}</span>,
        },
        {
            key: 'total_bam',
            label: t('demo.orders.amount'),
            numeric: true,
            render: (row) => formatBam(row.total_bam, locale),
        },
        {
            key: 'actions',
            label: t('common.actions'),
            numeric: true,
            render: (row) => (
                <div className="data-table__actions">
                    <Button href={`${base}/${row.id}`} variant="outline" small>{t('common.show')}</Button>
                    {demoEnabled && <Button href={`${base}/${row.id}/edit`} variant="ghost" small>{t('common.edit')}</Button>}
                </div>
            ),
        },
    ];

    return (
        <>
            <SeoHead title={t('demo.titles.orders')} description={t('meta.demos.description')} noindex />
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{t('demo.titles.orders')}</h1>
                </div>
                {demoEnabled && (
                    <div className="demo-head__actions">
                        <Button href={base + '/create'} variant="primary">
                            <Icon name="plus" size={15} /> {t('demo.orders.new')}
                        </Button>
                    </div>
                )}
            </div>

            <form className="demo-filters" onSubmit={submitFilters} role="search" aria-label={t('common.filters')}>
                <div className="demo-filters__field">
                    <label htmlFor="orders-q">{t('common.search')}</label>
                    <input
                        id="orders-q"
                        className="input"
                        type="search"
                        placeholder={t('demo.orders.search_placeholder')}
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                </div>
                <div className="demo-filters__field demo-filters__field--small">
                    <label htmlFor="orders-status">{t('demo.orders.status')}</label>
                    <select id="orders-status" className="select" value={status} onChange={(e) => setStatus(e.target.value)}>
                        <option value="">{t('common.all')}</option>
                        {statuses.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                    </select>
                </div>
                <div className="demo-filters__field demo-filters__field--small">
                    <label htmlFor="orders-customer">{t('demo.orders.customer')}</label>
                    <select id="orders-customer" className="select" value={customerId} onChange={(e) => setCustomerId(e.target.value)}>
                        <option value="">{t('common.all')}</option>
                        {customers.map((customer) => <option key={customer.id} value={customer.id}>{customer.name}</option>)}
                    </select>
                </div>
                <div className="demo-filters__actions">
                    <Button type="submit" variant="primary" small><Icon name="search" size={14} /> {t('common.search')}</Button>
                    <Button type="button" variant="ghost" small onClick={resetFilters}>{t('common.reset_filters')}</Button>
                </div>
            </form>

            <div className="summary-strip">
                <div className="summary-tile">
                    <div className="summary-tile__label">{t('demo.orders.summary_count')}</div>
                    <div className="summary-tile__value">{summary.count}</div>
                </div>
                <div className="summary-tile">
                    <div className="summary-tile__label">{t('demo.orders.summary_total')}</div>
                    <div className="summary-tile__value">{formatBam(summary.total_bam, locale)}</div>
                </div>
            </div>

            <div className="table-card">
                <DemoTable
                    columns={columns}
                    rows={orders.data}
                    rowKey={(row) => row.id}
                    caption={t('demo.titles.orders')}
                    label={t('demo.titles.orders')}
                    empty={<EmptyState title={t('common.no_results')} />}
                />
                <DemoPagination data={orders} label={t('demo.titles.orders')} />
            </div>
        </>
    );
}
