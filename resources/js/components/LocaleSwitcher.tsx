import { Link, usePage } from '@inertiajs/react';
import type { MouseEvent } from 'react';
import type { SharedProps } from '../types';
import { pathForLocale, t } from '../lib/i18n';

export function LocaleSwitcher() {
    const { props, url } = usePage<SharedProps>();
    const { locale } = props;
    const bsPath = pathForLocale(url, 'bs');
    const enPath = pathForLocale(url, 'en');

    const stayOnCurrentLocale = (event: MouseEvent<Element>, targetPath: string): void => {
        if (targetPath === url) {
            event.preventDefault();
        }
    };

    return (
        <div className="locale-switcher" role="group" aria-label={t('nav.language')}>
            <Link
                href={bsPath}
                className="locale-switcher__item"
                aria-current={locale === 'bs' ? 'true' : undefined}
                hrefLang="bs"
                lang="bs"
                preserveScroll
                preserveState={false}
                onClick={(event) => stayOnCurrentLocale(event, bsPath)}
            >
                SR
            </Link>
            <Link
                href={enPath}
                className="locale-switcher__item"
                aria-current={locale === 'en' ? 'true' : undefined}
                hrefLang="en"
                lang="en"
                preserveScroll
                preserveState={false}
                onClick={(event) => stayOnCurrentLocale(event, enPath)}
            >
                EN
            </Link>
        </div>
    );
}
