import type { Locale } from '../types';

export function formatBam(amount: number, locale: Locale = 'bs'): string {
    const formatted = new Intl.NumberFormat(locale === 'bs' ? 'bs-BA' : 'en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount);
    return `${formatted} KM`;
}

export function formatDate(value: string | null | undefined, locale: Locale = 'bs'): string {
    if (!value) {
        return '—';
    }
    const date = new Date(value.length === 10 ? `${value}T12:00:00` : value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }
    return new Intl.DateTimeFormat(locale === 'bs' ? 'bs-BA' : 'en-GB', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);
}

export function monthLabel(month: string, locale: Locale = 'bs'): string {
    const date = new Date(`${month}-01T12:00:00`);
    if (Number.isNaN(date.getTime())) {
        return month;
    }
    return new Intl.DateTimeFormat(locale === 'bs' ? 'bs-BA' : 'en-GB', {
        month: 'short',
    }).format(date);
}
