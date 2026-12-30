import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';

export function Flash() {
    const { props } = usePage<SharedProps>();
    const { success, error } = props.flash ?? {};

    return (
        <div aria-live="polite">
            {success && <div className="flash flash--success" role="status">{success}</div>}
            {error && <div className="flash flash--error" role="alert">{error}</div>}
        </div>
    );
}
