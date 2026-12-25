import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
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
    return (
        <AppLayout>
            <Head title="Notifications" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            {organization.name}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">Notifications</h1>
                    </div>
                    {notifications.some((notification) => !notification.read_at) ? (
                        <button
                            type="button"
                            className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700"
                            onClick={() => router.post('/notifications/read-all')}
                        >
                            Mark all read
                        </button>
                    ) : null}
                </div>

                {notifications.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState
                            title="No notifications"
                            description="Assignment, upcoming deadline and overdue notices will appear here."
                        />
                    </div>
                ) : (
                    <ul className="mt-6 divide-y divide-slate-100">
                        {notifications.map((notification) => (
                            <li key={notification.id} className="flex flex-wrap items-start justify-between gap-4 py-4">
                                <div>
                                    <p className="text-sm font-semibold text-slate-900">{notification.title}</p>
                                    <p className="mt-1 text-sm text-slate-600">{notification.body}</p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {notification.type.replaceAll('_', ' ')} · {notification.created_at}
                                        {notification.read_at ? ' · Read' : ' · Unread'}
                                    </p>
                                    {notification.task_id ? (
                                        <Link href={`/tasks/${notification.task_id}`} className="mt-2 inline-block text-sm text-teal-800">
                                            {notification.task_title ?? 'Open task'}
                                        </Link>
                                    ) : null}
                                </div>
                                {!notification.read_at ? (
                                    <button
                                        type="button"
                                        className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                        onClick={() => router.post(`/notifications/${notification.id}/read`)}
                                    >
                                        Mark read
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
