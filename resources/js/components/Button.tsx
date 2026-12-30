import type { ReactNode } from 'react';
import { Link } from '@inertiajs/react';

type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';

interface ButtonProps {
    children: ReactNode;
    variant?: ButtonVariant;
    small?: boolean;
    href?: string;
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    onClick?: () => void;
    className?: string;
    ariaLabel?: string;
}

export function Button({
    children,
    variant = 'primary',
    small = false,
    href,
    type = 'button',
    disabled = false,
    onClick,
    className = '',
    ariaLabel,
}: ButtonProps) {
    const cls = `btn btn--${variant}${small ? ' btn--sm' : ''}${className ? ` ${className}` : ''}`;

    if (href) {
        return (
            <Link href={href} className={cls} aria-label={ariaLabel}>
                {children}
            </Link>
        );
    }

    return (
        <button type={type} className={cls} disabled={disabled} onClick={onClick} aria-label={ariaLabel}>
            {children}
        </button>
    );
}
