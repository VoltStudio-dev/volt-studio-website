import type { ReactElement, SVGProps } from 'react';

export type IconName =
    | 'arrow-right'
    | 'arrow-left'
    | 'chevron-left'
    | 'chevron-right'
    | 'menu'
    | 'close'
    | 'refresh'
    | 'search'
    | 'plus'
    | 'trash'
    | 'edit'
    | 'check'
    | 'alert'
    | 'external';

const paths: Record<IconName, ReactElement> = {
    'arrow-right': <><path d="M4 12h16"/><path d="M14 6l6 6-6 6"/></>,
    'arrow-left': <><path d="M20 12H4"/><path d="M10 6l-6 6 6 6"/></>,
    'chevron-left': <path d="M15 6l-6 6 6 6"/>,
    'chevron-right': <path d="M9 6l6 6-6 6"/>,
    menu: <><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></>,
    close: <><path d="M6 6l12 12"/><path d="M18 6L6 18"/></>,
    refresh: <><path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/></>,
    search: <><circle cx="11" cy="11" r="6"/><path d="M20 20l-4.2-4.2"/></>,
    plus: <><path d="M12 5v14"/><path d="M5 12h14"/></>,
    trash: <><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/></>,
    edit: <><path d="M14 5l5 5"/><path d="M4 20l1-4L16 5l3 3L8 19l-4 1z"/></>,
    check: <path d="M5 13l4 4L19 7"/>,
    alert: <><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></>,
    external: <><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v6H4V6h6"/></>,
};

interface IconProps extends SVGProps<SVGSVGElement> {
    name: IconName;
    size?: number;
}

export function Icon({ name, size = 16, ...rest }: IconProps) {
    return (
        <svg
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.75"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            focusable="false"
            {...rest}
        >
            {paths[name]}
        </svg>
    );
}
