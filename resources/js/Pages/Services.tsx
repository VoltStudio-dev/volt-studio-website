import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t, tr } from '../lib/i18n';
import { SeoHead } from '../components/SeoHead';
import { Button } from '../components/Button';
import { Icon } from '../components/Icon';

export default function Services() {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const items = tr('services.items') as Array<{ title: string; body: string; examples: string[] }>;

    return (
        <>
            <SeoHead title={t('meta.services.title')} description={t('meta.services.description')} />
            <header className="page-header">
                <div className="container">
                    <p className="eyebrow page-header__eyebrow">{t('nav.services')}</p>
                    <h1>{t('services.title')}</h1>
                    <p className="lead page-header__lead">{t('services.intro')}</p>
                </div>
            </header>
            <section className="section section--tight" aria-label={t('services.title')}>
                <div className="container">
                    <div className="editorial-grid">
                        {items.map((item, index) => (
                            <article className="service-item" key={item.title} data-reveal style={{ '--reveal-delay': `${(index % 2) * 60}ms` } as React.CSSProperties}>
                                <span className="service-item__index">{String(index + 1).padStart(2, '0')}</span>
                                <h2>{item.title}</h2>
                                <p>{item.body}</p>
                                <ul className="service-item__examples">
                                    {item.examples.map((example) => <li key={example}>{example}</li>)}
                                </ul>
                            </article>
                        ))}
                    </div>
                    <p className="engagement-note" data-reveal>{t('services.note')}</p>
                    <div className="cta-actions">
                        <Button href={localePath('/demos', locale)} variant="primary">
                            {t('services.cta_demos')} <Icon name="arrow-right" />
                        </Button>
                        <Button href={localePath('/contact', locale)} variant="secondary">
                            {t('services.cta_contact')}
                        </Button>
                    </div>
                </div>
            </section>
        </>
    );
}
