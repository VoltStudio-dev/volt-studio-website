import { Link, router, usePage } from '@inertiajs/react';
import type { OrderDetail, OrderStatus, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam, formatDate } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';
import { StatusPill } from '../../../components/StatusPill';
import { Icon } from '../../../components/Icon';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';

interface OrderShowProps {
    order: OrderDetail;
    allowedTransitions: OrderStatus[];
}

export default function OrdersShow({ order, allowedTransitions }: OrderShowProps) {
    const { props } = usePage<SharedProps>();
    const { locale, demoEnabled } = props;
    const base = localePath('/demos/orders', locale);
    const customersBase = localePath('/demos/customers', locale);

    const changeStatus = (status: OrderStatus) => {
        router.patch(`${base}/${order.id}/status`, { status }, { preserveScroll: true });
    };

    const deleteOrder = () => {
        if (!window.confirm(t('common.confirm_delete'))) {
            return;
        }
        router.delete(`${base}/${order.id}`);
    };

    const columns: DemoColumn<OrderDetail['items'][number]>[] = [
        { key: 'product', label: t('demo.orders.product'), render: (item) => item.product_name },
        { key: 'sku', label: t('demo.products.sku'), render: (item) => <span className="num muted">{item.sku}</span> },
        { key: 'quantity', label: t('demo.orders.quantity'), numeric: true, render: (item) => <span className="num">{item.quantity}</span> },
        { key: 'unit_price_bam', label: t('demo.orders.unit_price'), numeric: true, render: (item) => formatBam(item.unit_price_bam, locale) },
        { key: 'line_total_bam', label: t('demo.orders.line_total'), numeric: true, render: (item) => formatBam(item.line_total_bam, locale) },
    ];

    return (
        <>
            <SeoHead title={`${t('demo.titles.order_detail')} ${order.order_number}`} description={t('meta.demos.description')} noindex />
            <div className="demo-crumb">
                <Link href={base}>{t('demo.titles.orders')}</Link>
                <span>/</span>
                <span className="num">{order.order_number}</span>
            </div>
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1 className="num">{order.order_number}</h1>
                    <div style={{ marginTop: '0.5rem' }}><StatusPill status={order.status} /></div>
                </div>
                <div className="demo-head__actions">
                    {demoEnabled && <Button href={`${base}/${order.id}/edit`} variant="outline"><Icon name="edit" size={15} /> {t('common.edit')}</Button>}
                    {demoEnabled && <Button type="button" variant="danger" onClick={deleteOrder}><Icon name="trash" size={15} /> {t('common.delete')}</Button>}
                    <Button href={base} variant="ghost">{t('common.back')}</Button>
                </div>
            </div>

            {demoEnabled && allowedTransitions.length > 0 && (
                <div className="card" style={{ marginBottom: 'var(--s3)', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: '0.75rem' }}>
                    <span className="field__label">{t('demo.orders.status_transition')}</span>
                    {allowedTransitions.map((next) => (
                        <Button key={next} type="button" variant={next === 'cancelled' ? 'danger' : 'primary'} small onClick={() => changeStatus(next)}>
                            {t(`demo.statuses.${next}`)}
                        </Button>
                    ))}
                </div>
            )}

            <div className="detail-grid" style={{ marginBottom: 'var(--s3)' }}>
                <div className="panel">
                    <div className="detail-list">
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.orders.customer')}</span>
                            <Link href={`${customersBase}/${order.customer_id}`} className="data-table__link">
                                {order.customer_name} <Icon name="external" size={12} />
                            </Link>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.orders.city')}</span>
                            <span className="detail-list__value">{order.customer_city}</span>
                        </div>
                    </div>
                </div>
                <div className="panel">
                    <div className="detail-list">
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.orders.date')}</span>
                            <span className="detail-list__value num">{formatDate(order.order_date, locale)}</span>
                        </div>
                        <div className="detail-list__item">
                            <span className="detail-list__label">{t('demo.orders.delivery_date')}</span>
                            <span className="detail-list__value num">{formatDate(order.planned_delivery_date, locale)}</span>
                        </div>
                    </div>
                </div>
                <div className="panel">
                    <div className="detail-list__label">{t('demo.orders.grand_total')}</div>
                    <div className="kpi-card__value" style={{ marginTop: '0.5rem' }}>{formatBam(order.total_bam, locale)}</div>
                </div>
            </div>

            <div className="table-card">
                <div className="table-card__head">
                    <h2 className="table-card__title">{t('demo.orders.items')}</h2>
                </div>
                <DemoTable
                    columns={columns}
                    rows={order.items}
                    rowKey={(row) => row.id}
                    caption={t('demo.orders.items')}
                    label={t('demo.orders.items')}
                />
            </div>

            {order.notes && (
                <div className="card" style={{ marginTop: 'var(--s3)' }}>
                    <div className="detail-list__label">{t('demo.orders.notes')}</div>
                    <p style={{ marginTop: '0.4rem', whiteSpace: 'pre-line' }}>{order.notes}</p>
                </div>
            )}
        </>
    );
}
