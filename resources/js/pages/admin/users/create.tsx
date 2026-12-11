import { Form, Head, Link, usePage } from '@inertiajs/react';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home as adminHome } from '@/routes/admin';
import { index, show, store } from '@/routes/admin/users';

const fieldClassName =
    'h-[46px] w-full rounded-lg border border-admin-field-border bg-admin-surface px-3.5 text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus aria-[invalid=true]:border-admin-danger aria-[invalid=true]:shadow-[0_0_0_3px_var(--color-admin-danger-soft)]';

/** A labelled input with its validation error underneath. */
function Field({
    name,
    label,
    error,
    type = 'text',
    placeholder,
    optional = false,
}: {
    name: string;
    label: string;
    error?: string;
    type?: 'text' | 'email' | 'tel';
    placeholder?: string;
    optional?: boolean;
}) {
    const { t } = useTranslation();
    const id = `register-${name}`;

    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-sm font-semibold">
                {label}
                {optional && (
                    <span className="font-normal text-admin-text-muted">
                        {' '}
                        ({t('optional')})
                    </span>
                )}
            </label>
            <input
                id={id}
                name={name}
                type={type}
                autoComplete="off"
                placeholder={placeholder}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${id}-error` : undefined}
                className={fieldClassName}
            />
            {error && (
                <span
                    id={`${id}-error`}
                    className="text-[13px] text-admin-danger"
                >
                    {error}
                </span>
            )}
        </div>
    );
}

export default function RegisterMember() {
    const { t, pageTitle } = useTranslation();
    const { flash } = usePage();
    const registered = flash.registered;

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('Register member'))} />

            <div>
                <nav
                    aria-label={t('Breadcrumb')}
                    className="text-[13px] text-admin-text-muted"
                >
                    <Link href={adminHome()} className="text-admin-text-muted">
                        {t('Administration')}
                    </Link>{' '}
                    /{' '}
                    <Link href={index()} className="text-admin-text-muted">
                        {t('Users')}
                    </Link>{' '}
                    / {t('Register member')}
                </nav>
                <h1 className="mt-1 mb-1 text-[28px] font-semibold">
                    {t('Register member')}
                </h1>
                <p className="m-0 text-admin-text-muted">
                    {t('Create a library account for a new member.')}
                </p>
            </div>

            {registered && (
                <div
                    role="status"
                    className="flex max-w-[720px] flex-wrap items-start gap-3 rounded-[10px] border border-admin-success-border bg-admin-success-soft px-4 py-3.5 text-[#14532d]"
                >
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        aria-hidden="true"
                        className="mt-px shrink-0 text-admin-success"
                    >
                        <circle cx="12" cy="12" r="9" />
                        <path d="M8 12.5l2.5 2.5L16 9.5" />
                    </svg>
                    <div className="flex grow flex-col gap-1">
                        <strong className="font-semibold">
                            {t(':name is registered', {
                                name: registered.name ?? registered.email,
                            })}
                        </strong>
                        <span className="text-sm">
                            {t(
                                'Their account is pending until they complete registration. An email has been sent to :email so they can set a password.',
                                { email: registered.email },
                            )}
                        </span>
                    </div>
                    <div className="flex gap-4 text-sm font-semibold">
                        <Link
                            href={show(registered.id)}
                            className="whitespace-nowrap text-[#14532d]"
                        >
                            {t('View profile')}
                        </Link>
                        <Link
                            href={index()}
                            className="whitespace-nowrap text-[#14532d]"
                        >
                            {t('Back to users')}
                        </Link>
                    </div>
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess
                disableWhileProcessing
                noValidate
                className="max-w-[720px] overflow-hidden rounded-[10px] border border-admin-border bg-admin-surface"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="border-b border-admin-border px-6 py-[18px]">
                            <h2 className="m-0 text-[17px] font-semibold">
                                {t('Member details')}
                            </h2>
                            <p className="mt-1 mb-0 text-sm text-admin-text-muted">
                                {t(
                                    'All fields are required, except the card number.',
                                )}
                            </p>
                        </div>
                        <div className="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-5 p-6">
                            <Field
                                name="first_name"
                                label={t('First name')}
                                error={errors.first_name}
                            />
                            <Field
                                name="last_name"
                                label={t('Last name')}
                                error={errors.last_name}
                            />
                            <Field
                                name="email"
                                type="email"
                                label={t('Email address')}
                                placeholder="name@example.com"
                                error={errors.email}
                            />
                            <Field
                                name="phone"
                                type="tel"
                                label={t('Phone number')}
                                placeholder="+359 88 123 4567"
                                error={errors.phone}
                            />
                            <Field
                                name="card_number"
                                label={t('Card number')}
                                placeholder="TL-001234"
                                optional
                                error={errors.card_number}
                            />
                        </div>
                        <div className="flex flex-wrap items-center justify-end gap-3 border-t border-admin-border bg-admin-surface-sunken px-6 py-4">
                            <Link
                                href={index()}
                                className="flex h-11 items-center rounded-lg px-4 font-medium text-admin-text no-underline hover:bg-admin-neutral-soft"
                            >
                                {t('Cancel')}
                            </Link>
                            <button
                                type="submit"
                                disabled={processing}
                                className={cn(
                                    adminButtonClassNames.primary,
                                    'h-11 px-[22px] text-[15px]',
                                )}
                            >
                                {processing
                                    ? t('Registering…')
                                    : t('Register member')}
                            </button>
                        </div>
                    </>
                )}
            </Form>
        </main>
    );
}
