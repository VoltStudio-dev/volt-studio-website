import { Link, usePage } from '@inertiajs/react';
import type { Paginated } from '../../types';
import { t } from '../../lib/i18n';
import { Icon } from '../Icon';

export function DemoPagination({ data, label }: { data: Paginated<unknown>; label: string }) {
    const { url } = usePage();
    const [path, query = ''] = url.split('?');
    const makeHref = (page: number): string => {
        const params = new URLSearchParams(query);
        params.set('page', String(page));
        return `${path}?${params.toString()}`;
    };

    if (data.last_page <= 1) {
        return null;
    }

    const pages: number[] = [];
    const from = Math.max(1, data.current_page - 2);
    const to = Math.min(data.last_page, from + 4);
    for (let p = from; p <= to; p++) {
        pages.push(p);
    }

    return (
        <nav className="pagination" aria-label={label}>
            <span>
                {t('common.page')} {data.current_page} {t('common.of')} {data.last_page} · {data.total} {t('common.results')}
            </span>
            <div className="pagination__links">
                {data.current_page > 1 ? (
                    <Link href={makeHref(data.current_page - 1)} className="pagination__link" preserveScroll preserveState>
                        <Icon name="chevron-left" size={14} />
                        <span className="sr-only">{t('common.previous')}</span>
                    </Link>
                ) : (
                    <span className="pagination__link" aria-disabled="true">
                        <Icon name="chevron-left" size={14} />
                    </span>
                )}
                {pages.map((page) => (
                    <Link
                        key={page}
                        href={makeHref(page)}
                        className="pagination__link"
                        aria-current={page === data.current_page ? 'page' : undefined}
                        preserveScroll
                        preserveState
                    >
                        {page}
                    </Link>
                ))}
                {data.current_page < data.last_page ? (
                    <Link href={makeHref(data.current_page + 1)} className="pagination__link" preserveScroll preserveState>
                        <Icon name="chevron-right" size={14} />
                        <span className="sr-only">{t('common.next')}</span>
                    </Link>
                ) : (
                    <span className="pagination__link" aria-disabled="true">
                        <Icon name="chevron-right" size={14} />
                    </span>
                )}
            </div>
        </nav>
    );
}
