import { Link, useForm, usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t } from '../lib/i18n';
import { Icon } from './Icon';

const demoLinks = [
    { key: 'demo.nav.dashboard', path: '/demos/dashboard' },
    { key: 'demo.nav.orders', path: '/demos/orders' },
    { key: 'demo.nav.customers', path: '/demos/customers' },
    { key: 'demo.nav.products', path: '/demos/products' },
    { key: 'demo.nav.reports', path: '/demos/reports' },
];

export function DemoBar() {
    const { props, url } = usePage<SharedProps>();
    const { locale, demoEnabled, demoResetEnabled } = props;
    const reset = useForm({});
    const currentPath = url.split('?')[0];

    const submitReset = () => {
        if (!window.confirm(t('common.confirm_reset'))) {
            return;
        }
        reset.post(localePath('/demos/reset', locale), { preserveScroll: true });
    };

    return (
        <aside className="demo-bar" aria-label={t('common.demo_badge')}>
            <div className="container">
                <div className="demo-bar__top">
                    <span className="demo-bar__pill">{t('common.demo_badge')}</span>
                    <span>{t('common.demo_banner')}</span>
                </div>
                <nav className="demo-bar__subnav" aria-label={t('demo.subnav')}>
                    {demoLinks.map((item) => {
                        const href = localePath(item.path, locale);
                        const active = currentPath === href || currentPath.startsWith(`${href}/`);
                        return (
                            <Link
                                key={item.key}
                                href={href}
                                className="demo-bar__link"
                                aria-current={active ? 'page' : undefined}
                            >
                                {t(item.key)}
                            </Link>
                        );
                    })}
                    <span className="demo-bar__spacer" />
                    <Link href={localePath('/', locale)} className="demo-bar__link">
                        <Icon name="arrow-left" size={14} /> {t('common.back_to_site')}
                    </Link>
                    {demoEnabled && demoResetEnabled && (
                        <button
                            type="button"
                            className="demo-bar__reset"
                            onClick={submitReset}
                            disabled={reset.processing}
                        >
                            <Icon name="refresh" size={14} /> {t('common.reset_demo')}
                        </button>
                    )}
                </nav>
            </div>
        </aside>
    );
}
