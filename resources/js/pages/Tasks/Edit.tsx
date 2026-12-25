import { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import TaskForm, { type TaskFormData } from '@/pages/Tasks/Form';

type EditProps = {
    organization: { id: number; name: string };
    task: {
        id: number;
        title: string;
        description: string | null;
        standard_id: number;
        responsible_user_id: number;
        priority: string;
        start_date: string | null;
        due_date: string | null;
        status: string;
        is_recurring: boolean;
        recurrence_frequency: string | null;
        recurrence_interval: number;
        recurrence_ends_on: string | null;
        document_id: number | null;
        register_record_id: number | null;
    };
    options: {
        priorities: Array<{ value: string; label: string }>;
        statuses: Array<{ value: string; label: string }>;
        frequencies: Array<{ value: string; label: string }>;
        members: Array<{ id: number; name: string }>;
        standards: Array<{ id: number; code: string; name: string }>;
        documents: Array<{ id: number; label: string }>;
        register_records: Array<{ id: number; standard_id: number; label: string }>;
        current_user_id: number;
    };
    can: { assign: boolean };
};

export default function Edit({ organization, task, options, can }: EditProps) {
    const { t } = useI18n();
    const form = useForm<TaskFormData>({
        title: task.title,
        description: task.description ?? '',
        standard_id: task.standard_id,
        responsible_user_id: task.responsible_user_id,
        priority: task.priority,
        start_date: task.start_date ?? '',
        due_date: task.due_date ?? '',
        status: task.status,
        is_recurring: task.is_recurring,
        recurrence_frequency: task.recurrence_frequency ?? 'weekly',
        recurrence_interval: task.recurrence_interval,
        recurrence_ends_on: task.recurrence_ends_on ?? '',
        document_id: task.document_id ?? '',
        register_record_id: task.register_record_id ?? '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(`/tasks/${task.id}`);
    }

    return (
        <AppLayout>
            <Head title={t('ui.tasks.edit')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.tasks.edit')}</h1>
                <TaskForm
                    data={form.data}
                    errors={form.errors}
                    processing={form.processing}
                    options={options}
                    canAssign={can.assign}
                    submitLabel={t('ui.tasks.save')}
                    onChange={(field, value) => form.setData(field, value as never)}
                    onSubmit={submit}
                    cancelHref={`/tasks/${task.id}`}
                />
            </section>
        </AppLayout>
    );
}
