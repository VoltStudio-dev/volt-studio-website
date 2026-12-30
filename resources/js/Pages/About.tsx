import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t } from '../lib/i18n';
import { SeoHead } from '../components/SeoHead';
import { Button } from '../components/Button';
import { Icon } from '../components/Icon';

export default function About() {
    const { props } = usePage<SharedProps>();
    const { locale, site } = props;

    return (
        <>
            <SeoHead title={t('meta.about.title')} description={t('meta.about.description')} />
            <header className="page-header">
                <div className="container">
                    <p className="eyebrow page-header__eyebrow">{t('nav.about')}</p>
                    <h1>{t('about.title')}</h1>
                </div>
            </header>
            <section className="section section--tight">
                <div className="container">
                    <div className="prose-block" data-reveal>
                        <p>{t('about.p1', { name: site.person })}</p>
                        <p>{t('about.p2')}</p>
                        <p>{t('about.p3')}</p>
                    </div>
                    <p className="tooling-line">{t('about.tooling')}</p>
                    <div className="cta-actions">
                        <Button href={localePath('/demos', locale)} variant="primary">
                            {t('about.cta_demos')} <Icon name="arrow-right" />
                        </Button>
                        <Button href={localePath('/contact', locale)} variant="secondary">
                            {t('about.cta_contact')}
                        </Button>
                    </div>
                </div>
            </section>
        </>
    );
}
