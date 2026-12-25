import { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import TaskForm, { type TaskFormData } from '@/pages/Tasks/Form';

type CreateProps = {
    organization: { id: number; name: string };
    options: {
        priorities: Array<{ value: string; label: string }>;
        frequencies: Array<{ value: string; label: string }>;
        members: Array<{ id: number; name: string }>;
        standards: Array<{ id: number; code: string; name: string }>;
        documents: Array<{ id: number; label: string }>;
        register_records: Array<{ id: number; standard_id: number; label: string }>;
        current_user_id: number;
    };
    can: { assign: boolean };
};

export default function Create({ organization, options, can }: CreateProps) {
    const { t } = useI18n();
    const form = useForm<TaskFormData>({
        title: '',
        description: '',
        standard_id: options.standards[0]?.id ?? '',
        responsible_user_id: can.assign ? (options.members[0]?.id ?? options.current_user_id) : options.current_user_id,
        priority: 'medium',
        start_date: '',
        due_date: '',
        is_recurring: false,
        recurrence_frequency: 'weekly',
        recurrence_interval: 1,
        recurrence_ends_on: '',
        document_id: '',
        register_record_id: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/tasks');
    }

    return (
        <AppLayout>
            <Head title={t('ui.tasks.new')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.tasks.new')}</h1>
                <TaskForm
                    data={form.data}
                    errors={form.errors}
                    processing={form.processing}
                    options={{ ...options, statuses: undefined }}
                    canAssign={can.assign}
                    submitLabel={t('ui.tasks.create')}
                    onChange={(field, value) => form.setData(field, value as never)}
                    onSubmit={submit}
                    cancelHref="/tasks"
                />
            </section>
        </AppLayout>
    );
}
