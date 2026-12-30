import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import type { CustomerListItem, Paginated, SharedProps } from '../../../types';
import { localePath, t } from '../../../lib/i18n';
import { formatBam } from '../../../lib/format';
import { SeoHead } from '../../../components/SeoHead';
import { Button } from '../../../components/Button';
import { Flash } from '../../../components/Flash';
import { EmptyState } from '../../../components/EmptyState';
import { Icon } from '../../../components/Icon';
import { DemoTable, type DemoColumn } from '../../../components/Demo/DemoTable';
import { DemoPagination } from '../../../components/Demo/DemoPagination';

interface CustomersIndexProps {
    customers: Paginated<CustomerListItem>;
    filters: { q: string };
}

export default function CustomersIndex({ customers, filters }: CustomersIndexProps) {
    const { props } = usePage<SharedProps>();
    const { locale, demoEnabled } = props;
    const [q, setQ] = useState(filters.q);
    const base = localePath('/demos/customers', locale);

    useEffect(() => {
        setQ(filters.q);
    }, [filters.q]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(base, { q }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const removeCustomer = (id: number) => {
        if (!window.confirm(t('common.confirm_delete'))) {
            return;
        }
        router.delete(`${base}/${id}`, { preserveScroll: true });
    };

    const columns: DemoColumn<CustomerListItem>[] = [
        {
            key: 'name',
            label: t('demo.customers.name'),
            render: (row) => <Link href={`${base}/${row.id}`} className="data-table__link">{row.name}</Link>,
        },
        { key: 'city', label: t('demo.customers.city'), render: (row) => row.city },
        { key: 'contact_person', label: t('demo.customers.contact_person'), render: (row) => row.contact_person ?? t('common.not_set') },
        { key: 'email', label: t('demo.customers.email'), render: (row) => <span className="num small">{row.email ?? t('common.not_set')}</span> },
        { key: 'orders_count', label: t('demo.customers.orders_count'), numeric: true, render: (row) => <span className="num">{row.orders_count}</span> },
        { key: 'total_bam', label: t('demo.customers.total_bam'), numeric: true, render: (row) => formatBam(row.total_bam, locale) },
        {
            key: 'actions',
            label: t('common.actions'),
            numeric: true,
            render: (row) => (
                <div className="data-table__actions">
                    <Button href={`${base}/${row.id}`} variant="outline" small>{t('common.show')}</Button>
                    {demoEnabled && <Button href={`${base}/${row.id}/edit`} variant="ghost" small>{t('common.edit')}</Button>}
                    {demoEnabled && <Button type="button" variant="danger" small onClick={() => removeCustomer(row.id)} ariaLabel={`${t('common.delete')} ${row.name}`}><Icon name="trash" size={14} /></Button>}
                </div>
            ),
        },
    ];

    return (
        <>
            <SeoHead title={t('demo.titles.customers')} description={t('meta.demos.description')} noindex />
            <Flash />
            <div className="demo-head">
                <div>
                    <p className="eyebrow">{t('common.demo_badge')}</p>
                    <h1>{t('demo.titles.customers')}</h1>
                </div>
                {demoEnabled && (
                    <Button href={`${base}/create`} variant="primary">
                        <Icon name="plus" size={15} /> {t('demo.customers.new')}
                    </Button>
                )}
            </div>

            <form className="demo-filters" onSubmit={submit} role="search" aria-label={t('common.filters')}>
                <div className="demo-filters__field">
                    <label htmlFor="customers-q">{t('common.search')}</label>
                    <input
                        id="customers-q"
                        className="input"
                        type="search"
                        placeholder={t('demo.customers.search_placeholder')}
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                </div>
                <div className="demo-filters__actions">
                    <Button type="submit" variant="primary" small><Icon name="search" size={14} /> {t('common.search')}</Button>
                    <Button href={base} variant="ghost" small>{t('common.reset_filters')}</Button>
                </div>
            </form>

            <div className="table-card">
                <DemoTable
                    columns={columns}
                    rows={customers.data}
                    rowKey={(row) => row.id}
                    caption={t('demo.titles.customers')}
                    label={t('demo.titles.customers')}
                    empty={<EmptyState title={t('common.no_results')} />}
                />
                <DemoPagination data={customers} label={t('demo.titles.customers')} />
            </div>
        </>
    );
}
