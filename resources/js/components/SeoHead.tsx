import { Head, usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';

interface SeoHeadProps {
    title: string;
}

/**
 * Server-rendered Blade owns all meta tags (see resources/views/partials/seo.blade.php).
 * This component only keeps the document title in sync during client-side navigation.
 */
export function SeoHead({ title }: SeoHeadProps) {
    const { props } = usePage<SharedProps>();

    return (
        <Head>
            <title>{`${title} · ${props.site.name}`}</title>
        </Head>
    );
}
