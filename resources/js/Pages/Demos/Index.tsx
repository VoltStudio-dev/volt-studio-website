import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../../types';
import { localePath, t, tr } from '../../lib/i18n';
import { SeoHead } from '../../components/SeoHead';
import { Button } from '../../components/Button';
import { Badge } from '../../components/Badge';
import { Icon } from '../../components/Icon';

interface DemosIndexProps {
    demoSummary: { orders: number; customers: number; products: number };
}

export default function DemosIndex({ demoSummary }: DemosIndexProps) {
    const { props } = usePage<SharedProps>();
    const { locale } = props;
    const cards = tr('home.demos.cards') as Record<string, { title: string; body: string; bullets: string[] }>;

    return (
        <>
            <SeoHead title={t('meta.demos.title')} description={t('meta.demos.description')} />
            <header className="page-header">
                <div className="container">
                    <p className="eyebrow page-header__eyebrow">{t('home.demos.eyebrow')}</p>
                    <h1>{t('demos_index.title')}</h1>
                    <p className="lead page-header__lead">{t('demos_index.lead')}</p>
                </div>
            </header>
            <section className="section section--tight">
                <div className="container">
                    <div className="demo-cards">
                        {(['orders', 'dashboard'] as const).map((key, index) => {
                            const card = cards[key];
                            return (
                                <article className="demo-card" key={key} data-reveal style={{ '--reveal-delay': `${index * 70}ms` } as React.CSSProperties}>
                                    <div className="demo-card__top">
                                        <Badge variant="accent">{t('common.demo_badge')}</Badge>
                                        <span className="small muted num">{key === 'orders' ? '01' : '02'}</span>
                                    </div>
                                    <h2>{card.title}</h2>
                                    <p className="small" style={{ color: 'var(--ink-soft)' }}>{card.body}</p>
                                    <ul className="demo-card__bullets">
                                        {card.bullets.map((bullet) => <li key={bullet}>{bullet}</li>)}
                                    </ul>
                                    <div className="demo-card__foot">
                                        <Button href={localePath(key === 'orders' ? '/demos/orders' : '/demos/dashboard', locale)} variant="primary">
                                            {t('common.open_demo')} <Icon name="arrow-right" />
                                        </Button>
                                    </div>
                                </article>
                            );
                        })}
                    </div>

                    <div className="card" style={{ marginTop: 'var(--s4)', display: 'flex', flexWrap: 'wrap', gap: 'var(--s3)', justifyContent: 'space-between', alignItems: 'center' }}>
                        <div>
                            <h3>{t('demos_index.disclaimer_title')}</h3>
                            <p className="small muted" style={{ marginTop: '0.4rem', maxWidth: '62ch' }}>{t('demos_index.disclaimer')}</p>
                            <p className="small muted num" style={{ marginTop: '0.75rem' }}>
                                {t('demos_index.summary_label')}: {demoSummary.orders} {t('demo.nav.orders').toLowerCase()} · {demoSummary.customers} {t('demo.nav.customers').toLowerCase()} · {demoSummary.products} {t('demo.nav.products').toLowerCase()}
                            </p>
                        </div>
                        <Button href={localePath('/contact', locale)} variant="outline">
                            {t('nav.contact')} <Icon name="arrow-right" size={15} />
                        </Button>
                    </div>
                </div>
            </section>
        </>
    );
}
