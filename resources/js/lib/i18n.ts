import type { Locale } from '../types';

let currentTranslations: Record<string, unknown> = {};

export function setTranslations(translations: Record<string, unknown>): void {
    currentTranslations = translations;
}

function lookup(source: unknown, path: string): unknown {
    return path.split('.').reduce<unknown>((current, segment) => {
        if (current && typeof current === 'object' && segment in current) {
            return (current as Record<string, unknown>)[segment];
        }
        return undefined;
    }, source);
}

export function t(path: string, replacements: Record<string, string | number> = {}): string {
    const value = lookup(currentTranslations, path);
    if (typeof value !== 'string') {
        return path;
    }

    return Object.entries(replacements).reduce(
        (text, [key, replacement]) => text.replaceAll(`:${key}`, String(replacement)),
        value,
    );
}

export function tr(path: string): Record<string, unknown> | unknown[] {
    const value = lookup(currentTranslations, path);
    return value && typeof value === 'object' ? (value as Record<string, unknown> | unknown[]) : {};
}

export function localePath(path: string, locale: Locale): string {
    if (locale === 'bs') {
        return path;
    }
    return path === '/' ? '/en' : `/en${path.startsWith('/') ? path : `/${path}`}`;
}

export function pathForLocale(currentUrl: string, targetLocale: Locale): string {
    const [rawPath = '/', query = ''] = currentUrl.split('?');
    const suffix = query ? `?${query}` : '';
    const path = rawPath.startsWith('/') ? rawPath : `/${rawPath}`;
    const stripped = path === '/en' ? '/' : path.replace(/^\/en(?=\/|$)/, '');

    return `${localePath(stripped || '/', targetLocale)}${suffix}`;
}
