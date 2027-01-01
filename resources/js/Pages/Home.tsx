import { Link, usePage } from '@inertiajs/react';
import type { SharedProps, HomePreviewOrder } from '../types';
import { localePath, t, tr } from '../lib/i18n';
import { formatBam } from '../lib/format';
import { SeoHead } from '../components/SeoHead';
import { Button } from '../components/Button';
import { Badge } from '../components/Badge';
import { StatusPill } from '../components/StatusPill';
import { Icon } from '../components/Icon';

interface HomeProps {
    demoPreview: HomePreviewOrder[];
    previewTotalBam: number;
    services: Array<{ title: string; body: string }>;
}

export default function Home({ demoPreview, previewTotalBam, services }: HomeProps) {
    const { props } = usePage<SharedProps>();
    const { locale, site } = props;
    const demoCards = tr('home.demos.cards') as Record<string, { title: string; body: string; bullets: string[] }>;
    const steps = tr('home.process.steps') as Array<{ title: string; body: string }>;

    return (
        <>
            <SeoHead title={t('meta.home.title')} />

            <section className="hero">
                <div className="container hero__grid">
                    <div>
                        <p className="eyebrow hero__eyebrow" data-reveal>{t('home.hero.eyebrow')}</p>
                        <h1 className="hero__title" data-reveal style={{ '--reveal-delay': '60ms' } as React.CSSProperties}>
                            {t('home.hero.title')}
                        </h1>
                        <p className="lead hero__lead measure" data-reveal style={{ '--reveal-delay': '120ms' } as React.CSSProperties}>
                            {t('home.hero.lead')}
                        </p>
                        <div className="hero__cta" data-reveal style={{ '--reveal-delay': '180ms' } as React.CSSProperties}>
                            <Button href={localePath('/contact', locale)} variant="primary">
                                {t('home.hero.cta_primary')} <Icon name="arrow-right" />
                            </Button>
                            <Button href={localePath('/demos', locale)} variant="secondary">
                                {t('home.hero.cta_secondary')}
                            </Button>
                        </div>
                        <p className="small muted" data-reveal style={{ '--reveal-delay': '210ms' } as React.CSSProperties}>
                            {t('home.hero.offer_note')}
                        </p>
                        <p className="hero__meta" data-reveal style={{ '--reveal-delay': '240ms' } as React.CSSProperties}>
                            {t('home.hero.meta')}
                        </p>
                    </div>

                    <div className="preview-card" data-reveal style={{ '--reveal-delay': '140ms' } as React.CSSProperties}>
                        <div className="preview-card__head">
                            <span className="preview-card__title">{t('home.preview.title')}</span>
                            <Badge variant="accent">{t('common.demo_badge')}</Badge>
                        </div>
                        <p className="small muted" style={{ marginBottom: '0.75rem' }}>{t('home.preview.subtitle')}</p>
                        <div className="preview-card__list">
                            {demoPreview.length === 0 ? (
                                <p className="small muted" style={{ padding: '1rem 0' }}>{t('common.no_results')}</p>
                            ) : (
                                demoPreview.map((order) => (
                                    <div className="preview-card__row" key={order.id}>
                                        <span className="preview-card__num num">{order.order_number}</span>
                                        <span className="preview-card__amount num">{formatBam(order.total_bam, locale)}</span>
                                        <span className="preview-card__meta">
                                            <StatusPill status={order.status} />
                                            <span>{order.city}</span>
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>
                        <div className="preview-card__total">
                            <span>{t('home.preview.total_label')}</span>
                            <span className="num">{formatBam(previewTotalBam, locale)}</span>
                        </div>
                        <div className="preview-card__foot">
                            <p className="preview-card__disclaimer">{t('home.preview.disclaimer')}</p>
                            <Link href={localePath('/demos/orders', locale)} className="text-link">
                                {t('home.preview.open_link')} <Icon name="arrow-right" size={14} />
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <section className="section" aria-labelledby="services-heading">
                <div className="container">
                    <div className="section__head" data-reveal>
                        <p className="eyebrow">{t('home.services.eyebrow')}</p>
                        <h2 id="services-heading">{t('home.services.title')}</h2>
                        <p className="lead measure">{t('home.services.lead')}</p>
                    </div>
                    <div className="editorial-grid">
                        {services.map((service, index) => (
                            <article className="service-item" key={service.title} data-reveal style={{ '--reveal-delay': `${(index % 2) * 60}ms` } as React.CSSProperties}>
                                <span className="service-item__index">{String(index + 1).padStart(2, '0')}</span>
                                <h3>{service.title}</h3>
                                <p>{service.body}</p>
                            </article>
                        ))}
                    </div>
                    <div style={{ marginTop: 'var(--s4)' }}>
                        <Button href={localePath('/services', locale)} variant="outline">
                            {t('nav.services')} <Icon name="arrow-right" size={15} />
                        </Button>
                    </div>
                </div>
            </section>

            <section className="section section--alt" aria-labelledby="demos-heading">
                <div className="container">
                    <div className="section__head" data-reveal>
                        <p className="eyebrow">{t('home.demos.eyebrow')}</p>
                        <h2 id="demos-heading">{t('home.demos.title')}</h2>
                        <p className="lead measure">{t('home.demos.lead')}</p>
                    </div>
                    <div className="demo-cards">
                        {(['orders', 'dashboard'] as const).map((key, index) => {
                            const card = demoCards[key];
                            return (
                                <article className="demo-card" key={key} data-reveal style={{ '--reveal-delay': `${index * 80}ms` } as React.CSSProperties}>
                                    <div className="demo-card__top">
                                        <Badge variant="accent">{t('common.demo_badge')}</Badge>
                                        <span className="small muted num">{key === 'orders' ? '01' : '02'}</span>
                                    </div>
                                    <h3>{card.title}</h3>
                                    <p className="small" style={{ color: 'var(--ink-soft)' }}>{card.body}</p>
                                    <ul className="demo-card__bullets">
                                        {card.bullets.map((bullet) => <li key={bullet}>{bullet}</li>)}
                                    </ul>
                                    <div className="demo-card__foot">
                                        <Button href={localePath(key === 'orders' ? '/demos/orders' : '/demos/dashboard', locale)} variant="outline">
                                            {t('common.open_demo')} <Icon name="arrow-right" size={15} />
                                        </Button>
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                </div>
            </section>

            <section className="section" aria-labelledby="process-heading">
                <div className="container">
                    <div className="section__head" data-reveal>
                        <p className="eyebrow">{t('home.process.eyebrow')}</p>
                        <h2 id="process-heading">{t('home.process.title')}</h2>
                    </div>
                    <div className="steps-grid">
                        {steps.map((step, index) => (
                            <div className="step" key={step.title} data-reveal style={{ '--reveal-delay': `${index * 70}ms` } as React.CSSProperties}>
                                <p className="step__num">{String(index + 1).padStart(2, '0')}</p>
                                <h3>{step.title}</h3>
                                <p>{step.body}</p>
                            </div>
                        ))}
                    </div>
                    <p className="engagement-note" data-reveal>{t('home.process.engagement')}</p>
                </div>
            </section>

            <section className="section section--tight" aria-labelledby="about-heading">
                <div className="container">
                    <p className="eyebrow" style={{ marginBottom: 'var(--s1)' }}>{t('home.about.eyebrow')}</p>
                    <h2 id="about-heading" style={{ marginBottom: 'var(--s3)' }}>{t('home.about.title')}</h2>
                    <p className="lead measure" style={{ marginBottom: 'var(--s3)' }}>{t('home.about.lead')}</p>
                    <Button href={localePath('/about', locale)} variant="ghost">
                        {t('nav.about')} <Icon name="arrow-right" size={15} />
                    </Button>
                </div>
            </section>

            <section className="section contact-band" aria-labelledby="contact-heading">
                <div className="container">
                    <div className="contact-band__grid">
                        <div>
                            <p className="eyebrow">{t('home.contact.eyebrow')}</p>
                            <h2 id="contact-heading" style={{ marginTop: 'var(--s1)' }}>{t('home.contact.title')}</h2>
                            <p className="lead contact-band__lead measure">{t('home.contact.lead')}</p>
                            <Button href={localePath('/contact', locale)} variant="primary">
                                {t('home.contact.button')} <Icon name="arrow-right" />
                            </Button>
                        </div>
                        <div className="contact-band__direct">
                            <span className="eyebrow">{t('contact.direct.title')}</span>
                            <a href={`mailto:${site.email}`} className="num">{site.email}</a>
                            <a href={`tel:${site.phone_href}`} className="num">{site.phone}</a>
                            <span>{site.city}, {site.country}</span>
                        </div>
                    </div>
                </div>
            </section>
        </>
    );
}
