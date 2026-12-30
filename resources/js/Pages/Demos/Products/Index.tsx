import { useEffect, useState } from 'react';
import { router, useForm, usePage } from '@inertiajs/react';
import type { Paginated, ProductListItem, SelectOption, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Button } from '../../../components/Button';
import { Badge } from '../../../components/Badge';
import { Flash } from '../../../components/Flash';
import { EmptyState } from '../../../components/EmptyState';
import { Icon } from '../../../components/Icon';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';
import { DemoPagination } from '../../../components/Demo/DemoPagination';

interface ProductsIndexProps {
    products: Paginated<ProductListItem>;
    filters: { q: string; category: string; low_stock: boolean };
    categories: SelectOption[];
    categoryLabels: Record<string, string>;
}

function StockAdjustForm({ product, base }: { product: ProductListItem; base: string }) {
    const stock = useForm({ stock_quantity: String(product.stock_quantity) });

    useEffect(() => {
        stock.setData('stock_quantity', String(product.stock_quantity));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [product.stock_quantity]);

    return (
        <form
            className="stock-form"
            onSubmit={(event) => {
                event.preventDefault();
                stock.patch(`${base}/${product.id}/stock`, { preserveScroll: true });
            }}
        >
            <label className="sr-only" htmlFor={`stock-${product.id}`}>
                {t('demo.products.stock_quantity')} — {product.name}
            </label>
            <input
                id={`stock-${product.id}`}
                className="input"
                type="number"
                min="0"
                max="100000"
                value={stock.data.stock_quantity}
                aria-invalid={stock.errors.stock_quantity ? true : undefined}
                onChange={(e) => stock.setData('stock_quantity', e.target.value)}
            />
            <button type="submit" className="btn btn--outline btn--sm" disabled={stock.processing}>
                {t('common.save')}
            </button>
            {stock.errors.stock_quantity && (
                <span className="field__error" role="alert">{stock.errors.stock_quantity}</span>
            )}
        </form>
    );
}

export default function ProductsIndex({ products, filters, categories, categoryLabels }: ProductsIndexProps) {
    const { props } = usePage<SharedProps>();
    const { locale, demoEnabled } = props;
    const [q, setQ] = useState(filters.q);
    const [category, setCategory] = useState(filters.category);
    const [lowStock, setLowStock] = useState(filters.low_stock);
    const base = localePath('/demos/products', locale);

    useEffect(() => {
        setQ(filters.q);
        setCategory(filters.category);
        setLowStock(filters.low_stock);
    }, [filters.q, filters.category, filters.low_stock]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(base, { q, category, low_stock: lowStock ? 1 : '' }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        setQ('');
        setCategory('');
        setLowStock(false);
        router.get(base, {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    const removeProduct = (id: number) => {
        if (!window.confirm(t('common.confirm_delete'))) {
            return;
        }
        router.delete(`${base}/${id}`, { preserveScroll: true });
    };

    const columns: DemoColumn<ProductListItem>[] = [
        { key: 'sku', label: t('demo.products.sku'), render: (row) => <span className="num">{row.sku}</span> },
        { key: 'name', label: t('demo.products.name'), render: (row) => row.name },
        { key: 'category', label: t('demo.products.category'), render: (row) => categoryLabels[row.category] ?? row.category },
        { key: 'unit', label: t('demo.products.unit'), render: (row) => row.unit },
        { key: 'unit_price_bam', label: t('demo.products.unit_price'), numeric: true, render: (row) => formatBam(row.unit_price_bam, locale) },
        { key: 'unit_cost_bam', label: t('demo.products.unit_cost'), numeric: true, render: (row) => formatBam(row.unit_cost_bam, locale) },
        {
            key: 'stock_quantity',
            label: t('demo.products.stock_quantity'),
            numeric: true,
            render: (row) => (
                <div style={{ display: 'inline-flex', alignItems: 'center', gap: '0.5rem', flexWrap: 'wrap', justifyContent: 'flex-end' }}>
                    <span className="num">{row.stock_quantity}</span>
                    {row.is_low_stock && <Badge variant="warn">{t('demo.products.low_stock')}</Badge>}
                </div>
            ),
        },
        { key: 'reorder_level', label: t('demo.products.reorder_level'), numeric: true, render: (row) => <span className="num">{row.reorder_level}</span> },
        {
            key: 'status',
            label: t('demo.products.status'),
            render: (row) => <Badge variant={row.active ? 'success' : 'default'}>{row.active ? t('common.active') : t('common.inactive')}</Badge>,
        },
        {
            key: 'actions',
            label: t('common.actions'),
            numeric: true,
            render: (row) => (
                <div className="data-table__actions">
                    {demoEnabled && <StockAdjustForm product={row} base={base} />}
                    {demoEnabled && <Button href={`${base}/${row.id}/edit`} variant="ghost" small ariaLabel={`${t('common.edit')} ${row.name}`}><Icon name="edit" size={14} /></Button>}
                    {demoEnabled && <Button type="button" variant="danger" small onClick={() => removeProduct(row.id)} ariaLabel={`${t('common.delete')} ${row.name}`}><Icon name="trash" size={14} /></Button>}
                </div>
            ),
        },
    ];

    return (
        <>
            <SeoHead title={t('demo.titles.products')} description={t('meta.demos.description')} noindex />
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{t('demo.titles.products')}</h1>
                </div>
                {demoEnabled && (
                    <Button href={`${base}/create`} variant="primary">
                        <Icon name="plus" size={15} /> {t('demo.products.new')}
                    </Button>
                )}
            </div>

            <form className="demo-filters" onSubmit={submit} role="search" aria-label={t('common.filters')}>
                <div className="demo-filters__field">
                    <label htmlFor="products-q">{t('common.search')}</label>
                    <input
                        id="products-q"
                        className="input"
                        type="search"
                        placeholder={t('demo.products.search_placeholder')}
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                </div>
                <div className="demo-filters__field demo-filters__field--small">
                    <label htmlFor="products-category">{t('demo.products.category')}</label>
                    <select id="products-category" className="select" value={category} onChange={(e) => setCategory(e.target.value)}>
                        <option value="">{t('common.all')}</option>
                        {categories.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                    </select>
                </div>
                <label className="demo-filters__check" htmlFor="products-low-stock">
                    <input
                        id="products-low-stock"
                        type="checkbox"
                        checked={lowStock}
                        onChange={(e) => setLowStock(e.target.checked)}
                    />
                    {t('demo.products.low_stock_only')}
                </label>
                <div className="demo-filters__actions">
                    <Button type="submit" variant="primary" small><Icon name="search" size={14} /> {t('common.search')}</Button>
                    <Button type="button" variant="ghost" small onClick={resetFilters}>{t('common.reset_filters')}</Button>
                </div>
            </form>

            <p className="small muted" style={{ marginBottom: 'var(--s3)' }}>{t('demo.products.no_auto_deduct')}</p>

            <div className="table-card">
                <DemoTable
                    columns={columns}
                    rows={products.data}
                    rowKey={(row) => row.id}
                    caption={t('demo.titles.products')}
                    label={t('demo.titles.products')}
                    empty={<EmptyState title={t('common.no_results')} />}
                />
                <DemoPagination data={products} label={t('demo.titles.products')} />
            </div>
        </>
    );
}
