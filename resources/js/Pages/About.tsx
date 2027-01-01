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
            <SeoHead title={t('meta.about.title')} />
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
                    {(site.linkedin_url || site.github_url) && (
                        <div style={{ marginTop: 'var(--s3)' }}>
                            <p className="eyebrow" style={{ marginBottom: 'var(--s1)' }}>{t('about.links_title')}</p>
                            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--s2)' }}>
                                {site.linkedin_url && (
                                    <a href={site.linkedin_url} className="text-link" target="_blank" rel="noopener noreferrer">
                                        LinkedIn
                                    </a>
                                )}
                                {site.github_url && (
                                    <a href={site.github_url} className="text-link" target="_blank" rel="noopener noreferrer">
                                        GitHub
                                    </a>
                                )}
                            </div>
                        </div>
                    )}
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
