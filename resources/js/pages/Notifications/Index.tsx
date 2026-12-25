import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type NotificationRow = {
    id: number;
    type: string;
    title: string;
    body: string;
    read_at: string | null;
    created_at: string | null;
    task_id: number | null;
    task_title: string | null;
};

type IndexProps = {
    organization: { id: number; name: string };
    notifications: NotificationRow[];
};

export default function Index({ organization, notifications }: IndexProps) {
    const { t, statusLabel } = useI18n();

    function notificationTitle(notification: NotificationRow): string {
        if (notification.type === 'assignment') {
            return t('ui.notifications.assignment_title');
        }

        if (notification.type === 'overdue') {
            return t('ui.notifications.overdue_title');
        }

        if (notification.type === 'upcoming_deadline') {
            return t('ui.notifications.upcoming_title');
        }

        return notification.title;
    }

    function notificationBody(notification: NotificationRow): string {
        const title = notification.task_title ?? '';

        if (notification.type === 'assignment') {
            return t('ui.notifications.assignment_body', { title });
        }

        if (notification.type === 'overdue') {
            return t('ui.notifications.overdue_body', { title });
        }

        if (notification.type === 'upcoming_deadline') {
            const date = notification.body.match(/\d{4}-\d{2}-\d{2}/)?.[0] ?? '';

            return t('ui.notifications.upcoming_body', { title, date });
        }

        return notification.body;
    }

    return (
        <AppLayout>
            <Head title={t('ui.notifications.title')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            {organization.name}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.notifications.title')}</h1>
                    </div>
                    {notifications.some((notification) => !notification.read_at) ? (
                        <button
                            type="button"
                            className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700"
                            onClick={() => router.post('/notifications/read-all')}
                        >
                            {t('ui.notifications.mark_all')}
                        </button>
                    ) : null}
                </div>

                {notifications.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState
                            title={t('ui.notifications.empty')}
                            description={t('ui.notifications.empty_help')}
                        />
                    </div>
                ) : (
                    <ul className="mt-6 divide-y divide-slate-100">
                        {notifications.map((notification) => (
                            <li key={notification.id} className="flex flex-wrap items-start justify-between gap-4 py-4">
                                <div>
                                    <p className="text-sm font-semibold text-slate-900">{notificationTitle(notification)}</p>
                                    <p className="mt-1 text-sm text-slate-600">{notificationBody(notification)}</p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {statusLabel(notification.type)} · {notification.created_at}
                                        {notification.read_at
                                            ? ` · ${t('ui.status.read')}`
                                            : ` · ${t('ui.status.unread')}`}
                                    </p>
                                    {notification.task_id ? (
                                        <Link href={`/tasks/${notification.task_id}`} className="mt-2 inline-block text-sm text-teal-800">
                                            {notification.task_title ?? t('ui.notifications.open_task')}
                                        </Link>
                                    ) : null}
                                </div>
                                {!notification.read_at ? (
                                    <button
                                        type="button"
                                        className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                        onClick={() => router.post(`/notifications/${notification.id}/read`)}
                                    >
                                        {t('ui.notifications.mark_read')}
                                    </button>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </AppLayout>
    );
}
