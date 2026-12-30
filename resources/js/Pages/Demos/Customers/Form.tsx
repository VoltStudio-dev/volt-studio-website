import { Link, useForm, usePage } from '@inertiajs/react';
import type { CustomerDetail, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { SeoHead } from '../../../components/SeoHead';
import { Field } from '../../../components/Field';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';

interface CustomerFormData {
    name: string;
    city: string;
    address: string;
    contact_person: string;
    email: string;
    phone: string;
}

export default function CustomersForm({ customer }: { customer: CustomerDetail | null }) {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const base = localePath('/demos/customers', locale);
    const isEdit = customer !== null;

    const form = useForm<CustomerFormData>({
        name: customer?.name ?? '',
        city: customer?.city ?? '',
        address: customer?.address ?? '',
        contact_person: customer?.contact_person ?? '',
        email: customer?.email ?? '',
        phone: customer?.phone ?? '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: false, onSuccess: () => form.resetAndClearErrors() };
        if (isEdit) {
            form.put(`${base}/${customer.id}`, options);
        } else {
            form.post(base, options);
        }
    };

    return (
        <>
            <SeoHead
                title={isEdit ? t('demo.titles.edit_customer') : t('demo.titles.new_customer')}
                description={t('meta.demos.description')}
                noindex
            />
            <div className="demo-crumb">
                <Link href={base}>{t('demo.titles.customers')}</Link>
                <span>/</span>
                <span>{isEdit ? t('demo.titles.edit_customer') : t('demo.titles.new_customer')}</span>
            </div>
            <Flash />
            <div className="demo-head">
                <h1>{isEdit ? t('demo.titles.edit_customer') : t('demo.titles.new_customer')}</h1>
            </div>

            <form className="demo-form" onSubmit={submit} noValidate>
                <section className="demo-form__section">
                    <div className="form-grid">
                        <Field id="customer-name" label={t('demo.customers.name')} error={form.errors.name}>
                            <input className="input" type="text" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </Field>
                        <Field id="customer-city" label={t('demo.customers.city')} error={form.errors.city}>
                            <input className="input" type="text" value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} />
                        </Field>
                        <Field id="customer-address" label={t('demo.customers.address')} error={form.errors.address}>
                            <input className="input" type="text" value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} />
                        </Field>
                        <Field id="customer-person" label={t('demo.customers.contact_person')} error={form.errors.contact_person}>
                            <input className="input" type="text" value={form.data.contact_person} onChange={(e) => form.setData('contact_person', e.target.value)} />
                        </Field>
                        <Field id="customer-email" label={t('demo.customers.email')} error={form.errors.email}>
                            <input className="input" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                        </Field>
                        <Field id="customer-phone" label={t('demo.customers.phone')} error={form.errors.phone}>
                            <input className="input" type="tel" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                        </Field>
                    </div>
                </section>
                <div className="demo-form__actions">
                    <Button type="submit" variant="primary" disabled={form.processing}>{t('common.save')}</Button>
                    <Button href={isEdit ? `${base}/${customer.id}` : base} variant="outline">{t('common.cancel')}</Button>
                </div>
            </form>
        </>
    );
}
