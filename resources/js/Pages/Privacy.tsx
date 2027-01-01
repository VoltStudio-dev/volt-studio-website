import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { t } from '../lib/i18n';
import { SeoHead } from '../components/SeoHead';

export default function Privacy() {
    const { props } = usePage<SharedProps>();
    const { site } = props;

    return (
        <>
            <SeoHead title={t('meta.privacy.title')} />
            <header className="page-header">
                <div className="container">
                    <p className="eyebrow page-header__eyebrow">{t('nav.privacy')}</p>
                    <h1>{t('privacy.title')}</h1>
                    <p className="lead page-header__lead">{t('privacy.lead')}</p>
                </div>
            </header>
            <section className="section section--tight">
                <div className="container">
                    <div className="prose-block" data-reveal>
                        <p>{t('privacy.p1')}</p>
                        <p>{t('privacy.p2')}</p>
                        <p>{t('privacy.p3')}</p>
                        <p>{t('privacy.p4')}</p>
                        <p>{t('privacy.p5', { email: site.email })}</p>
                    </div>
                </div>
            </section>
        </>
    );
}
