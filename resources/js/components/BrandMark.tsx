import { Link } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t } from '../lib/i18n';

export function BrandMark() {
    const { props } = usePage<SharedProps>();
    const { site, locale } = props;
    const monogram = site.name.replace(/[^A-Za-zČĆŽŠĐčćžšđ]/g, '').slice(0, 2).toUpperCase() || '[S]';

    return (
        <Link href={localePath('/', locale)} className="brand" aria-label={site.name}>
            <span className="brand__mark" aria-hidden="true">{monogram}</span>
            <span>
                <span className="brand__name">{site.name}</span>
                <span className="brand__sub">{t('home.hero.eyebrow').split('·')[0].trim()}</span>
            </span>
        </Link>
    );
}
