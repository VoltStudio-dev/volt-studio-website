import { Link, router, usePage } from '@inertiajs/react';
import type { CustomerDetail, OrderListItem, Paginated, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam, formatDate } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';
import { StatusPill } from '../../../components/StatusPill';
import { Icon } from '../../../components/Icon';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';
import { DemoPagination } from '../../../components/Demo/DemoPagination';

interface CustomerShowProps {
    customer: CustomerDetail;
    orders: Paginated<OrderListItem>;
}

export default function CustomersShow({ customer, orders }: CustomerShowProps) {
    const { props } = usePage<SharedProps>();
    const { locale, demoEnabled } = props;
    const base = localePath('/demos/customers', locale);
    const ordersBase = localePath('/demos/orders', locale);

    const removeCustomer = () => {
        if (!window.confirm(t('common.confirm_delete'))) {
            return;
        }
        router.delete(`${base}/${customer.id}`);
    };

    const columns: DemoColumn<OrderListItem>[] = [
        { key: 'order_number', label: t('demo.orders.number'), render: (row) => <Link href={`${ordersBase}/${row.id}`} className="data-table__link num">{row.order_number}</Link> },
        { key: 'order_date', label: t('demo.orders.date'), render: (row) => <span className="num">{formatDate(row.order_date, locale)}</span> },
        { key: 'status', label: t('demo.orders.status'), render: (row) => <StatusPill status={row.status} /> },
        { key: 'items_count', label: t('demo.orders.items_count'), numeric: true, render: (row) => <span className="num">{row.items_count}</span> },
        { key: 'total_bam', label: t('demo.orders.amount'), numeric: true, render: (row) => formatBam(row.total_bam, locale) },
    ];

    return (
        <>
            <SeoHead title={`${t('demo.titles.customer_detail')} ${customer.name}`} description={t('meta.demos.description')} noindex />
            <div className="demo-crumb">
                <Link href={base}>{t('demo.titles.customers')}</Link>
                <span>/</span>
                <span>{customer.name}</span>
            </div>
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{customer.name}</h1>
                </div>
                <div className="demo-head__actions">
                    {demoEnabled && (
                        <Button href={`${ordersBase}/create?customer_id=${customer.id}`} variant="primary">
                            <Icon name="plus" size={15} /> {t('demo.orders.new')}
                        </Button>
                    )}
                    {demoEnabled && <Button href={`${base}/${customer.id}/edit`} variant="outline">{t('common.edit')}</Button>}
                    {demoEnabled && <Button type="button" variant="danger" onClick={removeCustomer}><Icon name="trash" size={15} /> {t('common.delete')}</Button>}
                    <Button href={base} variant="ghost">{t('common.back')}</Button>
                </div>
            </div>

            <div className="panel" style={{ marginBottom: 'var(--s3)' }}>
                <div className="detail-grid">
                    <div className="detail-list">
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.city')}</span>
                            <span className="detail-list__value">{customer.city}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.address')}</span>
                            <span className="detail-list__value">{customer.address ?? t('common.not_set')}</span>
                        </div>
                    </div>
                    <div className="detail-list">
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.contact_person')}</span>
                            <span className="detail-list__value">{customer.contact_person ?? t('common.not_set')}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.email')}</span>
                            <span className="detail-list__value num">{customer.email ?? t('common.not_set')}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.phone')}</span>
                            <span className="detail-list__value num">{customer.phone ?? t('common.not_set')}</span>
                        </div>
                    </div>
                    <div className="detail-list">
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.orders_count')}</span>
                            <span className="detail-list__value num">{customer.orders_count}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.customers.total_bam')}</span>
                            <span className="detail-list__value num">{formatBam(customer.total_bam, locale)}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div className="table-card">
                <div className="table-card__head">
                    <h2 className="table-card__title">{t('demo.customers.orders')}</h2>
                </div>
                <DemoTable
                    columns={columns}
                    rows={orders.data}
                    rowKey={(row) => row.id}
                    caption={t('demo.customers.orders')}
                    label={t('demo.customers.orders')}
                />
                <DemoPagination data={orders} label={t('demo.customers.orders')} />
            </div>
        </>
    );
}
