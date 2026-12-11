import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { AdminBrand } from '@/components/admin/admin-brand';
import { LanguageSwitcher } from '@/components/library/language-switcher';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/admin/login';

const fieldClassName =
    'h-[46px] w-full rounded-lg border border-admin-field-border bg-admin-surface-sunken px-3.5 text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus';

export default function AdminLogin() {
    const { t, pageTitle } = useTranslation();
    const [isPasswordVisible, setIsPasswordVisible] = useState(false);

    return (
        <>
            <Head title={pageTitle(t('Administrator sign in'))} />
            <div className="relative flex min-h-screen flex-col items-center justify-center gap-7 bg-admin-sidebar bg-[radial-gradient(circle_at_1px_1px,rgba(125,179,240,0.12)_1px,transparent_0)] bg-size-[28px_28px] px-6 py-12 font-admin text-[15px] text-admin-text scheme-light">
                <LanguageSwitcher
                    tone="admin"
                    className="absolute top-4 right-4"
                />
                <AdminBrand size="large" />

                <main className="flex w-full max-w-[420px] flex-col gap-[22px] rounded-[14px] border border-admin-sidebar-active bg-admin-surface px-[22px] pt-7 pb-6 shadow-[0_24px_60px_rgba(4,10,20,0.45)] sm:px-9 sm:pt-9 sm:pb-8">
                    <div className="flex flex-col gap-2">
                        <span className="flex items-center gap-1.5 self-start rounded-full bg-admin-primary-soft px-2.5 py-1 text-xs font-semibold text-admin-primary-hover">
                            <LockIcon />
                            {t('Staff only')}
                        </span>
                        <h1 className="m-0 text-[26px] leading-[1.2] font-semibold">
                            {t('Administrator sign in')}
                        </h1>
                        <p className="m-0 leading-normal text-admin-text-muted">
                            {t(
                                'Use your library staff account to manage members, books and reservations.',
                            )}
                        </p>
                    </div>

                    <Form
                        {...store.form()}
                        resetOnError={['password']}
                        noValidate
                        className="flex flex-col gap-[18px]"
                    >
                        {({ errors, processing }) => {
                            const errorMessages = [
                                ...new Set(
                                    [errors.email, errors.password].filter(
                                        (message): message is string =>
                                            Boolean(message),
                                    ),
                                ),
                            ];

                            return (
                                <>
                                    {errorMessages.length > 0 && (
                                        <div
                                            role="alert"
                                            className="flex items-start gap-2.5 rounded-lg border border-admin-danger-border bg-admin-danger-soft px-3.5 py-3 text-sm leading-[1.4] text-admin-danger"
                                        >
                                            <AlertIcon />
                                            <div>
                                                {errorMessages.map(
                                                    (message) => (
                                                        <p
                                                            key={message}
                                                            className="m-0"
                                                        >
                                                            {message}
                                                        </p>
                                                    ),
                                                )}
                                            </div>
                                        </div>
                                    )}

                                    <div className="flex flex-col gap-1.5">
                                        <label
                                            htmlFor="admin-email"
                                            className="text-sm font-semibold"
                                        >
                                            {t('Email address')}
                                        </label>
                                        <input
                                            id="admin-email"
                                            name="email"
                                            type="email"
                                            autoComplete="username"
                                            placeholder="name@library.example"
                                            required
                                            autoFocus
                                            aria-invalid={Boolean(errors.email)}
                                            className={fieldClassName}
                                        />
                                    </div>

                                    <div className="flex flex-col gap-1.5">
                                        <label
                                            htmlFor="admin-password"
                                            className="text-sm font-semibold"
                                        >
                                            {t('Password')}
                                        </label>
                                        <div className="relative">
                                            <input
                                                id="admin-password"
                                                name="password"
                                                type={
                                                    isPasswordVisible
                                                        ? 'text'
                                                        : 'password'
                                                }
                                                autoComplete="current-password"
                                                required
                                                aria-invalid={Boolean(
                                                    errors.password,
                                                )}
                                                className={`${fieldClassName} pr-24`}
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setIsPasswordVisible(
                                                        (isVisible) =>
                                                            !isVisible,
                                                    )
                                                }
                                                aria-label={
                                                    isPasswordVisible
                                                        ? t('Hide password')
                                                        : t('Show password')
                                                }
                                                className="absolute top-px right-0.5 h-11 cursor-pointer rounded-lg border-0 bg-transparent px-3 text-sm font-semibold text-admin-primary hover:text-admin-primary-hover"
                                            >
                                                {isPasswordVisible
                                                    ? t('Hide')
                                                    : t('Show')}
                                            </button>
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="mt-1 h-12 cursor-pointer rounded-lg border-0 bg-admin-primary text-base font-semibold text-white hover:bg-admin-primary-hover focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus disabled:cursor-wait"
                                    >
                                        {processing
                                            ? t('Signing in…')
                                            : t('Sign in')}
                                    </button>
                                </>
                            );
                        }}
                    </Form>
                </main>

                <p className="m-0 max-w-[420px] text-center text-[13px] leading-normal text-admin-sidebar-muted">
                    {t(
                        'Access is limited to library staff. Accounts are created by an administrator.',
                    )}
                </p>
            </div>
        </>
    );
}

function LockIcon() {
    return (
        <svg
            width="14"
            height="14"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <rect x="4" y="11" width="16" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
        </svg>
    );
}

function AlertIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            aria-hidden="true"
            className="mt-px shrink-0"
        >
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v5" />
            <path d="M12 16.5v.01" />
        </svg>
    );
}
