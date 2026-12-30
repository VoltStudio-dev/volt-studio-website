import { Link, useForm, usePage } from '@inertiajs/react';
import type { OrderStatus, ProductOption, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Field } from '../../../components/Field';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';
import { Icon } from '../../../components/Icon';

interface OrderFormState {
    customer_id: string;
    status: OrderStatus;
    order_date: string;
    planned_delivery_date: string;
    notes: string;
    items: Array<{ product_id: string; quantity: string }>;
}

interface OrderFormInitial {
    id: number;
    order_number: string;
    customer_id: number;
    status: OrderStatus;
    order_date: string | null;
    planned_delivery_date: string | null;
    notes: string | null;
    items: Array<{ product_id: number; quantity: number }>;
}

interface OrderFormProps {
    order: OrderFormInitial | null;
    defaultCustomerId: number | null;
    customers: Array<{ id: number; name: string }>;
    products: ProductOption[];
    statuses: Array<{ value: string; label: string }>;
    nextStatuses: string[];
}

export default function OrdersForm({ order, defaultCustomerId, customers, products, statuses }: OrderFormProps) {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const today = new Date().toISOString().slice(0, 10);

    const form = useForm<OrderFormState>({
        customer_id: String(order?.customer_id ?? defaultCustomerId ?? ''),
        status: order?.status ?? 'new',
        order_date: order?.order_date ?? today,
        planned_delivery_date: order?.planned_delivery_date ?? '',
        notes: order?.notes ?? '',
        items: order?.items.length
            ? order.items.map((item) => ({ product_id: String(item.product_id), quantity: String(item.quantity) }))
            : [{ product_id: '', quantity: '1' }],
    });

    const productById = new Map(products.map((product) => [String(product.id), product]));
    const base = localePath('/demos/orders', locale);
    const isEdit = order !== null;

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: false,
            onSuccess: () => form.resetAndClearErrors(),
        };
        if (isEdit) {
            form.put(`${base}/${order.id}`, options);
        } else {
            form.post(base, options);
        }
    };

    const addItem = () => {
        form.setData('items', [...form.data.items, { product_id: '', quantity: '1' }]);
    };

    const removeItem = (index: number) => {
        form.setData('items', form.data.items.filter((_, i) => i !== index));
        form.clearErrors(`items.${index}.product_id`);
        form.clearErrors(`items.${index}.quantity`);
    };

    const updateItem = (index: number, patch: Partial<{ product_id: string; quantity: string }>) => {
        form.setData('items', form.data.items.map((item, i) => (i === index ? { ...item, ...patch } : item)));
    };

    const grandTotal = form.data.items.reduce((sum, item) => {
        const product = productById.get(item.product_id);
        const quantity = Math.max(0, Number(item.quantity) || 0);
        return sum + (product ? product.unit_price_bam * quantity : 0);
    }, 0);

    const activeProducts = products.filter((product) => product.active || product.id === Number(form.data.items.find((i) => i.product_id === String(product.id))?.product_id));

    return (
        <>
            <SeoHead
                title={isEdit ? t('demo.titles.edit_order') : t('demo.titles.new_order')}
                description={t('meta.demos.description')}
                noindex
            />
            <div className="demo-crumb">
                <Link href={base}>{t('demo.titles.orders')}</Link>
                <span>/</span>
                <span>{isEdit ? t('demo.titles.edit_order') : t('demo.titles.new_order')}</span>
            </div>
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{isEdit ? `${t('demo.titles.edit_order')} ${order.order_number}` : t('demo.titles.new_order')}</h1>
                </div>
            </div>

            <form className="demo-form" onSubmit={submit} noValidate>
                <section className="demo-form__section">
                    <h2>{t('demo.titles.order_detail')}</h2>
                    {form.errors.items && <div className="flash flash--error" role="alert">{form.errors.items}</div>}
                    <div className="form-grid">
                        <Field id="order-customer" label={t('demo.orders.customer')} error={form.errors.customer_id}>
                            <select
                                className="select"
                                value={form.data.customer_id}
                                onChange={(e) => form.setData('customer_id', e.target.value)}
                            >
                                <option value="">—</option>
                                {customers.map((customer) => <option key={customer.id} value={customer.id}>{customer.name}</option>)}
                            </select>
                        </Field>
                        <Field id="order-status" label={t('demo.orders.status')} error={form.errors.status}>
                            {isEdit ? (
                                <input className="input" type="text" value={statuses.find((s) => s.value === form.data.status)?.label ?? form.data.status} readOnly aria-readonly="true" />
                            ) : (
                                <select
                                    className="select"
                                    value={form.data.status}
                                    onChange={(e) => form.setData('status', e.target.value as OrderStatus)}
                                >
                                    {statuses.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                                </select>
                            )}
                        </Field>
                        <Field id="order-date" label={t('demo.orders.date')} error={form.errors.order_date}>
                            <input
                                className="input"
                                type="date"
                                value={form.data.order_date}
                                onChange={(e) => form.setData('order_date', e.target.value)}
                            />
                        </Field>
                        <Field id="order-delivery" label={t('demo.orders.delivery_date')} error={form.errors.planned_delivery_date}>
                            <input
                                className="input"
                                type="date"
                                value={form.data.planned_delivery_date}
                                onChange={(e) => form.setData('planned_delivery_date', e.target.value)}
                            />
                        </Field>
                    </div>
                    <div style={{ marginTop: 'var(--s3)' }}>
                        <Field id="order-notes" label={t('demo.orders.notes')} error={form.errors.notes}>
                            <textarea
                                className="textarea"
                                style={{ minHeight: '96px' }}
                                value={form.data.notes}
                                onChange={(e) => form.setData('notes', e.target.value)}
                            />
                        </Field>
                    </div>
                </section>

                <section className="demo-form__section">
                    <h2>{t('demo.orders.items')}</h2>
                    {form.data.items.map((item, index) => {
                        const product = productById.get(item.product_id);
                        const quantity = Math.max(0, Number(item.quantity) || 0);
                        const rowTotal = product ? product.unit_price_bam * quantity : 0;
                        const productError = form.errors[`items.${index}.product_id`];
                        const quantityError = form.errors[`items.${index}.quantity`];

                        return (
                            <div className="item-row" key={index}>
                                <div>
                                    <label className="field__label" htmlFor={`item-product-${index}`}>{t('demo.orders.product')}</label>
                                    <select
                                        id={`item-product-${index}`}
                                        className="select"
                                        value={item.product_id}
                                        aria-invalid={productError ? true : undefined}
                                        onChange={(e) => updateItem(index, { product_id: e.target.value })}
                                    >
                                        <option value="">—</option>
                                        {activeProducts.map((option) => (
                                            <option key={option.id} value={option.id}>
                                                {option.name} ({option.sku})
                                            </option>
                                        ))}
                                    </select>
                                    {productError && <span className="field__error" role="alert">{productError}</span>}
                                    {product && (
                                        <span className="field__hint" style={{ display: 'flex', gap: '0.4rem', alignItems: 'center', flexWrap: 'wrap' }}>
                                            {t('demo.orders.stock_hint', { stock: product.stock_quantity })}
                                            {quantity > product.stock_quantity && <span className="badge badge--warn">{t('demo.products.low_stock')}</span>}
                                        </span>
                                    )}
                                </div>
                                <div>
                                    <label className="field__label" htmlFor={`item-qty-${index}`}>{t('demo.orders.quantity')}</label>
                                    <input
                                        id={`item-qty-${index}`}
                                        className="input"
                                        type="number"
                                        min="1"
                                        max="10000"
                                        value={item.quantity}
                                        aria-invalid={quantityError ? true : undefined}
                                        onChange={(e) => updateItem(index, { quantity: e.target.value })}
                                    />
                                    {quantityError && <span className="field__error" role="alert">{quantityError}</span>}
                                </div>
                                <div className="item-row__total num">{formatBam(rowTotal, locale)}</div>
                                <button
                                    type="button"
                                    className="item-row__remove"
                                    aria-label={`${t('demo.orders.remove_item')} ${index + 1}`}
                                    onClick={() => removeItem(index)}
                                >
                                    <Icon name="trash" size={15} />
                                </button>
                            </div>
                        );
                    })}

                    <div className="demo-form__actions">
                        <Button type="button" variant="outline" small onClick={addItem}>
                            <Icon name="plus" size={14} /> {t('demo.orders.add_item')}
                        </Button>
                    </div>
                    <div className="demo-form__total">
                        <span>{t('demo.orders.grand_total')}</span>
                        <span className="num">{formatBam(grandTotal, locale)}</span>
                    </div>
                    {isEdit && <p className="demo-form__note">{t('demo.orders.price_refresh_note')}</p>}
                </section>

                <div className="demo-form__actions">
                    <Button type="submit" variant="primary" disabled={form.processing}>
                        {isEdit ? t('common.save') : t('demo.orders.create')}
                    </Button>
                    <Button href={isEdit ? `${base}/${order.id}` : base} variant="outline">
                        {t('common.cancel')}
                    </Button>
                </div>
            </form>
        </>
    );
}
