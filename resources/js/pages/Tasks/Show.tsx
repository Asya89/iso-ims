import { Head, Link, router } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: { id: number; name: string };
    task: {
        id: number;
        title: string;
        description: string | null;
        priority: string;
        status: string;
        stored_status: string;
        start_date: string | null;
        due_date: string | null;
        completed_at: string | null;
        responsible_user: string | null;
        created_by: string | null;
        standard: { id: number; code: string; name: string } | null;
        is_recurring: boolean;
        recurrence_frequency: string | null;
        recurrence_interval: number;
        recurrence_ends_on: string | null;
        parent: { id: number; title: string } | null;
        document: { id: number; code: string; title: string } | null;
        register_record: { id: number; label: string; href: string } | null;
    };
    can: {
        update: boolean;
        complete: boolean;
        cancel: boolean;
    };
};

export default function Show({ organization, task, can }: ShowProps) {
    const { t, statusLabel } = useI18n();
    const empty = t('ui.common.not_set');

    function frequencyLabel(value: string | null): string {
        if (!value) {
            return empty;
        }

        const key = `ui.tasks.${value}`;
        const translated = t(key);

        return translated === key ? value : translated;
    }

    const recurrence = task.is_recurring
        ? `${t('ui.tasks.every', {
              interval: task.recurrence_interval,
              frequency: frequencyLabel(task.recurrence_frequency),
          })}${task.recurrence_ends_on ? ` ${t('ui.tasks.until', { date: task.recurrence_ends_on })}` : ''}`
        : t('ui.tasks.does_not_repeat');

    return (
        <AppLayout>
            <Head title={task.title} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-3xl font-semibold text-slate-900">{task.title}</h1>
                        <p className="mt-2 text-sm text-slate-600">
                            {task.standard?.name} · {statusLabel(task.priority)} · {statusLabel(task.status)}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {can.update ? (
                            <Link
                                href={`/tasks/${task.id}/edit`}
                                className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                            >
                                {t('ui.common.edit')}
                            </Link>
                        ) : null}
                        {can.complete ? (
                            <button
                                type="button"
                                className="rounded-md bg-teal-800 px-3 py-1.5 text-sm text-white"
                                onClick={() => router.post(`/tasks/${task.id}/complete`)}
                            >
                                {t('ui.tasks.complete')}
                            </button>
                        ) : null}
                        {can.cancel ? (
                            <button
                                type="button"
                                className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                onClick={() => router.post(`/tasks/${task.id}/cancel`)}
                            >
                                {t('ui.common.cancel')}
                            </button>
                        ) : null}
                    </div>
                </div>

                <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                    <div>
                        <dt className="text-slate-500">{t('ui.common.responsible_user')}</dt>
                        <dd className="font-medium">{task.responsible_user}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.common.created_by')}</dt>
                        <dd className="font-medium">{task.created_by}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.common.start_date')}</dt>
                        <dd className="font-medium">{task.start_date ?? empty}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.common.due_date')}</dt>
                        <dd className="font-medium">{task.due_date ?? empty}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.common.completed_at')}</dt>
                        <dd className="font-medium">{task.completed_at ?? empty}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.tasks.recurrence')}</dt>
                        <dd className="font-medium">{recurrence}</dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.tasks.linked_document')}</dt>
                        <dd className="font-medium">
                            {task.document ? (
                                <Link href={`/documents/${task.document.id}`} className="text-teal-800">
                                    {task.document.code} · {task.document.title}
                                </Link>
                            ) : (
                                empty
                            )}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-slate-500">{t('ui.tasks.linked_register')}</dt>
                        <dd className="font-medium">
                            {task.register_record ? (
                                <Link href={task.register_record.href} className="text-teal-800">
                                    {task.register_record.label}
                                </Link>
                            ) : (
                                empty
                            )}
                        </dd>
                    </div>
                    {task.parent ? (
                        <div>
                            <dt className="text-slate-500">{t('ui.tasks.previous')}</dt>
                            <dd className="font-medium">
                                <Link href={`/tasks/${task.parent.id}`} className="text-teal-800">
                                    {task.parent.title}
                                </Link>
                            </dd>
                        </div>
                    ) : null}
                    <div className="md:col-span-2">
                        <dt className="text-slate-500">{t('ui.common.description')}</dt>
                        <dd className="mt-1 whitespace-pre-wrap font-medium">{task.description || empty}</dd>
                    </div>
                </dl>
            </section>
        </AppLayout>
    );
}
