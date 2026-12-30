import type { OrderStatus } from '../types';
import { t } from '../lib/i18n';

export function StatusPill({ status }: { status: OrderStatus }) {
    return (
        <span className={`status-pill status-pill--${status}`}>
            {t(`demo.statuses.${status}`)}
        </span>
    );
}
