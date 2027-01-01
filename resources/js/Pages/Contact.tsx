import { Link, useForm, usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';
import { localePath, t } from '../lib/i18n';
import { SeoHead } from '../components/SeoHead';
import { Field } from '../components/Field';
import { Button } from '../components/Button';
import { Flash } from '../components/Flash';
import { Icon } from '../components/Icon';

interface ContactFormData {
    name: string;
    email: string;
    phone: string;
    company: string;
    message: string;
    locale: string;
    website: string;
    formed_at: number;
}

interface ContactProps {
    formedAt: number;
}

export default function Contact({ formedAt }: ContactProps) {
    const { props } = usePage<SharedProps>();
    const { locale, site } = props;

    const form = useForm<ContactFormData>({
        name: '',
        email: '',
        phone: '',
        company: '',
        message: '',
        locale,
        website: '',
        formed_at: formedAt,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        // transform is applied at submit time, so every request carries the current
        // locale and the server-issued render timestamp even after a previous submit
        // reset the form data. The timestamp comes from the server clock, so client
        // clock skew cannot trip the spam guard; after a submit the redirect back to
        // the form refreshes the prop with a new server timestamp.
        form.transform((data) => ({ ...data, locale, formed_at: formedAt }));
        form.post(localePath('/contact', locale), {
            preserveScroll: true,
            onSuccess: () => {
                form.resetAndClearErrors();
            },
        });
    };

    const tooFastError = form.errors.message === t('contact.too_fast');

    return (
        <>
            <SeoHead title={t('meta.contact.title')} />
            <header className="page-header">
                <div className="container">
                    <p className="eyebrow page-header__eyebrow">{t('nav.contact')}</p>
                    <h1>{t('contact.title')}</h1>
                    <p className="lead page-header__lead">{t('contact.lead')}</p>
                    <p className="small muted">{t('contact.response_promise')}</p>
                </div>
            </header>
            <section className="section section--tight">
                <div className="container contact-layout">
                    <div>
                        <Flash />
                        {tooFastError && (
                            <div className="error-summary" role="alert" aria-live="polite" style={{ marginBottom: 'var(--s3)' }}>
                                {t('contact.too_fast')}
                            </div>
                        )}
                        <form className="form-stack" onSubmit={submit} noValidate>
                            <fieldset style={{ border: 0, padding: 0, margin: 0 }}>
                                <legend className="sr-only">{t('contact.form.legend')}</legend>
                                <div className="form-grid">
                                    <Field id="contact-name" label={t('contact.form.name')} error={form.errors.name}>
                                        <input
                                            className="input"
                                            type="text"
                                            autoComplete="name"
                                            value={form.data.name}
                                            onChange={(e) => form.setData('name', e.target.value)}
                                        />
                                    </Field>
                                    <Field id="contact-email" label={t('contact.form.email')} error={form.errors.email}>
                                        <input
                                            className="input"
                                            type="email"
                                            autoComplete="email"
                                            value={form.data.email}
                                            onChange={(e) => form.setData('email', e.target.value)}
                                        />
                                    </Field>
                                    <Field id="contact-phone" label={t('contact.form.phone')} error={form.errors.phone}>
                                        <input
                                            className="input"
                                            type="tel"
                                            autoComplete="tel"
                                            value={form.data.phone}
                                            onChange={(e) => form.setData('phone', e.target.value)}
                                        />
                                    </Field>
                                    <Field id="contact-company" label={t('contact.form.company')} error={form.errors.company}>
                                        <input
                                            className="input"
                                            type="text"
                                            autoComplete="organization"
                                            value={form.data.company}
                                            onChange={(e) => form.setData('company', e.target.value)}
                                        />
                                    </Field>
                                </div>
                                <div style={{ marginTop: 'var(--s3)' }}>
                                    <Field id="contact-message" label={t('contact.form.message')} error={form.errors.message}>
                                        <textarea
                                            className="textarea"
                                            value={form.data.message}
                                            onChange={(e) => form.setData('message', e.target.value)}
                                        />
                                    </Field>
                                </div>
                                <div className="honeypot" aria-hidden="true">
                                    <label htmlFor="contact-website">{t('contact.form.website')}</label>
                                    <input
                                        id="contact-website"
                                        type="text"
                                        name="website"
                                        tabIndex={-1}
                                        autoComplete="off"
                                        value={form.data.website}
                                        onChange={(e) => form.setData('website', e.target.value)}
                                    />
                                </div>
                                <input type="hidden" name="formed_at" value={formedAt} />
                                <input type="hidden" name="locale" value={locale} />
                            </fieldset>
                            <div>
                                <Button type="submit" variant="primary" disabled={form.processing}>
                                    {t('contact.form.submit')} <Icon name="arrow-right" />
                                </Button>
                            </div>
                            <p className="small muted" style={{ maxWidth: '58ch' }}>
                                {t('contact.privacy')}{' '}
                                <Link href={localePath('/privacy', locale)} className="text-link">{t('nav.privacy')}</Link>
                            </p>
                        </form>
                    </div>

                    <aside className="card">
                        <h3 style={{ marginBottom: 'var(--s2)' }}>{t('contact.direct.title')}</h3>
                        <div className="detail-list">
                            <div className="detail-list__item">
                                <span className="detail-list__label">{t('contact.direct.email_label')}</span>
                                <a href={`mailto:${site.email}`} className="detail-list__value num text-link">{site.email}</a>
                            </div>
                            <div className="detail-list__item">
                                <span className="detail-list__label">{t('contact.direct.phone_label')}</span>
                                <a href={`tel:${site.phone_href}`} className="detail-list__value num text-link">{site.phone}</a>
                            </div>
                            <div className="detail-list__item">
                                <span className="detail-list__label">{t('contact.direct.location_label')}</span>
                                <span className="detail-list__value">{site.city}, {site.country}</span>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>
        </>
    );
}
