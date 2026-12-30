import { useEffect } from 'react';
import type { ReactNode } from 'react';
import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { setTranslations, t } from '../lib/i18n';
import { useReveal } from '../hooks/useReveal';
import { SiteHeader } from '../components/SiteHeader';
import { SiteFooter } from '../components/SiteFooter';
import { DemoBar } from '../components/DemoBar';

export function AppLayout({ children }: { children: ReactNode }) {
    const { props, url } = usePage<SharedProps>();
    setTranslations(props.t ?? {});
    useReveal();

    useEffect(() => {
        const path = (url || '/').split('?')[0];
        const isDemoSubpage = path.includes('/demos/');

        let meta = document.head.querySelector('meta[name="robots"]');
        if (isDemoSubpage) {
            if (!meta) {
                meta = document.createElement('meta');
                meta.setAttribute('name', 'robots');
                meta.setAttribute('content', 'noindex, follow');
                document.head.appendChild(meta);
            }
        } else if (meta) {
            meta.remove();
        }
    }, [url]);

    return (
        <>
            <a className="skip-link" href="#main">{t('common.skip')}</a>
            <SiteHeader />
            {props.isDemo && <DemoBar />}
            <main id="main" className={props.isDemo ? 'demo-main container' : undefined}>
                {children}
            </main>
            <SiteFooter />
        </>
    );
}
