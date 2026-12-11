import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { BookIcon } from '@/components/library/book-icon';
import { LanguageSwitcher } from '@/components/library/language-switcher';
import { useTranslation } from '@/hooks/use-translation';
import { home } from '@/routes';
import { store } from '@/routes/login';

const fieldClassName =
    'h-[50px] w-full rounded-[10px] border border-field-border bg-paper px-4 text-base text-ink focus:border-terracotta focus:outline-3 focus:outline-offset-1 focus:outline-apricot';

export default function Login() {
    const { name, library } = usePage().props;
    const libraryPhone = library.phone;
    const { t, pageTitle } = useTranslation();
    const [isPasswordVisible, setIsPasswordVisible] = useState(false);

    return (
        <>
            <Head title={pageTitle(t('Sign in'))} />
            <div className="flex min-h-screen flex-wrap bg-cream font-sans text-ink scheme-light">
                <section className="flex flex-[1_1_520px] flex-col justify-between gap-10 bg-rust px-6 py-8 text-cream sm:px-14 sm:py-12">
                    <Link
                        href={home()}
                        className="flex items-center gap-3 font-serif text-[22px] font-semibold text-cream no-underline hover:text-cream"
                    >
                        <BookIcon />
                        {t(name)}
                    </Link>
                    <ShelfIllustration />
                    <div className="flex max-w-[460px] flex-col gap-3.5">
                        <p className="m-0 font-serif text-[32px] leading-[1.12] font-semibold sm:text-[40px]">
                            {t('Your next chapter is waiting.')}
                        </p>
                        <p className="m-0 text-lg leading-normal text-sand">
                            {t(
                                'Browse the catalogue, reserve a book online and pick it up at the front desk.',
                            )}
                        </p>
                    </div>
                </section>

                <main className="relative flex flex-[1_1_480px] items-center justify-center px-8 pt-20 pb-12">
                    <LanguageSwitcher className="absolute top-4 right-4" />
                    <Form
                        {...store.form()}
                        resetOnError={['password']}
                        noValidate
                        className="flex w-full max-w-[420px] flex-col gap-[22px]"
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
                                    <div className="flex flex-col gap-2">
                                        <h1 className="m-0 font-serif text-[40px] leading-[1.1] font-semibold">
                                            {t('Welcome back')}
                                        </h1>
                                        <p className="m-0 text-[17px] text-ink-muted">
                                            {t(
                                                'Sign in with your library account.',
                                            )}
                                        </p>
                                    </div>

                                    {errorMessages.length > 0 && (
                                        <div
                                            role="alert"
                                            className="rounded-[10px] border border-error-border bg-error-bg px-3.5 py-3 text-[15px] text-error-text"
                                        >
                                            {errorMessages.map((message) => (
                                                <p
                                                    key={message}
                                                    className="m-0"
                                                >
                                                    {message}
                                                </p>
                                            ))}
                                        </div>
                                    )}

                                    <div className="flex flex-col gap-2">
                                        <label
                                            htmlFor="email"
                                            className="text-[15px] font-semibold"
                                        >
                                            {t('Email address')}
                                        </label>
                                        <input
                                            id="email"
                                            name="email"
                                            type="email"
                                            autoComplete="email"
                                            placeholder="you@example.com"
                                            required
                                            autoFocus
                                            aria-invalid={Boolean(errors.email)}
                                            className={fieldClassName}
                                        />
                                    </div>

                                    <div className="flex flex-col gap-2">
                                        <label
                                            htmlFor="password"
                                            className="text-[15px] font-semibold"
                                        >
                                            {t('Password')}
                                        </label>
                                        <div className="relative">
                                            <input
                                                id="password"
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
                                                className="absolute top-[3px] right-1 h-11 cursor-pointer rounded-lg border-0 bg-transparent px-3 text-[15px] font-semibold text-terracotta hover:text-terracotta-dark"
                                            >
                                                {isPasswordVisible
                                                    ? t('Hide')
                                                    : t('Show')}
                                            </button>
                                        </div>
                                    </div>

                                    <label className="flex min-h-11 items-center gap-2.5">
                                        <input
                                            type="checkbox"
                                            name="remember"
                                            className="m-0 size-5 accent-terracotta"
                                        />
                                        {t('Keep me signed in on this device')}
                                    </label>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="h-[52px] cursor-pointer rounded-[10px] border-0 bg-terracotta text-[17px] font-semibold text-white hover:bg-terracotta-dark disabled:cursor-wait"
                                    >
                                        {processing
                                            ? t('Signing you in…')
                                            : t('Sign in')}
                                    </button>

                                    <div className="h-px bg-line" />

                                    <p className="m-0 text-center text-ink-muted">
                                        {t(
                                            "Don't have an account yet? Visit the library and we'll issue you a card.",
                                        )}
                                    </p>
                                    <p className="m-0 text-center text-sm text-ink-muted">
                                        {libraryPhone
                                            ? t(
                                                  'Need help? Ask at the front desk or call :phone.',
                                                  { phone: libraryPhone },
                                              )
                                            : t(
                                                  'Need help? Ask at the front desk.',
                                              )}
                                    </p>
                                </>
                            );
                        }}
                    </Form>
                </main>
            </div>
        </>
    );
}

function ShelfIllustration() {
    return (
        <svg
            className="h-auto w-full max-w-[460px] self-center"
            viewBox="0 0 440 260"
            aria-hidden="true"
        >
            <rect x="0" y="236" width="440" height="10" rx="3" fill="#3F1F11" />
            <rect x="30" y="96" width="34" height="140" rx="3" fill="#E9B44C" />
            <rect x="38" y="116" width="18" height="3" fill="#5C2E1A" />
            <rect x="68" y="70" width="26" height="166" rx="3" fill="#C8643A" />
            <rect
                x="98"
                y="110"
                width="40"
                height="126"
                rx="3"
                fill="#F2E3C9"
            />
            <rect x="106" y="128" width="24" height="3" fill="#A4471F" />
            <rect
                x="142"
                y="84"
                width="30"
                height="152"
                rx="3"
                fill="#8FA876"
            />
            <rect
                x="190"
                y="96"
                width="30"
                height="148"
                rx="3"
                fill="#D9874F"
                transform="rotate(-12 205 236)"
            />
            <rect
                x="240"
                y="60"
                width="36"
                height="176"
                rx="3"
                fill="#F2C38B"
            />
            <rect x="248" y="80" width="20" height="3" fill="#5C2E1A" />
            <rect
                x="280"
                y="120"
                width="28"
                height="116"
                rx="3"
                fill="#A4471F"
            />
            <rect
                x="312"
                y="90"
                width="44"
                height="146"
                rx="3"
                fill="#E9B44C"
            />
            <rect x="320" y="200" width="28" height="3" fill="#5C2E1A" />
            <rect
                x="360"
                y="206"
                width="70"
                height="14"
                rx="3"
                fill="#F2E3C9"
            />
            <rect
                x="364"
                y="220"
                width="62"
                height="16"
                rx="3"
                fill="#8FA876"
            />
            <path
                d="M395 206c0-22 14-30 20-46"
                stroke="#8FA876"
                strokeWidth="3"
                fill="none"
                strokeLinecap="round"
            />
            <circle cx="416" cy="156" r="9" fill="#8FA876" />
        </svg>
    );
}
