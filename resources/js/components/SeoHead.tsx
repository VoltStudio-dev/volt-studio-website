import { Head, usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { pathForLocale } from '../lib/i18n';

interface SeoHeadProps {
    title: string;
    description: string;
    noindex?: boolean;
}

export function SeoHead({ title, description, noindex = false }: SeoHeadProps) {
    const { props, url } = usePage<SharedProps>();
    const { locale, site } = props;
    const fullTitle = `${title} · ${site.name}`;
    const currentPath = url.split('?')[0] || '/';
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const canonical = `${origin}${pathForLocale(currentPath, locale)}`;
    const bsUrl = `${origin}${pathForLocale(currentPath, 'bs')}`;
    const enUrl = `${origin}${pathForLocale(currentPath, 'en')}`;

    return (
        <Head>
            <title>{fullTitle}</title>
            <meta name="description" content={description} />
            <link rel="canonical" href={canonical} />
            <link rel="alternate" hrefLang="bs" href={bsUrl} />
            <link rel="alternate" hrefLang="en" href={enUrl} />
            <link rel="alternate" hrefLang="x-default" href={bsUrl} />
            <meta property="og:type" content="website" />
            <meta property="og:title" content={fullTitle} />
            <meta property="og:description" content={description} />
            <meta property="og:url" content={canonical} />
            <meta property="og:image" content={`${origin}/og-image.svg`} />
            {noindex && <meta name="robots" content="noindex, follow" />}
        </Head>
    );
}
