import { Form, Head, Link, usePage } from '@inertiajs/react';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminCard } from '@/components/admin/admin-card';
import { UserStatusPill } from '@/components/admin/user-status-pill';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { index as reservationsIndex } from '@/routes/admin/reservations';
import { index } from '@/routes/admin/users';
import { store as resendInvitation } from '@/routes/admin/users/invitation';
import type { AdminUser, UserInvitation } from '@/types';

type UserProfileProps = {
    user: AdminUser;
    /** Books-holding reservations: pending or ready for pick-up. */
    activeReservations: number;
    /** The current invitation, while registration is pending. */
    invitation: UserInvitation | null;
};

export default function UserProfile({
    user,
    activeReservations,
    invitation,
}: UserProfileProps) {
    const { t, locale, pageTitle } = useTranslation();
    const { flash } = usePage();
    const name = user.full_name ?? user.email;

    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(new Date(value))
            : '—';

    const details = [
        { label: t('Email'), value: user.email },
        { label: t('Phone'), value: user.phone ?? '—' },
        { label: t('Card number'), value: user.card_number ?? '—' },
        { label: t('Invited'), value: formatDate(user.invited_at) },
        { label: t('Registered'), value: formatDate(user.registered_at) },
        ...(user.revoked_at
            ? [{ label: t('Suspended'), value: formatDate(user.revoked_at) }]
            : []),
    ];

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head title={pageTitle(name)} />

            <div className="flex flex-col gap-3">
                <Link href={index()} className={adminButtonClassNames.link}>
                    ← {t('All users')}
                </Link>
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="m-0 text-[28px] font-semibold">{name}</h1>
                    <UserStatusPill
                        status={user.status}
                        className="px-3 py-1 text-[13px]"
                    />
                </div>
                <p className="m-0 text-admin-text-muted">
                    {user.role === 'admin' ? t('Administrator') : t('Member')}
                </p>
            </div>

            {flash.invitation_failed && (
                <div
                    role="alert"
                    className="max-w-[760px] rounded-[10px] border border-admin-danger-border bg-admin-danger-soft px-4 py-3.5 text-sm text-admin-danger"
                >
                    <strong className="block font-semibold">
                        {t('The registration email couldn’t be sent.')}
                    </strong>
                    {t(
                        'The account is saved as pending. Resend the email below once mail is working.',
                    )}
                </div>
            )}

            <div className="flex flex-wrap items-start gap-6">
                <div className="flex min-w-0 flex-[2_1_480px] flex-col gap-6">
                    <AdminCard title={t('Details')}>
                        <dl className="m-0 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 px-5 py-4 text-sm">
                            {details.map((detail) => (
                                <div key={detail.label} className="contents">
                                    <dt className="text-admin-text-muted">
                                        {detail.label}
                                    </dt>
                                    <dd className="m-0 break-all">
                                        {detail.value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </AdminCard>
                </div>

                <div className="flex min-w-0 flex-[1_1_300px] flex-col gap-6">
                    {invitation && (
                        <AdminCard title={t('Registration')}>
                            <div className="flex flex-col gap-3 px-5 py-4 text-sm">
                                <p className="m-0 text-admin-text-muted">
                                    {invitation.sent_at === null
                                        ? t('No registration link is active.')
                                        : invitation.expired
                                          ? t(
                                                'The registration link sent on :date has expired.',
                                                {
                                                    date: formatDate(
                                                        invitation.sent_at,
                                                    ),
                                                },
                                            )
                                          : t(
                                                'A registration link was created on :date and is valid for 24 hours.',
                                                {
                                                    date: formatDate(
                                                        invitation.sent_at,
                                                    ),
                                                },
                                            )}
                                </p>
                                <Form
                                    {...resendInvitation.form(user.id)}
                                    options={{ preserveScroll: true }}
                                    className="flex flex-col gap-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            {errors.user && (
                                                <p
                                                    role="alert"
                                                    className="m-0 text-admin-danger"
                                                >
                                                    {errors.user}
                                                </p>
                                            )}
                                            <button
                                                type="submit"
                                                disabled={processing}
                                                className={cn(
                                                    adminButtonClassNames.primary,
                                                    'w-full',
                                                )}
                                            >
                                                {processing
                                                    ? t('Sending…')
                                                    : t(
                                                          'Resend registration email',
                                                      )}
                                            </button>
                                        </>
                                    )}
                                </Form>
                                <p className="m-0 text-[13px] text-admin-text-muted">
                                    {t(
                                        'A new link replaces any link sent earlier.',
                                    )}
                                </p>
                            </div>
                        </AdminCard>
                    )}

                    {user.role === 'member' && (
                        <AdminCard title={t('Reservations')}>
                            <div className="flex flex-col gap-2 px-5 py-4 text-sm">
                                <p className="m-0">
                                    {activeReservations === 0
                                        ? t('No open reservations.')
                                        : activeReservations === 1
                                          ? t('1 open reservation.')
                                          : t(':count open reservations.', {
                                                count: activeReservations,
                                            })}
                                </p>
                                <Link
                                    href={reservationsIndex({
                                        query: { member: user.email },
                                    })}
                                    className={adminButtonClassNames.link}
                                >
                                    {t('View their reservations →')}
                                </Link>
                            </div>
                        </AdminCard>
                    )}
                </div>
            </div>
        </main>
    );
}
