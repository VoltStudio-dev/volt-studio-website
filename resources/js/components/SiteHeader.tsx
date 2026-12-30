import { useEffect, useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t } from '../lib/i18n';
import { BrandMark } from './BrandMark';
import { LocaleSwitcher } from './LocaleSwitcher';
import { Icon } from './Icon';

const links = [
    { key: 'nav.home', path: '/' },
    { key: 'nav.services', path: '/services' },
    { key: 'nav.demos', path: '/demos' },
    { key: 'nav.about', path: '/about' },
    { key: 'nav.contact', path: '/contact' },
];

export function SiteHeader() {
    const { props, url } = usePage<SharedProps>();
    const { locale } = props;
    const [menuOpen, setMenuOpen] = useState(false);
    const toggleRef = useRef<HTMLButtonElement>(null);
    const currentPath = url.split('?')[0];

    useEffect(() => {
        setMenuOpen(false);
    }, [url]);

    useEffect(() => {
        if (!menuOpen) {
            return;
        }
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setMenuOpen(false);
                toggleRef.current?.focus();
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [menuOpen]);

    return (
        <header className="site-header">
            <div className="container site-header__inner">
                <BrandMark />
                <nav className="site-nav" aria-label={t('nav.main_aria')}>
                    {links.map((item) => {
                        const href = localePath(item.path, locale);
                        const active = currentPath === href || (item.path !== '/' && currentPath.startsWith(`${href}/`));
                        return (
                            <Link
                                key={item.key}
                                href={href}
                                className="site-nav__link"
                                aria-current={active ? 'page' : undefined}
                            >
                                {t(item.key)}
                            </Link>
                        );
                    })}
                </nav>
                <div className="site-header__actions">
                    <LocaleSwitcher />
                    <button
                        ref={toggleRef}
                        type="button"
                        className="menu-toggle"
                        aria-expanded={menuOpen}
                        aria-controls="mobile-nav"
                        aria-label={menuOpen ? t('nav.close_menu') : t('nav.open_menu')}
                        onClick={() => setMenuOpen((open) => !open)}
                    >
                        <Icon name={menuOpen ? 'close' : 'menu'} size={20} />
                    </button>
                </div>
            </div>
            <nav
                id="mobile-nav"
                className={`mobile-nav${menuOpen ? ' is-open' : ''}`}
                aria-label={t('nav.main_aria')}
                hidden={!menuOpen}
            >
                <div className="container">
                    {links.map((item) => {
                        const href = localePath(item.path, locale);
                        const active = currentPath === href || (item.path !== '/' && currentPath.startsWith(`${href}/`));
                        return (
                            <Link
                                key={item.key}
                                href={href}
                                className="mobile-nav__link"
                                aria-current={active ? 'page' : undefined}
                                onClick={() => setMenuOpen(false)}
                            >
                                {t(item.key)}
                            </Link>
                        );
                    })}
                    <div style={{ paddingTop: '1rem' }}>
                        <LocaleSwitcher />
                    </div>
                </div>
            </nav>
        </header>
    );
}
