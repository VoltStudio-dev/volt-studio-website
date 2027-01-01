import { Link, usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t } from '../lib/i18n';
import { BrandMark } from './BrandMark';

export function SiteFooter() {
    const { props } = usePage<SharedProps>();
    const { locale, site } = props;

    return (
        <footer className="site-footer">
            <div className="container">
                <div className="site-footer__grid">
                    <div>
                        <BrandMark />
                        <p className="small" style={{ marginTop: '1rem', maxWidth: '36ch' }}>
                            {t('footer.positioning')}
                        </p>
                    </div>
                    <div>
                        <h2 className="site-footer__title">{t('nav.main_aria')}</h2>
                        <div className="site-footer__links">
                            <Link href={localePath('/services', locale)}>{t('nav.services')}</Link>
                            <Link href={localePath('/demos', locale)}>{t('nav.demos')}</Link>
                            <Link href={localePath('/about', locale)}>{t('nav.about')}</Link>
                            <Link href={localePath('/contact', locale)}>{t('nav.contact')}</Link>
                            <Link href={localePath('/privacy', locale)}>{t('nav.privacy')}</Link>
                        </div>
                    </div>
                    <div>
                        <h2 className="site-footer__title">{t('contact.direct.title')}</h2>
                        <div className="site-footer__links">
                            <a href={`mailto:${site.email}`} className="num">{site.email}</a>
                            <a href={`tel:${site.phone_href}`} className="num">{site.phone}</a>
                            <span>{site.city}, {site.country}</span>
                        </div>
                    </div>
                </div>
                <div className="site-footer__bottom">
                    <span>© {new Date().getFullYear()} {site.name}. {t('footer.rights')}</span>
                    <span>{t('footer.disclaimer')}</span>
                </div>
            </div>
        </footer>
    );
}
