import type { FormEvent } from 'react';
import { Link } from '@inertiajs/react';
import { useI18n } from '@/i18n';

type Option = { value: string; label: string };
type Member = { id: number; name: string };
type Standard = { id: number; code: string; name: string };
type LinkOption = { id: number; label: string; standard_id?: number };

export type TaskFormData = {
    title: string;
    description: string;
    standard_id: number | string;
    responsible_user_id: number | string;
    priority: string;
    start_date: string;
    due_date: string;
    status?: string;
    is_recurring: boolean;
    recurrence_frequency: string;
    recurrence_interval: number | string;
    recurrence_ends_on: string;
    document_id: number | string;
    register_record_id: number | string;
};

type TaskFormProps = {
    data: TaskFormData;
    errors: Partial<Record<keyof TaskFormData, string>>;
    processing: boolean;
    options: {
        priorities: Option[];
        statuses?: Option[];
        frequencies: Option[];
        members: Member[];
        standards: Standard[];
        documents: LinkOption[];
        register_records: LinkOption[];
        current_user_id: number;
    };
    canAssign: boolean;
    submitLabel: string;
    onChange: (field: keyof TaskFormData, value: string | number | boolean) => void;
    onSubmit: (event: FormEvent) => void;
    cancelHref: string;
};

export default function TaskForm({
    data,
    errors,
    processing,
    options,
    canAssign,
    submitLabel,
    onChange,
    onSubmit,
    cancelHref,
}: TaskFormProps) {
    const { t, statusLabel } = useI18n();
    const registerRecords = options.register_records.filter(
        (record) => !data.standard_id || record.standard_id === Number(data.standard_id),
    );

    function frequencyLabel(value: string, fallback: string): string {
        const key = `ui.tasks.${value}`;
        const translated = t(key);

        return translated === key ? fallback : translated;
    }

    return (
        <form onSubmit={onSubmit} className="mt-6 grid gap-4 md:grid-cols-2">
            <label className="block text-sm md:col-span-2">
                <span className="text-slate-700">{t('ui.common.title')}</span>
                <input
                    value={data.title}
                    onChange={(event) => onChange('title', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                />
                {errors.title ? <span className="mt-1 block text-red-700">{errors.title}</span> : null}
            </label>
            <label className="block text-sm md:col-span-2">
                <span className="text-slate-700">{t('ui.common.description')}</span>
                <textarea
                    value={data.description}
                    onChange={(event) => onChange('description', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    rows={4}
                />
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.modules.standard')}</span>
                <select
                    value={data.standard_id}
                    onChange={(event) => onChange('standard_id', Number(event.target.value))}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                >
                    <option value="">{t('ui.tasks.select_standard')}</option>
                    {options.standards.map((standard) => (
                        <option key={standard.id} value={standard.id}>
                            {standard.name}
                        </option>
                    ))}
                </select>
                {errors.standard_id ? <span className="mt-1 block text-red-700">{errors.standard_id}</span> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.responsible_user')}</span>
                <select
                    value={data.responsible_user_id}
                    onChange={(event) => onChange('responsible_user_id', Number(event.target.value))}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    disabled={!canAssign}
                    required
                >
                    {options.members.map((member) => (
                        <option key={member.id} value={member.id}>
                            {member.name}
                        </option>
                    ))}
                </select>
                {errors.responsible_user_id ? (
                    <span className="mt-1 block text-red-700">{errors.responsible_user_id}</span>
                ) : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.priority')}</span>
                <select
                    value={data.priority}
                    onChange={(event) => onChange('priority', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                >
                    {options.priorities.map((priority) => (
                        <option key={priority.value} value={priority.value}>
                            {statusLabel(priority.value)}
                        </option>
                    ))}
                </select>
            </label>
            {options.statuses ? (
                <label className="block text-sm">
                    <span className="text-slate-700">{t('ui.common.status')}</span>
                    <select
                        value={data.status}
                        onChange={(event) => onChange('status', event.target.value)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    >
                        {options.statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {statusLabel(status.value)}
                            </option>
                        ))}
                    </select>
                </label>
            ) : null}
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.start_date')}</span>
                <input
                    type="date"
                    value={data.start_date}
                    onChange={(event) => onChange('start_date', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                />
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.due_date')}</span>
                <input
                    type="date"
                    value={data.due_date}
                    onChange={(event) => onChange('due_date', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                />
                {errors.due_date ? <span className="mt-1 block text-red-700">{errors.due_date}</span> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.tasks.linked_document')}</span>
                <select
                    value={data.document_id}
                    onChange={(event) => onChange('document_id', event.target.value ? Number(event.target.value) : '')}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                >
                    <option value="">{t('ui.common.none')}</option>
                    {options.documents.map((document) => (
                        <option key={document.id} value={document.id}>
                            {document.label}
                        </option>
                    ))}
                </select>
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.tasks.linked_register')}</span>
                <select
                    value={data.register_record_id}
                    onChange={(event) =>
                        onChange('register_record_id', event.target.value ? Number(event.target.value) : '')
                    }
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                >
                    <option value="">{t('ui.common.none')}</option>
                    {registerRecords.map((record) => (
                        <option key={record.id} value={record.id}>
                            {record.label}
                        </option>
                    ))}
                </select>
            </label>
            <label className="flex items-center gap-2 text-sm md:col-span-2">
                <input
                    type="checkbox"
                    checked={data.is_recurring}
                    onChange={(event) => onChange('is_recurring', event.target.checked)}
                />
                {t('ui.tasks.recurring_task')}
            </label>
            {data.is_recurring ? (
                <>
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.tasks.frequency')}</span>
                        <select
                            value={data.recurrence_frequency}
                            onChange={(event) => onChange('recurrence_frequency', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            required
                        >
                            <option value="">{t('ui.tasks.select_frequency')}</option>
                            {options.frequencies.map((frequency) => (
                                <option key={frequency.value} value={frequency.value}>
                                    {frequencyLabel(frequency.value, frequency.label)}
                                </option>
                            ))}
                        </select>
                        {errors.recurrence_frequency ? (
                            <span className="mt-1 block text-red-700">{errors.recurrence_frequency}</span>
                        ) : null}
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.tasks.interval')}</span>
                        <input
                            type="number"
                            min={1}
                            value={data.recurrence_interval}
                            onChange={(event) => onChange('recurrence_interval', Number(event.target.value))}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        />
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.tasks.recurrence_ends')}</span>
                        <input
                            type="date"
                            value={data.recurrence_ends_on}
                            onChange={(event) => onChange('recurrence_ends_on', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        />
                    </label>
                </>
            ) : null}
            <div className="flex gap-3 md:col-span-2">
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white disabled:opacity-60"
                >
                    {submitLabel}
                </button>
                <Link href={cancelHref} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                    {t('ui.common.cancel')}
                </Link>
            </div>
        </form>
    );
}
