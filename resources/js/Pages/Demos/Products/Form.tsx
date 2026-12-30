import { Link, useForm, usePage } from '@inertiajs/react';
import type { ProductListItem, SelectOption, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { SeoHead } from '../../../components/SeoHead';
import { Field } from '../../../components/Field';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';

interface ProductFormData {
    sku: string;
    name: string;
    category: string;
    unit: string;
    unit_price_bam: string;
    unit_cost_bam: string;
    stock_quantity: string;
    reorder_level: string;
    active: boolean;
}

export default function ProductsForm({ product, categories }: { product: ProductListItem | null; categories: SelectOption[] }) {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const base = localePath('/demos/products', locale);
    const isEdit = product !== null;

    const form = useForm<ProductFormData>({
        sku: product?.sku ?? '',
        name: product?.name ?? '',
        category: product?.category ?? categories[0]?.value ?? 'electrical',
        unit: product?.unit ?? 'kom',
        unit_price_bam: product ? String(product.unit_price_bam) : '',
        unit_cost_bam: product ? String(product.unit_cost_bam) : '',
        stock_quantity: product ? String(product.stock_quantity) : '0',
        reorder_level: product ? String(product.reorder_level) : '5',
        active: product?.active ?? true,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = { onSuccess: () => form.resetAndClearErrors() };
        if (isEdit) {
            form.put(`${base}/${product.id}`, options);
        } else {
            form.post(base, options);
        }
    };

    return (
        <>
            <SeoHead
                title={isEdit ? t('demo.titles.edit_product') : t('demo.titles.new_product')}
                description={t('meta.demos.description')}
                noindex
            />
            <div className="demo-crumb">
                <Link href={base}>{t('demo.titles.products')}</Link>
                <span>/</span>
                <span>{isEdit ? t('demo.titles.edit_product') : t('demo.titles.new_product')}</span>
            </div>
            <Flash />
            <div className="demo-head">
                <h1>{isEdit ? t('demo.titles.edit_product') : t('demo.titles.new_product')}</h1>
            </div>

            <form className="demo-form" onSubmit={submit} noValidate>
                <section className="demo-form__section">
                    <div className="form-grid">
                        <Field id="product-sku" label={t('demo.products.sku')} error={form.errors.sku}>
                            <input className="input num" type="text" value={form.data.sku} onChange={(e) => form.setData('sku', e.target.value)} />
                        </Field>
                        <Field id="product-name" label={t('demo.products.name')} error={form.errors.name}>
                            <input className="input" type="text" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </Field>
                        <Field id="product-category" label={t('demo.products.category')} error={form.errors.category}>
                            <select className="select" value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                                {categories.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                            </select>
                        </Field>
                        <Field id="product-unit" label={t('demo.products.unit')} error={form.errors.unit}>
                            <input className="input" type="text" value={form.data.unit} onChange={(e) => form.setData('unit', e.target.value)} />
                        </Field>
                        <Field id="product-price" label={t('demo.products.unit_price')} error={form.errors.unit_price_bam}>
                            <input className="input num" type="number" step="0.01" min="0" max="999999" value={form.data.unit_price_bam} onChange={(e) => form.setData('unit_price_bam', e.target.value)} />
                        </Field>
                        <Field id="product-cost" label={t('demo.products.unit_cost')} error={form.errors.unit_cost_bam}>
                            <input className="input num" type="number" step="0.01" min="0" max="999999" value={form.data.unit_cost_bam} onChange={(e) => form.setData('unit_cost_bam', e.target.value)} />
                        </Field>
                        <Field id="product-stock" label={t('demo.products.stock_quantity')} error={form.errors.stock_quantity}>
                            <input className="input num" type="number" min="0" max="100000" value={form.data.stock_quantity} onChange={(e) => form.setData('stock_quantity', e.target.value)} />
                        </Field>
                        <Field id="product-reorder" label={t('demo.products.reorder_level')} error={form.errors.reorder_level}>
                            <input className="input num" type="number" min="0" max="100000" value={form.data.reorder_level} onChange={(e) => form.setData('reorder_level', e.target.value)} />
                        </Field>
                    </div>
                    <div className="demo-filters__check" style={{ marginTop: 'var(--s3)' }}>
                        <input
                            id="product-active"
                            type="checkbox"
                            checked={form.data.active}
                            onChange={(e) => form.setData('active', e.target.checked)}
                        />
                        <label htmlFor="product-active">{t('common.active')}</label>
                    </div>
                    {form.errors.active && <span className="field__error" role="alert">{form.errors.active}</span>}
                </section>
                <div className="demo-form__actions">
                    <Button type="submit" variant="primary" disabled={form.processing}>{t('common.save')}</Button>
                    <Button href={base} variant="outline">{t('common.cancel')}</Button>
                </div>
            </form>
        </>
    );
}
