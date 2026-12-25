import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type TaskRow = {
    id: number;
    title: string;
    priority: string;
    status: string;
    due_date: string | null;
    responsible_user: string | null;
    standard: string | null;
    is_recurring: boolean;
};

type IndexProps = {
    organization: { id: number; name: string };
    tasks: TaskRow[];
    filters: {
        view: string;
        standard_id: number | string;
        status: string;
        responsible_user_id: number | string;
        due_from: string;
        due_to: string;
    };
    options: {
        statuses: Array<{ value: string; label: string }>;
        members: Array<{ id: number; name: string }>;
        standards: Array<{ id: number; code: string; name: string }>;
    };
    can: { create: boolean };
};

export default function Index({ organization, tasks, filters, options, can }: IndexProps) {
    const { t, statusLabel } = useI18n();
    const views = [
        { value: 'all', label: t('ui.common.all') },
        { value: 'upcoming', label: t('ui.common.upcoming') },
        { value: 'overdue', label: t('ui.common.overdue') },
        { value: 'completed', label: t('ui.common.completed') },
    ];

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/tasks', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title={t('ui.tasks.title')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            {organization.name}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.tasks.title')}</h1>
                    </div>
                    {can.create ? (
                        <Link href="/tasks/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.tasks.new')}
                        </Link>
                    ) : null}
                </div>

                <div className="mt-6 flex flex-wrap gap-2">
                    {views.map((view) => (
                        <Link
                            key={view.value}
                            href={`/tasks?view=${view.value}`}
                            className={`rounded-md px-3 py-1.5 text-sm ${
                                filters.view === view.value
                                    ? 'bg-teal-800 text-white'
                                    : 'border border-slate-300 text-slate-700'
                            }`}
                        >
                            {view.label}
                        </Link>
                    ))}
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-5">
                    <input type="hidden" name="view" value={filters.view} />
                    <select
                        name="standard_id"
                        defaultValue={filters.standard_id}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">{t('ui.common.all_standards')}</option>
                        {options.standards.map((standard) => (
                            <option key={standard.id} value={standard.id}>
                                {standard.name}
                            </option>
                        ))}
                    </select>
                    <select
                        name="status"
                        defaultValue={filters.status}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">{t('ui.common.all_statuses')}</option>
                        {options.statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {statusLabel(status.value)}
                            </option>
                        ))}
                    </select>
                    <select
                        name="responsible_user_id"
                        defaultValue={filters.responsible_user_id}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">{t('ui.common.all_responsible')}</option>
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                    <input
                        type="date"
                        name="due_from"
                        defaultValue={filters.due_from}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    />
                    <input
                        type="date"
                        name="due_to"
                        defaultValue={filters.due_to}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    />
                    <button
                        type="submit"
                        className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:col-span-5 md:w-fit"
                    >
                        {t('ui.common.filter')}
                    </button>
                </form>

                {tasks.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState
                            title={t('ui.tasks.empty')}
                            description={t('ui.tasks.empty_help')}
                        />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.title')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.export.standard')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.responsible')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.priority')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.due')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.status')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {tasks.map((task) => (
                                    <tr key={task.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/tasks/${task.id}`} className="font-medium text-teal-800">
                                                {task.title}
                                            </Link>
                                            {task.is_recurring ? (
                                                <span className="ml-2 text-xs text-slate-500">{t('ui.tasks.recurring')}</span>
                                            ) : null}
                                        </td>
                                        <td className="px-3 py-3">{task.standard}</td>
                                        <td className="px-3 py-3">{task.responsible_user}</td>
                                        <td className="px-3 py-3">{statusLabel(task.priority)}</td>
                                        <td className="px-3 py-3">{task.due_date}</td>
                                        <td className="px-3 py-3">{statusLabel(task.status)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
