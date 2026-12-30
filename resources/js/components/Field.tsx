import { cloneElement, isValidElement, type ReactElement, type ReactNode } from 'react';

interface FieldProps {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    children: ReactNode;
}

export function Field({ id, label, error, hint, children }: FieldProps) {
    const describedBy = [error ? `${id}-error` : null, hint ? `${id}-hint` : null].filter(Boolean).join(' ') || undefined;
    const control = isValidElement(children)
        ? cloneElement(children as ReactElement<Record<string, unknown>>, {
              id,
              'aria-invalid': error ? true : undefined,
              'aria-describedby': describedBy,
          })
        : children;

    return (
        <div className="field">
            <label className="field__label" htmlFor={id}>{label}</label>
            {control}
            {hint && <span className="field__hint" id={`${id}-hint`}>{hint}</span>}
            {error && <span className="field__error" id={`${id}-error`} role="alert">{error}</span>}
        </div>
    );
}
